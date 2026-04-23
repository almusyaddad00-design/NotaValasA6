@extends('layouts.app')

@section('title', 'Detail Nota ' . $transaction->nota_number)

@section('content')
<div class="animate-fade-in-up">

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-8">
        <div class="flex items-center gap-3">
            <a href="{{ route('transactions.index') }}" class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center hover:bg-white/10 transition-colors">
                <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold gradient-text">Detail Nota</h1>
                <p class="text-sm text-gray-500 mt-1">
                    <span class="font-mono text-brand-400">{{ $transaction->nota_number }}</span>
                    <span class="mx-2">•</span>
                    <span>{{ $transaction->transaction_date->format('d F Y') }}</span>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @php
                $phone = preg_replace('/[^0-9]/', '', $transaction->customer_phone);
                if (str_starts_with($phone, '0')) {
                    $phone = '62' . substr($phone, 1);
                }
                
                $rincian = "";
                foreach($transaction->items as $item) {
                    $amount = number_format($item->amount, 2, ',', '.');
                    $rate = number_format($item->rate, 2, ',', '.');
                    $total = number_format($item->total, 2, ',', '.');
                    $rincian .= "▫️ {$item->currency_code} {$amount} x Rp {$rate} = Rp {$total}\n";
                }

                $waMessage = "Halo Bapak/Ibu *{$transaction->customer_name}*,\n\nTerima kasih telah bertransaksi di *PT Kaylash Hifzil Valasindo*.\nBerikut adalah rincian transaksi Anda pada tanggal " . $transaction->transaction_date->format('d/m/Y') . ":\n\n*No Nota:* {$transaction->nota_number}\n*Jenis Transaksi:* {$transaction->type}\n\n*Detail Valas:*\n{$rincian}\n*Total Keseluruhan:* *Rp " . number_format($transaction->grand_total, 2, ',', '.') . "*\n\nTerima kasih atas kepercayaannya!";
                $waLink = "https://wa.me/{$phone}?text=" . urlencode($waMessage);
            @endphp

            <a href="{{ $waLink }}" target="_blank"
               class="px-4 py-2 rounded-lg text-sm font-semibold bg-[#25D366] text-white shadow-lg shadow-[#25D366]/30 hover:shadow-[#25D366]/50 transition-all duration-300 flex items-center gap-2">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 0C5.385 0 0 5.385 0 12.031c0 2.12.551 4.183 1.597 6.002L.032 24l6.115-1.603c1.764.956 3.743 1.462 5.86 1.462 6.634 0 12.016-5.388 12.016-12.032C24.023 5.4 18.666 0 12.031 0zm0 21.846c-1.8 0-3.565-.483-5.11-1.4l-.367-.217-3.8.995.998-3.715-.238-.38c-1.004-1.602-1.533-3.468-1.533-5.4 0-5.597 4.551-10.147 10.146-10.147 5.597 0 10.146 4.55 10.146 10.15 0 5.596-4.55 10.146-10.146 10.146zm5.568-7.616c-.305-.152-1.802-.89-2.08-.992-.278-.101-.482-.152-.685.152-.204.304-.787.992-.965 1.194-.178.204-.356.23-.66.077-.305-.152-1.286-.474-2.454-1.516-.906-.81-1.516-1.81-1.694-2.114-.178-.305-.019-.47.133-.622.138-.138.305-.356.457-.533.152-.178.204-.305.305-.51.102-.204.051-.382-.025-.533-.076-.153-.685-1.65-.94-2.261-.248-.593-.5-.51-.685-.52-.178-.01-.38-.01-.584-.01s-.532.076-.812.382c-.279.304-1.066 1.042-1.066 2.54 0 1.498 1.09 2.946 1.243 3.15.152.203 2.148 3.28 5.203 4.598.726.314 1.293.5 1.737.64.728.23 1.39.197 1.912.119.588-.088 1.802-.738 2.056-1.448.254-.71.254-1.32.178-1.448-.076-.127-.279-.204-.584-.356z"/></svg>
                Kirim WA
            </a>

            @if(!$transaction->synced_to_sheets)
            <form action="{{ route('transactions.resync', $transaction->id) }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-blue-600/20 text-blue-300 border border-blue-500/30 hover:bg-blue-600/30 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Sync ke Sheets
                </button>
            </form>
            @endif
            <a href="{{ route('transactions.print', $transaction->id) }}"
               class="px-4 py-2 rounded-lg text-sm font-semibold bg-gradient-to-r from-brand-600 to-brand-500 text-white shadow-lg shadow-brand-600/30 hover:shadow-brand-500/50 transition-all duration-300 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Cetak Nota
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Transaction Info -->
        <div class="glass rounded-2xl p-6">
            <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-4">Info Transaksi</h2>
            <div class="space-y-3">
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Jenis</span>
                    <span class="inline-flex px-3 py-1 rounded-lg text-xs font-bold uppercase
                        {{ $transaction->type === 'JUAL' ? 'bg-amber-500/15 text-amber-400' : 'bg-emerald-500/15 text-emerald-400' }}">
                        {{ $transaction->type }}
                    </span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Tipe Nasabah</span>
                    <span class="text-sm text-gray-200">{{ $transaction->customer_type }}</span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Pembayaran</span>
                    <span class="text-sm text-gray-200">{{ $transaction->payment_method }}</span>
                </div>
                @if($transaction->bank_account_number)
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">No. Rekening</span>
                    <span class="text-sm font-mono text-gray-200">{{ $transaction->bank_account_number }}</span>
                </div>
                @endif
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Google Sheets</span>
                    <span class="flex items-center gap-2 text-sm {{ $transaction->synced_to_sheets ? 'text-emerald-400' : 'text-red-400' }}">
                        <span class="pulse-dot {{ $transaction->synced_to_sheets ? 'bg-emerald-400' : 'bg-red-400' }}"></span>
                        {{ $transaction->synced_to_sheets ? 'Synced' : 'Not Synced' }}
                    </span>
                </div>
                <div class="flex justify-between items-center py-2">
                    <span class="text-sm text-gray-500 font-semibold">Grand Total</span>
                    <span class="text-lg font-bold font-mono gradient-text">Rp {{ number_format($transaction->grand_total, 2, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- Customer Info -->
        <div class="glass rounded-2xl p-6">
            <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-4">Data Nasabah</h2>
            <div class="space-y-3">
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Nama</span>
                    <span class="text-sm font-medium text-gray-200">{{ $transaction->customer_name }}</span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">No. Telp</span>
                    <span class="text-sm text-gray-200">{{ $transaction->customer_phone }}</span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Jenis Kelamin</span>
                    <span class="text-sm text-gray-200">{{ $transaction->gender }}</span>
                </div>
                @if($transaction->customer_birthplace || $transaction->customer_birthdate)
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Tmp/Tgl Lahir</span>
                    <span class="text-sm text-gray-200">
                        {{ $transaction->customer_birthplace ?? '-' }}, {{ $transaction->customer_birthdate ? $transaction->customer_birthdate->format('d/m/Y') : '-' }}
                    </span>
                </div>
                @endif
                @if($transaction->customer_id_number)
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">No. ID</span>
                    <span class="text-sm font-mono text-gray-200">{{ $transaction->customer_id_number }}</span>
                </div>
                @endif
                @if($transaction->occupation)
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Pekerjaan</span>
                    <span class="text-sm text-gray-200">{{ $transaction->occupation }}</span>
                </div>
                @endif
                <div class="flex justify-between items-center py-2 border-b border-white/5">
                    <span class="text-sm text-gray-500">Warganegara</span>
                    <span class="text-sm text-gray-200">{{ $transaction->nationality ?? 'Indonesia' }}</span>
                </div>
                @if($transaction->address)
                <div class="flex justify-between items-start py-2">
                    <span class="text-sm text-gray-500">Alamat</span>
                    <span class="text-sm text-gray-200 text-right max-w-[60%]">{{ $transaction->address }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Items Detail -->
        <div class="lg:col-span-2 glass rounded-2xl p-6">
            <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-4">Detail Valas</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-white/10">
                            <th class="text-left px-4 py-3 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">#</th>
                            <th class="text-left px-4 py-3 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Jenis Valas</th>
                            <th class="text-right px-4 py-3 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Jumlah</th>
                            <th class="text-right px-4 py-3 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Harga Satuan</th>
                            <th class="text-right px-4 py-3 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaction->items as $index => $item)
                        <tr class="border-b border-white/5">
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 text-sm font-medium text-gray-200">{{ $item->currency_code }}</td>
                            <td class="px-4 py-3 text-sm font-mono text-gray-300 text-right">{{ number_format($item->amount, 2, ',', '.') }}</td>
                            <td class="px-4 py-3 text-sm font-mono text-gray-300 text-right">Rp {{ number_format($item->rate, 2, ',', '.') }}</td>
                            <td class="px-4 py-3 text-sm font-mono font-semibold text-white text-right">Rp {{ number_format($item->total, 2, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-white/10">
                            <td colspan="4" class="px-4 py-4 text-sm font-semibold text-gray-400 text-right">JUMLAH / TOTAL</td>
                            <td class="px-4 py-4 text-lg font-bold font-mono gradient-text text-right">Rp {{ number_format($transaction->grand_total, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
