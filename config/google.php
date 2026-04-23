<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Google Sheets Configuration
    |--------------------------------------------------------------------------
    |
    | Path ke credentials JSON dari Google Cloud Console.
    | Spreadsheet ID dari URL Google Sheets.
    |
    */

    'credentials_path' => env('GOOGLE_SHEETS_CREDENTIALS_PATH', storage_path('app/google/credentials.json')),
    'spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID', ''),
    'sheet_name' => env('GOOGLE_SHEETS_SHEET_NAME', 'Transaksi'),
];
