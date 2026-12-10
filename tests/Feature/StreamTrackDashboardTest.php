<?php

namespace Tests\Feature;

use App\Models\StreamingIncome;
use App\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StreamTrackDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_empty_state_without_authentication(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Rekap Penghasilan Streaming');
        $response->assertSee('Belum ada riwayat transaksi');
        $response->assertSee('Muat Data Contoh');
    }

    public function test_dashboard_displays_accurate_period_totals(): void
    {
        StreamingIncome::factory()->create([
            'platform' => Platform::Saweria->value,
            'transaction_date' => now()->subMinutes(10),
            'donor_name' => 'DonaturHariIni',
            'gross_amount' => 10000,
            'fee_amount' => 670,
            'amount' => 9330,
        ]);

        StreamingIncome::factory()->create([
            'platform' => Platform::SociaBuzz->value,
            'transaction_date' => now()->subMonths(2),
            'donor_name' => 'DonaturLama',
            'gross_amount' => 50000,
            'fee_amount' => 0,
            'amount' => 50000,
        ]);

        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Rp 59.330');
        $response->assertSee('Rp 9.330');
        $response->assertSee('DonaturHariIni');
        $response->assertSee('DonaturLama');
    }

    public function test_user_can_import_saweria_csv_and_sociabuzz_html_xls(): void
    {
        $saweriaCsv = "created_at,id,type,status,currency,amount,cut,vendor_cut,donator_name,message\n"
            ."2026-12-10 20:00:00+07:00,saw-1,donation,SUCCESS,IDR,10000,-500,-170,Budi,Gas terus\n";

        $saweriaFile = UploadedFile::fake()->createWithContent('saweria.csv', $saweriaCsv);

        $this->post(route('reports.import'), [
            'platform' => 'saweria',
            'report_file' => $saweriaFile,
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $sociabuzzHtml = '<table border="1"><tr><th>PENDUKUNG</th><th>TANGGAL</th><th>NOMINAL</th><th>PESAN</th></tr>'
            .'<tr><td>Sari</td><td>10 Desember 2026 21:00 WIB</td><td>25,000.00</td><td>Mantap</td></tr></table>';

        $sociabuzzFile = UploadedFile::fake()->createWithContent('sociabuzz.xls', $sociabuzzHtml);

        $this->post(route('reports.import'), [
            'platform' => 'sociabuzz',
            'report_file' => $sociabuzzFile,
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('streaming_incomes', 2);
        $this->assertDatabaseHas('streaming_incomes', [
            'platform' => 'saweria',
            'donor_name' => 'Budi',
            'amount' => 9330,
        ]);
        $this->assertDatabaseHas('streaming_incomes', [
            'platform' => 'sociabuzz',
            'donor_name' => 'Sari',
            'amount' => 25000,
        ]);
    }

    public function test_import_validation_rejects_unsupported_extension(): void
    {
        $badFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $this->post(route('reports.import'), [
            'platform' => 'saweria',
            'report_file' => $badFile,
        ])->assertSessionHasErrors('report_file');
    }

    public function test_filter_and_search_work_and_reset_clears_database(): void
    {
        StreamingIncome::factory()->create([
            'platform' => Platform::Saweria->value,
            'donor_name' => 'AlphaTester',
            'note' => 'Semangat',
            'amount' => 5000,
        ]);
        StreamingIncome::factory()->create([
            'platform' => Platform::SociaBuzz->value,
            'donor_name' => 'BetaTester',
            'note' => 'Keren',
            'amount' => 12000,
        ]);

        $filtered = $this->get(route('dashboard', ['platform' => 'saweria', 'q' => 'Alpha']));
        $filtered->assertOk();
        $filtered->assertSee('AlphaTester');
        $filtered->assertDontSee('BetaTester');

        $noMatch = $this->get(route('dashboard', ['q' => 'TidakAdaSamaSekali']));
        $noMatch->assertOk();
        $noMatch->assertSee('Tidak ada transaksi yang cocok');

        $this->delete(route('reports.reset'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('streaming_incomes', 0);
    }

    public function test_load_sample_data_endpoint_imports_real_project_samples(): void
    {
        $this->post(route('reports.sample'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertSame(435 + 3497, StreamingIncome::count());
    }
}
