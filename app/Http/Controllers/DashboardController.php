<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportReportRequest;
use App\Models\StreamingIncome;
use App\Platform;
use App\Services\DashboardMetricsService;
use App\Services\ReportImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardMetricsService $metricsService): View
    {
        $selectedPlatform = $request->string('platform')->toString();
        if (! in_array($selectedPlatform, Platform::values(), true)) {
            $selectedPlatform = '';
        }

        $search = trim($request->string('q')->toString());

        $transactions = StreamingIncome::query()
            ->platform($selectedPlatform)
            ->search($search)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $metrics = $metricsService->getSummary();

        return view('dashboard', [
            'metrics' => $metrics,
            'transactions' => $transactions,
            'selectedPlatform' => $selectedPlatform,
            'search' => $search,
            'platforms' => Platform::cases(),
        ]);
    }

    public function import(ImportReportRequest $request, ReportImportService $importService): RedirectResponse
    {
        $platform = Platform::from($request->string('platform')->toString());
        $file = $request->file('report_file');

        try {
            $result = $importService->importUploadedFile($file, $platform);
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors(['report_file' => $exception->getMessage()]);
        }

        $parts = [
            "{$result['inserted']} transaksi {$platform->label()} berhasil diimpor",
        ];
        if ($result['duplicates'] > 0) {
            $parts[] = "{$result['duplicates']} duplikat dilewati";
        }
        if ($result['skipped_non_donation'] > 0) {
            $parts[] = "{$result['skipped_non_donation']} baris non-donasi/pencairan dilewati";
        }

        return redirect()
            ->route('dashboard')
            ->with('status', implode(' · ', $parts).'.');
    }

    public function loadSample(ReportImportService $importService): RedirectResponse
    {
        $sources = [
            ['path' => base_path('data_saweeria.csv'), 'platform' => Platform::Saweria],
            ['path' => base_path('data_sociabuz.xls'), 'platform' => Platform::SociaBuzz],
        ];

        $totalInserted = 0;
        $totalDuplicates = 0;

        foreach ($sources as $source) {
            if (! is_file($source['path'])) {
                continue;
            }

            $result = $importService->importFromPath($source['path'], $source['platform']);
            $totalInserted += $result['inserted'];
            $totalDuplicates += $result['duplicates'];
        }

        if ($totalInserted === 0 && $totalDuplicates === 0) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'File data contoh tidak ditemukan di direktori aplikasi.');
        }

        $message = $totalInserted > 0
            ? "Data contoh berhasil dimuat: {$totalInserted} transaksi ditambahkan."
            : "Seluruh {$totalDuplicates} transaksi data contoh sudah tersimpan di database.";

        return redirect()
            ->route('dashboard')
            ->with('status', $message);
    }

    public function reset(): RedirectResponse
    {
        $deleted = StreamingIncome::query()->count();
        StreamingIncome::query()->delete();

        return redirect()
            ->route('dashboard')
            ->with('status', "Data direset: {$deleted} transaksi dihapus dari database.");
    }
}
