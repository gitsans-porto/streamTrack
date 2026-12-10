<?php

namespace Tests\Unit;

use App\Models\StreamingIncome;
use App\Platform;
use App\Services\ReportImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ReportImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReportImportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ReportImportService;
    }

    public function test_it_parses_saweria_csv_computes_net_income_and_skips_disbursements(): void
    {
        $csv = "\xEF\xBB\xBFcreated_at,id,type,status,failure_code,currency,amount,cut,vendor_cut,donator_name,donator_email,donator_is_user,message\n"
            ."2026-12-10 21:11:23+07:00,uuid-1,donation,SUCCESS,,IDR,5100,-255,-87,Radit,r@example.com,False,Halo bang\n"
            ."2026-12-10 21:00:00+07:00,uuid-2,disbursement,SUCCESS,,IDR,55000,0,-5000,,,False,\n";

        $path = $this->createTempFile('saweria_test.csv', $csv);
        $result = $this->service->importFromPath($path, Platform::Saweria, 'csv');

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(1, $result['skipped_non_donation']);
        $this->assertDatabaseCount('streaming_incomes', 1);

        $row = StreamingIncome::firstOrFail();
        $this->assertSame(Platform::Saweria, $row->platform);
        $this->assertSame(5100, $row->gross_amount);
        $this->assertSame(342, $row->fee_amount);
        $this->assertSame(4758, $row->amount);
        $this->assertSame('Radit', $row->donor_name);
        $this->assertSame('Halo bang', $row->note);

        // Re-importing the exact same file skips duplicates
        $second = $this->service->importFromPath($path, Platform::Saweria, 'csv');
        $this->assertSame(0, $second['inserted']);
        $this->assertSame(1, $second['duplicates']);
    }

    public function test_it_parses_sociabuzz_html_xls_with_indonesian_dates_and_decimal_commas(): void
    {
        $html = "\xEF\xBB\xBF<table border=\"1\"><tr><th>PENDUKUNG</th><th>TANGGAL</th><th>NOMINAL</th><th>PESAN</th></tr>"
            .'<tr><td>Someone</td><td>29 Juni 2026 22:47 WIB</td><td>2,000.00</td><td>mabar bg</td></tr>'
            .'<tr><td>Someone</td><td>29 Juni 2026 22:47 WIB</td><td>2,000.00</td><td>mabar bg</td></tr>'
            .'<tr><td>Kenz</td><td>10 Desember 2026 21:18 WIB</td><td>10,000.00</td><td>Mlm bg</td></tr>'
            .'</table>';

        $path = $this->createTempFile('sociabuzz_test.xls', $html);
        $result = $this->service->importFromPath($path, Platform::SociaBuzz, 'xls');

        // Two genuinely identical donations inside one export must both be kept
        $this->assertSame(3, $result['inserted']);
        $this->assertSame(14000, (int) StreamingIncome::sum('amount'));

        // Re-importing the same export skips all 3 as duplicates
        $second = $this->service->importFromPath($path, Platform::SociaBuzz, 'xls');
        $this->assertSame(0, $second['inserted']);
        $this->assertSame(3, $second['duplicates']);
    }

    public function test_it_rejects_mismatched_platform_columns(): void
    {
        $sociabuzzCsv = "PENDUKUNG,TANGGAL,NOMINAL,PESAN\nKenz,10 Desember 2026 21:18 WIB,\"10,000.00\",Mlm\n";
        $path = $this->createTempFile('wrong.csv', $sociabuzzCsv);

        $this->expectException(InvalidArgumentException::class);
        $this->service->importFromPath($path, Platform::Saweria, 'csv');
    }

    private function createTempFile(string $name, string $content): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('st_', true).'_'.$name;
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(static function () use ($path): void {
            if (is_file($path)) {
                @unlink($path);
            }
        });

        return $path;
    }
}
