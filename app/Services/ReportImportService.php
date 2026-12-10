<?php

namespace App\Services;

use App\Platform;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use SimpleXMLElement;
use Throwable;
use ZipArchive;

class ReportImportService
{
    private const MONTH_MAP = [
        'januari' => '01',
        'jan' => '01',
        'februari' => '02',
        'feb' => '02',
        'maret' => '03',
        'mar' => '03',
        'april' => '04',
        'apr' => '04',
        'mei' => '05',
        'may' => '05',
        'juni' => '06',
        'jun' => '06',
        'juli' => '07',
        'jul' => '07',
        'agustus' => '08',
        'agu' => '08',
        'ags' => '08',
        'aug' => '08',
        'september' => '09',
        'sep' => '09',
        'sept' => '09',
        'oktober' => '10',
        'okt' => '10',
        'oct' => '10',
        'november' => '11',
        'nov' => '11',
        'nop' => '11',
        'desember' => '12',
        'des' => '12',
        'dec' => '12',
    ];

    /**
     * @return array{inserted: int, duplicates: int, skipped_non_donation: int, total_parsed: int}
     */
    public function importUploadedFile(UploadedFile $file, Platform $platform): array
    {
        $path = $file->getRealPath();
        if ($path === false || ! is_readable($path)) {
            throw new InvalidArgumentException('File unggahan tidak dapat dibaca oleh server.');
        }

        return $this->importFromPath($path, $platform, strtolower($file->getClientOriginalExtension()));
    }

    /**
     * @return array{inserted: int, duplicates: int, skipped_non_donation: int, total_parsed: int}
     */
    public function importFromPath(string $path, Platform $platform, ?string $extension = null): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("File tidak ditemukan: {$path}");
        }

        $ext = strtolower($extension ?? pathinfo($path, PATHINFO_EXTENSION));

        $parsed = match ($platform) {
            Platform::Saweria => $this->parseSaweria($path, $ext),
            Platform::SociaBuzz => $this->parseSociaBuzz($path, $ext),
        };

        $records = $parsed['records'];
        if ($records === []) {
            throw new InvalidArgumentException('Tidak ada baris transaksi donasi yang valid untuk diimpor dari file ini.');
        }

        $now = now()->format('Y-m-d H:i:s');
        $inserted = 0;

        DB::transaction(function () use ($records, $now, &$inserted): void {
            foreach (array_chunk($records, 500) as $chunk) {
                $payload = array_map(static function (array $row) use ($now): array {
                    $row['created_at'] = $now;
                    $row['updated_at'] = $now;

                    return $row;
                }, $chunk);

                $inserted += DB::table('streaming_incomes')->insertOrIgnore($payload);
            }
        });

        $totalParsed = count($records);

        return [
            'inserted' => $inserted,
            'duplicates' => max(0, $totalParsed - $inserted),
            'skipped_non_donation' => $parsed['skipped_non_donation'],
            'total_parsed' => $totalParsed,
        ];
    }

    /**
     * @return array{records: list<array<string, mixed>>, skipped_non_donation: int}
     */
    private function parseSaweria(string $path, string $ext): array
    {
        if (! in_array($ext, ['csv', 'txt', ''], true)) {
            throw new InvalidArgumentException('Laporan Saweria harus berformat CSV (.csv atau .txt).');
        }

        [$headers, $rows] = $this->readDelimitedRows($path);
        if (in_array('pendukung', $headers, true) || in_array('supporter', $headers, true)) {
            throw new InvalidArgumentException('File ini memiliki struktur SociaBuzz (kolom PENDUKUNG). Pilih platform SociaBuzz sebelum mengimpor.');
        }

        $colMap = $this->resolveColumns($headers, [
            'date' => ['created_at', 'tanggal', 'date', 'transaction_date'],
            'id' => ['id', 'transaction_id'],
            'type' => ['type', 'tipe'],
            'status' => ['status'],
            'currency' => ['currency', 'mata_uang'],
            'amount' => ['amount', 'nominal'],
            'cut' => ['cut', 'potongan'],
            'vendor_cut' => ['vendor_cut', 'biaya_vendor'],
            'donor_name' => ['donator_name', 'donor_name', 'donatur', 'pengirim'],
            'note' => ['message', 'note', 'pesan', 'keterangan'],
        ]);

        if ($colMap['date'] === null || $colMap['amount'] === null) {
            throw new InvalidArgumentException('Kolom CSV Saweria tidak sesuai. Pastikan terdapat kolom created_at dan amount (atau tanggal dan nominal).');
        }

        $records = [];
        $skippedNonDonation = 0;
        $occurrences = [];

        foreach ($rows as $lineNumber => $row) {
            $type = $colMap['type'] !== null ? strtolower(trim((string) ($row[$colMap['type']] ?? ''))) : 'donation';
            if ($type !== '' && $type !== 'donation') {
                $skippedNonDonation++;

                continue;
            }

            $status = $colMap['status'] !== null ? strtoupper(trim((string) ($row[$colMap['status']] ?? ''))) : 'SUCCESS';
            if ($status !== '' && $status !== 'SUCCESS') {
                $skippedNonDonation++;

                continue;
            }

            $rawDate = trim((string) ($row[$colMap['date']] ?? ''));
            $rawAmount = trim((string) ($row[$colMap['amount']] ?? ''));
            if ($rawDate === '' || $rawAmount === '') {
                continue;
            }

            $date = $this->parseDateTime($rawDate, $lineNumber);
            $grossAmount = $this->parseAmount($rawAmount);
            // Saweria exports cut and vendor_cut as negative integers; subtract their magnitude to get net income.
            $cut = $colMap['cut'] !== null ? abs($this->parseAmount((string) ($row[$colMap['cut']] ?? '0'))) : 0;
            $vendorCut = $colMap['vendor_cut'] !== null ? abs($this->parseAmount((string) ($row[$colMap['vendor_cut']] ?? '0'))) : 0;
            $feeAmount = $cut + $vendorCut;
            $netAmount = max(0, $grossAmount - $feeAmount);

            $externalId = $colMap['id'] !== null ? trim((string) ($row[$colMap['id']] ?? '')) : '';
            $donorName = $colMap['donor_name'] !== null ? $this->cleanText((string) ($row[$colMap['donor_name']] ?? ''), 150) : null;
            $note = $colMap['note'] !== null ? $this->cleanText((string) ($row[$colMap['note']] ?? '')) : null;
            $currency = $colMap['currency'] !== null ? strtoupper(trim((string) ($row[$colMap['currency']] ?? 'IDR'))) : 'IDR';

            $sourceHash = $externalId !== ''
                ? hash('sha256', 'saweria|'.$externalId)
                : $this->nextOccurrenceHash('saweria', $date, $donorName, $grossAmount, $note, $occurrences);

            $records[] = [
                'platform' => Platform::Saweria->value,
                'external_id' => $externalId !== '' ? mb_substr($externalId, 0, 100) : null,
                'transaction_date' => $date,
                'donor_name' => $donorName,
                'gross_amount' => $grossAmount,
                'fee_amount' => $feeAmount,
                'amount' => $netAmount,
                'currency' => $currency !== '' ? mb_substr($currency, 0, 10) : 'IDR',
                'note' => $note,
                'source_hash' => $sourceHash,
            ];
        }

        return [
            'records' => $records,
            'skipped_non_donation' => $skippedNonDonation,
        ];
    }

    /**
     * @return array{records: list<array<string, mixed>>, skipped_non_donation: int}
     */
    private function parseSociaBuzz(string $path, string $ext): array
    {
        $head = ltrim((string) file_get_contents($path, false, null, 0, 2048), "\xEF\xBB\xBF \t\r\n");

        if ($ext === 'xlsx') {
            [$headers, $rows] = $this->readXlsxRows($path);
        } elseif (stripos($head, '<table') !== false || stripos($head, '<html') !== false || stripos($head, '<tr') !== false) {
            [$headers, $rows] = $this->readHtmlTableRows($path);
        } elseif (in_array($ext, ['csv', 'txt', ''], true)) {
            [$headers, $rows] = $this->readDelimitedRows($path);
        } else {
            throw new InvalidArgumentException('Format laporan SociaBuzz tidak dikenali. Gunakan file .xls (ekspor asli SociaBuzz), .xlsx, atau .csv.');
        }

        if (in_array('donator_name', $headers, true) || in_array('vendor_cut', $headers, true)) {
            throw new InvalidArgumentException('File ini memiliki struktur Saweria (kolom donator_name/vendor_cut). Pilih platform Saweria sebelum mengimpor.');
        }

        $colMap = $this->resolveColumns($headers, [
            'donor_name' => ['pendukung', 'donatur', 'supporter', 'donor_name', 'nama'],
            'date' => ['tanggal', 'created_at', 'date', 'transaction_date', 'waktu'],
            'amount' => ['nominal', 'amount', 'jumlah'],
            'note' => ['pesan', 'message', 'note', 'keterangan'],
        ]);

        if ($colMap['date'] === null || $colMap['amount'] === null) {
            throw new InvalidArgumentException('Kolom laporan SociaBuzz tidak sesuai. Pastikan terdapat kolom PENDUKUNG, TANGGAL, NOMINAL, dan PESAN.');
        }

        $records = [];
        $occurrences = [];

        foreach ($rows as $lineNumber => $row) {
            $rawDate = trim((string) ($row[$colMap['date']] ?? ''));
            $rawAmount = trim((string) ($row[$colMap['amount']] ?? ''));
            if ($rawDate === '' || $rawAmount === '') {
                continue;
            }

            $date = $this->parseDateTime($rawDate, $lineNumber);
            $grossAmount = $this->parseAmount($rawAmount);
            $donorName = $colMap['donor_name'] !== null ? $this->cleanText((string) ($row[$colMap['donor_name']] ?? ''), 150) : null;
            $note = $colMap['note'] !== null ? $this->cleanText((string) ($row[$colMap['note']] ?? '')) : null;

            $records[] = [
                'platform' => Platform::SociaBuzz->value,
                'external_id' => null,
                'transaction_date' => $date,
                'donor_name' => $donorName,
                'gross_amount' => $grossAmount,
                'fee_amount' => 0,
                'amount' => $grossAmount,
                'currency' => 'IDR',
                'note' => $note,
                'source_hash' => $this->nextOccurrenceHash('sociabuzz', $date, $donorName, $grossAmount, $note, $occurrences),
            ];
        }

        return [
            'records' => $records,
            'skipped_non_donation' => 0,
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function readDelimitedRows(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException('Gagal membuka file CSV.');
        }

        try {
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                throw new InvalidArgumentException('File CSV kosong.');
            }

            $delimiter = $this->detectDelimiter($firstLine);
            rewind($handle);

            $rawHeaders = fgetcsv($handle, 0, $delimiter);
            if ($rawHeaders === false) {
                throw new InvalidArgumentException('Header CSV tidak ditemukan.');
            }

            $headers = array_map(fn (?string $cell): string => $this->normalizeHeader((string) $cell), $rawHeaders);
            $rows = [];

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if ($row === [null] || count(array_filter($row, static fn (?string $val): bool => trim((string) $val) !== '')) === 0) {
                    continue;
                }
                $rows[] = array_map(static fn (?string $val): string => (string) $val, $row);
            }

            return [$headers, $rows];
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function readHtmlTableRows(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false || trim($contents) === '') {
            throw new InvalidArgumentException('File laporan SociaBuzz kosong.');
        }

        $contents = ltrim($contents, "\xEF\xBB\xBF");
        $dom = new DOMDocument;
        $previousErrorState = libxml_use_internal_errors(true);
        $dom->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.$contents.'</body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        $tableRows = $dom->getElementsByTagName('tr');
        if ($tableRows->length < 2) {
            throw new InvalidArgumentException('Tabel transaksi pada file SociaBuzz tidak ditemukan atau kosong.');
        }

        $headers = [];
        $rows = [];

        foreach ($tableRows as $index => $tr) {
            if (! $tr instanceof DOMElement) {
                continue;
            }

            $cells = [];
            foreach ($tr->childNodes as $child) {
                if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['th', 'td'], true)) {
                    $cells[] = trim($child->textContent);
                }
            }

            if ($cells === []) {
                continue;
            }

            if ($index === 0 || $headers === []) {
                $headers = array_map(fn (string $cell): string => $this->normalizeHeader($cell), $cells);

                continue;
            }

            $rows[] = $cells;
        }

        return [$headers, $rows];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function readXlsxRows(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new InvalidArgumentException('Ekstensi ZipArchive tidak aktif untuk membaca file .xlsx. Gunakan ekspor .xls atau .csv.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('File .xlsx tidak valid atau rusak.');
        }

        try {
            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $sst = new SimpleXMLElement($sharedXml);
                foreach ($sst->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                throw new InvalidArgumentException('Worksheet utama pada file .xlsx tidak ditemukan.');
            }

            $sheet = new SimpleXMLElement($sheetXml);
            $allRows = [];
            foreach ($sheet->sheetData->row as $row) {
                $rowCells = [];
                foreach ($row->c as $cell) {
                    $colIndex = $this->columnLettersToIndex((string) $cell['r']);
                    while (count($rowCells) < $colIndex) {
                        $rowCells[] = '';
                    }

                    $type = (string) $cell['t'];
                    $value = (string) $cell->v;
                    if ($type === 's' && isset($sharedStrings[(int) $value])) {
                        $rowCells[] = $sharedStrings[(int) $value];
                    } elseif ($type === 'inlineStr') {
                        $rowCells[] = (string) $cell->is->t;
                    } else {
                        $rowCells[] = $value;
                    }
                }

                if ($rowCells !== []) {
                    $allRows[] = $rowCells;
                }
            }

            if ($allRows === []) {
                throw new InvalidArgumentException('File .xlsx tidak berisi data.');
            }

            $headers = array_map(fn (string $cell): string => $this->normalizeHeader($cell), array_shift($allRows));

            return [$headers, $allRows];
        } catch (Throwable $exception) {
            if ($exception instanceof InvalidArgumentException) {
                throw $exception;
            }

            throw new InvalidArgumentException('Gagal membaca file .xlsx: '.$exception->getMessage(), previous: $exception);
        } finally {
            $zip->close();
        }
    }

    private function columnLettersToIndex(string $cellRef): int
    {
        if (! preg_match('/^([A-Z]+)/i', $cellRef, $matches)) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    private function detectDelimiter(string $line): string
    {
        $commaCount = substr_count($line, ',');
        $semicolonCount = substr_count($line, ';');

        return $semicolonCount > $commaCount ? ';' : ',';
    }

    private function normalizeHeader(string $header): string
    {
        $clean = ltrim($header, "\xEF\xBB\xBF");

        return strtolower(trim(preg_replace('/\s+/', '_', $clean) ?? $clean));
    }

    /**
     * @param  list<string>  $headers
     * @param  array<string, list<string>>  $aliases
     * @return array<string, int|null>
     */
    private function resolveColumns(array $headers, array $aliases): array
    {
        $resolved = [];
        foreach ($aliases as $key => $candidates) {
            $resolved[$key] = null;
            foreach ($candidates as $candidate) {
                $index = array_search($candidate, $headers, true);
                if ($index !== false) {
                    $resolved[$key] = (int) $index;

                    break;
                }
            }
        }

        return $resolved;
    }

    private function parseDateTime(string $rawDate, int $rowIndex): string
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $rawDate) ?? $rawDate);

        // Translate Indonesian month names and timezone labels used by SociaBuzz exports.
        if (preg_match('/^(\d{1,2})\s+([[:alpha:]]+)\s+(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?(?:\s+(WIB|WITA|WIT))?$/iu', $normalized, $matches)) {
            $day = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            $monthKey = strtolower($matches[2]);
            $month = self::MONTH_MAP[$monthKey] ?? null;

            if ($month !== null) {
                $year = $matches[3];
                $hour = str_pad($matches[4] ?? '00', 2, '0', STR_PAD_LEFT);
                $minute = str_pad($matches[5] ?? '00', 2, '0', STR_PAD_LEFT);
                $second = str_pad($matches[6] ?? '00', 2, '0', STR_PAD_LEFT);
                $tz = match (strtoupper($matches[7] ?? 'WIB')) {
                    'WITA' => 'Asia/Makassar',
                    'WIT' => 'Asia/Jayapura',
                    default => 'Asia/Jakarta',
                };

                return Carbon::createFromFormat('Y-m-d H:i:s', "{$year}-{$month}-{$day} {$hour}:{$minute}:{$second}", $tz)
                    ->timezone(config('app.timezone'))
                    ->format('Y-m-d H:i:s');
            }
        }

        try {
            return Carbon::parse($normalized)
                ->timezone(config('app.timezone'))
                ->format('Y-m-d H:i:s');
        } catch (Throwable $exception) {
            $humanRow = $rowIndex + 2;

            throw new InvalidArgumentException("Format tanggal tidak valid pada baris {$humanRow}: \"{$rawDate}\".", previous: $exception);
        }
    }

    private function parseAmount(string $rawAmount): int
    {
        $clean = trim(str_ireplace(['rp', 'idr', ' '], '', $rawAmount));
        if ($clean === '') {
            return 0;
        }

        $sign = str_starts_with($clean, '-') ? -1 : 1;
        $unsigned = ltrim($clean, '+-');

        // SociaBuzz uses comma thousands + dot decimals (e.g. "2,000.00").
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $unsigned) || preg_match('/^\d+\.\d{1,2}$/', $unsigned)) {
            return $sign * (int) round((float) str_replace(',', '', $unsigned));
        }

        // Indonesian formatting uses dot thousands + optional comma decimals (e.g. "15.000" or "15.000,00").
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $unsigned) || preg_match('/^\d+,\d{1,2}$/', $unsigned)) {
            $normalized = str_replace(['.', ','], ['', '.'], $unsigned);

            return $sign * (int) round((float) $normalized);
        }

        $digits = preg_replace('/[^0-9]/', '', $unsigned) ?? '0';

        return $sign * (int) $digits;
    }

    private function cleanText(string $value, ?int $maxLength = null): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if ($maxLength !== null) {
            return mb_substr($trimmed, 0, $maxLength);
        }

        return $trimmed;
    }

    /**
     * @param  array<string, int>  $occurrences
     */
    private function nextOccurrenceHash(
        string $platform,
        string $date,
        ?string $donorName,
        int $grossAmount,
        ?string $note,
        array &$occurrences,
    ): string {
        $base = implode('|', [$platform, $date, $donorName ?? '', (string) $grossAmount, $note ?? '']);
        $occurrences[$base] = ($occurrences[$base] ?? 0) + 1;

        return hash('sha256', $base.'#'.$occurrences[$base]);
    }
}
