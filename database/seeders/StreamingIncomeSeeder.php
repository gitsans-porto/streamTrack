<?php

namespace Database\Seeders;

use App\Platform;
use App\Services\ReportImportService;
use Illuminate\Database\Seeder;

class StreamingIncomeSeeder extends Seeder
{
    public function run(ReportImportService $importService): void
    {
        $sources = [
            [base_path('data_saweeria.csv'), Platform::Saweria],
            [base_path('data_sociabuz.xls'), Platform::SociaBuzz],
        ];

        foreach ($sources as [$path, $platform]) {
            if (is_file($path)) {
                $importService->importFromPath($path, $platform);
            }
        }
    }
}
