<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Nota {{ $transaction->nota_number }}</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* Reset */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* ==================== SCREEN PREVIEW ==================== */
        @media screen {
            body { background: #1a1b2e; display: flex; flex-direction: column; align-items: center; min-height: 100vh; font-family: 'Inter', sans-serif; padding: 20px; }
            .screen-controls { display: flex; gap: 12px; margin-bottom: 24px; }
            .screen-controls button, .screen-controls a { padding: 10px 24px; border-radius: 12px; font-size: 14px; font-weight: 600; cursor: pointer; border: none; text-decoration: none; }
            .btn-print { background: linear-gradient(135deg, #5c7cfa, #4263eb); color: white; }
            .btn-back { background: rgba(255, 255, 255, 0.05); color: rgba(255, 255, 255, 0.6); }
            
            .print-guide { background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 12px; padding: 16px 20px; margin-bottom: 24px; max-width: 600px; color: #fca5a5; font-size: 14px; line-height: 1.6;}
            .print-guide strong { color: #ef4444; }
            
            .nota-wrapper { background: white; }
            .nota-a6 { background: #fff; }
        }

        /* ==================== PRINT STYLES ==================== */
        @media print {
            @page {
                size: 160mm 105mm landscape !important;
                margin: 0 !important;
            }
            body, html {
                width: 160mm; height: 105mm;
                margin: 0 !important; padding: 0 !important;
                background: none;
                -webkit-print-color-adjust: exact;
            }
            .screen-controls, .print-guide, .nota-status { display: none !important; }
            .nota-wrapper, .nota-a6 {
                width: 160mm !important; height: 105mm !important;
                margin: 0 !important; padding: 0 !important;
                box-shadow: none !important; background: none !important;
                page-break-after: auto; page-break-inside: avoid;
            }
        }

        /* ==================== NOTA LAYOUT (ABSOLUTE 160x105) ==================== */
        .nota-a6 {
            width: 160mm; height: 105mm; position: relative;
            font-family: 'Courier Prime', 'Courier New', monospace;
            color: #800080 !important; /* MENGGUNAKAN WARNA UNGU SESUAI PERMINTAAN */
            overflow: hidden;
            font-size: 11pt; 
            font-weight: bold;
        }

        .mono { font-family: 'Courier Prime', 'Courier New', monospace; }

        /* -------------- COPY HEADER -------------- */
        .nota-jual-beli {
            position: absolute;
            top: 13.5mm; left: 105mm;
            font-size: 12pt;
        }
        .nota-jual-beli .inactive { text-decoration: line-through; color: rgba(128, 0, 128, 0.5) !important; font-weight: normal;}
        
        .nota-tanggal-val {
            position: absolute;
            top: 18mm; left: 132mm;
            width: 25mm; font-size: 10pt;
        }

        /* -------------- TABLE VALAS -------------- */
        .nota-valas-table { position: absolute; top: 32.5mm; left: 0; right: 0; }
        
        .nota-valas-row { position: absolute; left: 0; right: 0; display: flex; align-items: center; }
        .nota-valas-row:nth-child(1) { top: 0mm; }
        .nota-valas-row:nth-child(2) { top: 6.8mm; }
        .nota-valas-row:nth-child(3) { top: 13.6mm; }
        .nota-valas-row:nth-child(4) { top: 20.4mm; }
        .nota-valas-row:nth-child(5) { top: 27.2mm; }

        .valas-currency { position: absolute; left: 6mm; width: 27mm; }
        .valas-amount   { position: absolute; left: 32mm; width: 37mm; text-align: right; }
        .valas-rate     { position: absolute; left: 75mm; width: 30mm; text-align: right; }
        .valas-total    { position: absolute; left: 110mm; width: 38mm; text-align: right; font-size: 11pt; font-weight: bold;}

        /* -------------- CUSTOMER TYPE -------------- */
        .check-perorangan { position: absolute; top: 54.5mm; left: 11.5mm; font-size: 13pt; line-height: 1;}
        .check-perusahaan { position: absolute; top: 54.5mm; left: 39.5mm; font-size: 13pt; line-height: 1;}

        /* -------------- GRAND TOTAL -------------- */
        .nota-grand-total {
            position: absolute;
            top: 56.5mm; left: 110mm;
            width: 38mm; text-align: right;
            font-size: 12pt;
        }

        /* -------------- CUSTOMER DATA -------------- */
        .nota-customer-data { position: absolute; top: 63.5mm; left: 0; right: 0; }
        .cust-field { position: absolute; left: 33mm; width: 30mm; font-size: 10pt; line-height: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;}
        
        .cust-nama       { top: 0mm; }
        .cust-tmpt-tgl   { top: 4.5mm; }
        .cust-no-id      { top: 9.0mm; }
        .cust-no-telp    { top: 13.5mm; }
        .cust-pekerjaan  { top: 18.0mm; }
        .cust-warga      { top: 22.5mm; }
        .cust-alamat     { top: 27.0mm; width: 120mm; } /* Panjang khusus alamat */

        /* -------------- GENDER AND PAYMENT -------------- */
        .check-options { position: absolute; top: 63.5mm; left: 0; right: 0; }
        
        .check-pria     { position: absolute; top: 4.5mm; left: 65mm; font-size: 13pt; line-height: 1;}
        .check-wanita   { position: absolute; top: 9mm; left: 65mm; font-size: 13pt; line-height: 1;}
        
        .check-cash     { position: absolute; top: 17mm; left: 65mm; font-size: 13pt; line-height: 1;}
        .check-transfer { position: absolute; top: 21.5mm; left: 65mm; font-size: 13pt; line-height: 1;}

    </style>
</head>
<body>

    <div class="screen-controls">
        <a href="{{ route('transactions.show', $transaction->id) }}" class="btn-back">← Kembali Detail</a>
        <button onclick="window.print()" class="btn-print">🖨️ Cetak Nota (16x10.5cm)</button>
        <a href="{{ route('transactions.create') }}" class="btn-back">+ Nota Baru</a>
    </div>

    <div class="print-guide">
        <h3 style="color:white; margin-bottom:8px;">⚠️ SOLUSI HASIL PRINT KECIL & TERPOTONG</h3>
        <p style="margin-bottom:8px;">Dari foto yang Anda kirim, browser "mengecilkan" nota secara otomatis (Fit to Page sebesar 65%) karena kertas tidak diatur dengan pas. Lakukan ini saat Popup Print muncul:</p>
        <ul style="padding-left: 20px; line-height: 1.8;">
            <li><strong>Scale / Skala:</strong> Ganti dari Default menjadi <strong>Custom -> isi 100%</strong> (Sangat penting agar font membesar & pas!).</li>
            <li><strong>Paper Size / Kertas:</strong> Jika tidak ada opsi 160x105mm, pilih saja A6, tapi <strong>Wajib Scale 100%</strong>.</li>
            <li><strong>Margins:</strong> Wajib pilih <strong>None</strong> / Tidak Ada.</li>
            <li><strong>Layout:</strong> Landscape (Mendatar).</li>
        </ul>
    </div>

    <!-- ==================== NOTA AREA ==================== -->
    <div class="nota-wrapper">
        <div class="nota-a6 mono"> <!-- Ditambahkan mono global class -->
            
            <!-- HEADER -->
            <div class="nota-jual-beli">
                @if($transaction->type === 'JUAL')
                    <span class="active">JUAL</span> | <span class="inactive">BELI</span>
                @else
                    <span class="inactive">JUAL</span> | <span class="active">BELI</span>
                @endif
            </div>
            <!-- <div class="nota-number-val">{{ $transaction->nota_number }}</div> (Dihilangkan agar tidak menutupi tanggal) -->
            <div class="nota-tanggal-val">{{ $transaction->transaction_date->format('d/m/Y') }}</div>

            <!-- VALAS TABLE -->
            <div class="nota-valas-table">
                @foreach($transaction->items as $index => $item)
                @if($index < 5)
                <div class="nota-valas-row">
                    <span class="valas-currency">{{ $item->currency_code }}</span>
                    <span class="valas-amount">{{ number_format($item->amount, 2, ',', '.') }}</span>
                    <span class="valas-rate">{{ number_format($item->rate, 2, ',', '.') }}</span>
                    <span class="valas-total">{{ number_format($item->total, 2, ',', '.') }}</span>
                </div>
                @endif
                @endforeach
            </div>

            <!-- PERORANGAN / PERUSAHAAN -->
            <span class="check-perorangan">{{ $transaction->customer_type === 'PERORANGAN' ? '✓' : '' }}</span>
            <span class="check-perusahaan">{{ $transaction->customer_type === 'PERUSAHAAN' ? '✓' : '' }}</span>

            <!-- GRAND TOTAL -->
            <div class="nota-grand-total">{{ number_format($transaction->grand_total, 2, ',', '.') }}</div>

            <!-- CUSTOMER DATA -->
            <div class="nota-customer-data">
                <span class="cust-field cust-nama">{{ $transaction->customer_name }}</span>
                <span class="cust-field cust-tmpt-tgl">{{ $transaction->customer_birthplace ?? '' }}{{ $transaction->customer_birthdate ? ', ' . $transaction->customer_birthdate->format('d/m/Y') : '' }}</span>
                <span class="cust-field cust-no-id">{{ $transaction->customer_id_number ?? '' }}</span>
                <span class="cust-field cust-no-telp">{{ $transaction->customer_phone }}</span>
                <span class="cust-field cust-pekerjaan">{{ $transaction->occupation ?? '' }}</span>
                <span class="cust-field cust-warga">{{ $transaction->nationality ?? 'Indonesia' }}</span>
                <span class="cust-field cust-alamat">{{ $transaction->address ?? '' }}</span>
            </div>

            <!-- GENDER & PAYMENT -->
            <div class="check-options">
                <span class="check-pria">{{ $transaction->gender === 'PRIA' ? '✓' : '' }}</span>
                <span class="check-wanita">{{ $transaction->gender === 'WANITA' ? '✓' : '' }}</span>
                <span class="check-cash">{{ $transaction->payment_method === 'CASH' ? '✓' : '' }}</span>
                <span class="check-transfer">{{ $transaction->payment_method === 'TRANSFER' ? '✓' : '' }}</span>
            </div>

        </div>
    </div>

    <script>
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('autoprint')) {
            window.addEventListener('load', () => setTimeout(() => window.print(), 500));
        }
    </script>
</body>
</html>
