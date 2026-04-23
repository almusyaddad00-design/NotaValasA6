# Nota Valas A6 - PT Kaylash Hifzil Valasindo

Sistem manajemen nota penukaran valuta asing (Money Changer) dengan fitur cetak presisi ukuran A6 dan sinkronisasi data ke Google Sheets.

## Fitur

- ✅ Form input transaksi valas dengan multi-mata uang (Alpine.js)
- ✅ Toggle Jual/Beli dengan visual coret pada nota
- ✅ Auto-calculate total per baris dan Grand Total (client-side)
- ✅ Data nasabah lengkap (Nama, No. Telp, KTP, dll)
- ✅ Metode pembayaran Cash/Transfer (kondisional No. Rekening)
- ✅ Cetak nota presisi A6 (105mm × 148mm)
- ✅ Sinkronisasi otomatis ke Google Sheets
- ✅ Retry sync jika gagal
- ✅ Database MySQL lokal sebagai buffer

## Instalasi

```bash
# 1. Install dependencies
composer install

# 2. Copy .env
cp .env.example .env

# 3. Generate app key
php artisan key:generate

# 4. Setup database (buat database 'nota_valas_a6' di MySQL)
php artisan migrate

# 5. Jalankan server
php artisan serve
```

## Setup Google Sheets

1. Buat project di [Google Cloud Console](https://console.cloud.google.com/)
2. Enable Google Sheets API
3. Buat Service Account dan download credentials JSON
4. Simpan file credentials di `storage/app/google/credentials.json`
5. Buat Google Spreadsheet baru dan share ke email Service Account
6. Copy Spreadsheet ID dari URL dan set di `.env`:
   ```
   GOOGLE_SHEETS_SPREADSHEET_ID=your_spreadsheet_id_here
   ```
7. Kunjungi aplikasi dan klik "Setup Sheets" untuk membuat header

## Format Nota A6

Nota menggunakan posisi absolut CSS yang disesuaikan dengan nota fisik KHV. Saat mencetak, printer harus di-set ke ukuran kertas A6 (105mm × 148mm).

### Calibrasi Posisi Cetak

Jika posisi cetak tidak pas dengan nota fisik, edit file:
`resources/views/transactions/print.blade.php`

Adjust nilai `top`, `left`, `right` pada class CSS yang bersangkutan.

## Tech Stack

- **Laravel 11** - PHP Framework
- **MySQL** - Database lokal
- **Alpine.js** - Dynamic form interactions
- **Tailwind CSS** - Styling
- **Google Sheets API** - Cloud database
- **Courier Prime** - Font monospaced untuk nota
