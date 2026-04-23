<?php

namespace App\Services;

use App\Models\Transaction;
use Google\Client as GoogleClient;
use Google\Service\Sheets as GoogleSheets;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Facades\Log;

class GoogleSheetService
{
    protected ?GoogleSheets $service = null;
    protected string $spreadsheetId;
    protected string $sheetName;

    public function __construct()
    {
        $rawId = config('google.spreadsheet_id');
        
        // Otomatis ekstrak ID jika user memasukkan URL lengkap Google Sheets
        if (str_contains($rawId, 'docs.google.com')) {
            preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $rawId, $matches);
            $rawId = $matches[1] ?? $rawId;
        }
        
        $this->spreadsheetId = $rawId;
        $this->sheetName = config('google.sheet_name');
    }

    /**
     * Inisialisasi Google Sheets API client.
     */
    protected function initService(): GoogleSheets
    {
        if ($this->service) {
            return $this->service;
        }

        $credentialsPath = config('google.credentials_path');

        // Jika path relatif, resolve dari base_path
        if (!file_exists($credentialsPath)) {
            $credentialsPath = base_path($credentialsPath);
        }

        if (!file_exists($credentialsPath)) {
            throw new \RuntimeException(
                'Google credentials file not found at: ' . $credentialsPath .
                '. Silakan download dari Google Cloud Console dan simpan di storage/app/google/credentials.json'
            );
        }

        $client = new GoogleClient();
        
        // Solusi bypass cURL Error 60 (SSL Certificate) di Windows (Localhost)
        $guzzleClient = new \GuzzleHttp\Client(['verify' => false]);
        $client->setHttpClient($guzzleClient);

        $client->setApplicationName('Nota Valas A6');
        $client->setScopes([GoogleSheets::SPREADSHEETS]);
        $client->setAuthConfig($credentialsPath);
        $client->setAccessType('offline');

        $this->service = new GoogleSheets($client);

        return $this->service;
    }

    /**
     * Dapatkan nama bulan dalam bahasa Indonesia.
     */
    protected function getMonthName(int $month): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return $months[$month] ?? 'Unknown';
    }

    /**
     * Pastikan sheet dengan nama Bulan (misal: April 2026) sudah ada.
     */
    protected function ensureMonthSheetExists(string $targetSheetName): void
    {
        $this->sheetName = $targetSheetName;
        $service = $this->initService();
        $spreadsheet = $service->spreadsheets->get($this->spreadsheetId);

        $exists = false;
        foreach ($spreadsheet->getSheets() as $sheet) {
            if ($sheet->getProperties()->getTitle() === $targetSheetName) {
                $exists = true;
                break;
            }
        }

        if (!$exists) {
            // Buat Sheet/Tab Baru tapi kosong (tanpa header statis)
            $body = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest([
                'requests' => [
                    [
                        'addSheet' => [
                            'properties' => [
                                'title' => $targetSheetName
                            ]
                        ]
                    ]
                ]
            ]);
            $service->spreadsheets->batchUpdate($this->spreadsheetId, $body);
        }
    }

    /**
     * Kirim data transaksi ke Google Sheets.
     * Membuat Sub-tabel Harian di dalam Tab Bulan.
     */
    public function appendTransaction(Transaction $transaction): bool
    {
        try {
            // Set Tab name ke Format Bulan (misal: April 2026)
            $m = (int)$transaction->transaction_date->format('n');
            $y = $transaction->transaction_date->format('Y');
            $monthSheetName = $this->getMonthName($m) . ' ' . $y;
            
            $this->ensureMonthSheetExists($monthSheetName);

            $service = $this->initService();

            // Cek baris terakhir untuk memutuskan apakah butuh Header Tabel Hari Baru
            $response = $service->spreadsheets_values->get($this->spreadsheetId, "{$this->sheetName}!A:B");
            $values = $response->getValues() ?? [];
            
            $currentDateStr = $transaction->transaction_date->format('d/m/Y');
            $needsNewTableHeader = false;

            if (empty($values)) {
                $needsNewTableHeader = true;
            } else {
                // Temukan tanggal dari transaksi terakhir yang di-append (ada di kolom B)
                // Kita harus loop backward karena baris terakhir mungkin spasi kosong
                $lastDate = '';
                for ($i = count($values) - 1; $i >= 0; $i--) {
                    if (isset($values[$i][0]) && str_starts_with($values[$i][0], 'KHV-')) {
                        $lastDate = $values[$i][1] ?? '';
                        break;
                    }
                }
                
                if ($lastDate !== $currentDateStr) {
                    $needsNewTableHeader = true;
                }
            }

            $appendValues = [];

            // Jika butuh tabel baru untuk hari ini
            if ($needsNewTableHeader) {
                // Beri jarak jika bukan tabel pertama
                if (!empty($values)) {
                    $appendValues[] = array_fill(0, 17, '');
                    $appendValues[] = array_fill(0, 17, '');
                }

                // Judul Tabel Harian
                $titleRow = array_fill(0, 17, '');
                $titleRow[0] = "=== TRANSAKSI TANGGAL: " . $transaction->transaction_date->format('d F Y') . " ===";
                $appendValues[] = $titleRow;

                // Header Kolom
                $appendValues[] = [
                    'ID Nota', 'Tanggal', 'Jenis (Jual/Beli)', 'Tipe Nasabah',
                    'Nama Nasabah', 'No. Telp', 'Jenis Kelamin', 'Kode Valas',
                    'Detail Valas', 'Total IDR', 'Metode Bayar', 'No. Rekening',
                    'No. ID', 'Pekerjaan', 'Warganegara', 'Alamat', 'Dibuat Pada',
                ];
            }

            // Info baris data aktual
            $valasInfo = $transaction->items->map(function ($item) {
                return "{$item->currency_code} {$this->formatNumber($item->amount)} x Rp{$this->formatNumber($item->rate)} = Rp{$this->formatNumber($item->total)}";
            })->implode(' | ');

            $valasKode = $transaction->items->pluck('currency_code')->implode(', ');

            $rowData = [
                $transaction->nota_number,
                $transaction->transaction_date->format('d/m/Y'),
                $transaction->type,
                $transaction->customer_type,
                $transaction->customer_name,
                $transaction->customer_phone,
                $transaction->gender,
                $valasKode,
                $valasInfo,
                $this->formatNumber($transaction->grand_total),
                $transaction->payment_method,
                $transaction->bank_account_number ?? '-',
                $transaction->customer_id_number ?? '-',
                $transaction->occupation ?? '-',
                $transaction->nationality ?? 'Indonesia',
                $transaction->address ?? '-',
                $transaction->created_at->format('d/m/Y H:i:s'),
            ];

            $appendValues[] = $rowData;

            $body = new ValueRange([
                'values' => $appendValues,
            ]);

            $params = [
                'valueInputOption' => 'USER_ENTERED',
            ];

            $service->spreadsheets_values->append(
                $this->spreadsheetId,
                "{$this->sheetName}!A:Q",
                $body,
                $params
            );

            Log::info('Transaction synced to Google Sheets within Monthly Tab', [
                'nota_number' => $transaction->nota_number,
                'sheet_tab' => $this->sheetName
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to sync transaction to Google Sheets', [
                'nota_number' => $transaction->nota_number ?? 'unknown',
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Hapus data transaksi dari Google Sheets dan dari Tab Bulan.
     */
    public function deleteTransaction(Transaction $transaction): bool
    {
        try {
            $m = (int)$transaction->transaction_date->format('n');
            $y = $transaction->transaction_date->format('Y');
            $monthSheetName = $this->getMonthName($m) . ' ' . $y;
            
            $this->ensureMonthSheetExists($monthSheetName);
            $notaNumber = $transaction->nota_number;
            $service = $this->initService();
            // 1. Dapatkan range kolom A (ID Nota)
            $response = $service->spreadsheets_values->get($this->spreadsheetId, "{$this->sheetName}!A:A");
            $values = $response->getValues();

            if (empty($values)) {
                return false;
            }

            $rowIndex = -1;
            // Loop untuk mencari baris (ingat offset 0-based)
            foreach ($values as $index => $row) {
                if (isset($row[0]) && $row[0] === $notaNumber) {
                    $rowIndex = $index;
                    break;
                }
            }

            // Jika tidak ketemu di sheets, skip
            if ($rowIndex === -1) {
                return false;
            }

            // 2. Dapatkan sheet ID spesifik dari nama sheet
            $spreadsheet = $service->spreadsheets->get($this->spreadsheetId);
            $sheetId = null;
            foreach ($spreadsheet->getSheets() as $sheet) {
                if ($sheet->getProperties()->getTitle() === $this->sheetName) {
                    $sheetId = $sheet->getProperties()->getSheetId();
                    break;
                }
            }

            if ($sheetId === null) {
                return false;
            }

            // 3. Eksekusi BatchUpdate untuk Hapus Dimension (Baris)
            $requests = [
                new \Google\Service\Sheets\Request([
                    'deleteDimension' => [
                        'range' => [
                            'sheetId' => $sheetId,
                            'dimension' => 'ROWS',
                            'startIndex' => $rowIndex,     // inclusive
                            'endIndex' => $rowIndex + 1,   // exclusive
                        ]
                    ]
                ])
            ];

            $batchUpdateRequest = new \Google\Service\Sheets\BatchUpdateSpreadsheetRequest([
                'requests' => $requests
            ]);

            $service->spreadsheets->batchUpdate($this->spreadsheetId, $batchUpdateRequest);

            Log::info('Transaction deleted from Google Sheets', ['nota_number' => $notaNumber]);
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to delete transaction from Google Sheets', [
                'nota_number' => $notaNumber,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Setup header row di Google Sheets (panggil sekali saat setup awal).
     */
    public function setupHeaders(): bool
    {
        try {
            $service = $this->initService();

            $headers = [
                'ID Nota',
                'Tanggal',
                'Jenis (Jual/Beli)',
                'Tipe Nasabah',
                'Nama Nasabah',
                'No. Telp',
                'Jenis Kelamin',
                'Kode Valas',
                'Detail Valas',
                'Total IDR',
                'Metode Bayar',
                'No. Rekening',
                'No. ID',
                'Pekerjaan',
                'Warganegara',
                'Alamat',
                'Dibuat Pada',
            ];

            $range = "{$this->sheetName}!A1:Q1";

            $body = new ValueRange([
                'values' => [$headers],
            ]);

            $params = [
                'valueInputOption' => 'RAW',
            ];

            $service->spreadsheets_values->update(
                $this->spreadsheetId,
                $range,
                $body,
                $params
            );

            Log::info('Google Sheets headers setup completed.');

            return true;

        } catch (\Exception $e) {
            Log::error('Failed to setup Google Sheets headers', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Format number helper.
     */
    protected function formatNumber(float|string $number): string
    {
        return number_format((float) $number, 2, ',', '.');
    }
}
