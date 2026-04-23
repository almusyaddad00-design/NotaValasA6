@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
<div class="animate-fade-in-up">

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-8">
        <div>
            <h1 class="text-2xl font-bold gradient-text">Riwayat Transaksi</h1>
            <p class="text-sm text-gray-500 mt-1">
                Menampilkan data untuk tanggal: 
                <span class="font-bold text-gray-300">{{ \Carbon\Carbon::parse($date)->isoFormat('dddd, D MMMM Y') }}</span>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <form action="{{ route('transactions.index') }}" method="GET" class="flex items-center gap-2 mr-2">
                <input type="date" name="date" value="{{ $date }}" class="px-3 py-2 rounded-lg bg-[#0f172a] border border-white/10 text-gray-300 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-500 outline-none" onchange="this.form.submit()">
            </form>
            <form action="{{ route('setup.sheets') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-3 py-2 rounded-lg text-xs font-medium bg-white/5 text-gray-400 hover:bg-white/10 border border-white/10 transition-all flex items-center gap-2">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Setup Sheets
                </button>
            </form>
            <a href="{{ route('transactions.create') }}"
               class="px-4 py-2 rounded-lg text-sm font-semibold bg-gradient-to-r from-brand-600 to-brand-500 text-white shadow-lg shadow-brand-600/30 hover:shadow-brand-500/50 transition-all duration-300 hover:scale-105 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Nota Baru
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <!-- Stock & Stats Container -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
        <!-- Main Stats -->
        <div class="lg:col-span-3 grid grid-cols-1 md:grid-cols-3 gap-4">
            @php
                $queryBase = \App\Models\Transaction::whereDate('transaction_date', $date);
                $totalJualCount = (clone $queryBase)->where('type', 'JUAL')->count();
                $totalBeliCount = (clone $queryBase)->where('type', 'BELI')->count();
                $totalJualAmount = (clone $queryBase)->where('type', 'JUAL')->sum('grand_total');
                $totalBeliAmount = (clone $queryBase)->where('type', 'BELI')->sum('grand_total');
                $totalTodayCount = (clone $queryBase)->count();
                $totalSynced = (clone $queryBase)->where('synced_to_sheets', true)->count();
            @endphp
            <div class="glass-card rounded-2xl p-5 border-l-4 border-amber-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-gray-500 uppercase tracking-wider font-medium">Total Jual (IDR)</p>
                        <p class="text-xl font-bold text-amber-400 mt-1">Rp {{ number_format($totalJualAmount, 0, ',', '.') }}</p>
                        <p class="text-[10px] text-gray-400 mt-1">{{ $totalJualCount }} Transaksi</p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-2xl p-5 border-l-4 border-emerald-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-gray-500 uppercase tracking-wider font-medium">Total Beli (IDR)</p>
                        <p class="text-xl font-bold text-emerald-400 mt-1">Rp {{ number_format($totalBeliAmount, 0, ',', '.') }}</p>
                        <p class="text-[10px] text-gray-400 mt-1">{{ $totalBeliCount }} Transaksi</p>
                    </div>
                </div>
            </div>
            <div class="glass-card rounded-2xl p-5 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        @php $netto = $totalBeliAmount - $totalJualAmount; @endphp
                        <p class="text-[11px] text-gray-500 uppercase tracking-wider font-medium">Netto IDR</p>
                        <p class="text-xl font-bold {{ $netto >= 0 ? 'text-blue-400' : 'text-rose-400' }} mt-1">
                            Rp {{ number_format($netto, 0, ',', '.') }}
                        </p>
                        <p class="text-[10px] text-gray-400 mt-1">Posisi Kasir</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stock Summary Card -->
        <div class="glass-card rounded-2xl p-5 border border-brand-500/20 relative overflow-hidden">
            <div class="absolute top-0 right-0 p-2 opacity-10">
                <svg class="w-12 h-12 text-brand-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <p class="text-[11px] text-gray-400 uppercase font-bold tracking-widest mb-3">Ringkasan Stok Valas</p>
            <div class="space-y-2 max-h-[100px] overflow-y-auto pr-2 custom-scrollbar">
                @php
                    $stocks = \DB::table('transaction_items')
                        ->select('currency_code', 
                            \DB::raw("SUM(CASE WHEN transactions.type = 'BELI' THEN amount ELSE -amount END) as stock"))
                        ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
                        ->groupBy('currency_code')
                        ->having('stock', '>', 0)
                        ->get();
                @endphp
                @forelse($stocks as $stock)
                    <div class="flex items-center justify-between text-xs border-b border-white/5 pb-1">
                        <span class="font-mono font-bold text-gray-300">{{ $stock->currency_code }}</span>
                        <span class="font-mono text-brand-400">{{ number_format($stock->stock, 2, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-[10px] text-gray-600 italic">Belum ada stok valas.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="glass rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-white/5">
                        <th class="text-left px-6 py-4 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">No. Nota</th>
                        <th class="text-left px-6 py-4 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Waktu</th>
                        <th class="text-left px-6 py-4 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Tipe</th>
                        <th class="text-left px-6 py-4 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Nasabah</th>
                        <th class="text-left px-6 py-4 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Valas</th>
                        <th class="text-right px-6 py-4 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Total IDR</th>
                        <th class="text-center px-6 py-4 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Sync</th>
                        <th class="text-center px-6 py-4 text-[11px] text-gray-500 uppercase tracking-wider font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $trx)
                    <tr class="border-b border-white/[0.03] hover:bg-white/[0.02] transition-colors group">
                        <td class="px-6 py-4">
                            <span class="text-sm font-mono font-medium text-brand-300 group-hover:text-brand-400 transition-colors">{{ $trx->nota_number }}</span>
                        </td>
                        <td class="px-6 py-4 text-xs text-gray-500">
                            {{ $trx->created_at->format('H:i') }}
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest
                                {{ $trx->type === 'JUAL' ? 'bg-amber-500/10 text-amber-500 border border-amber-500/20' : 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' }}">
                                {{ $trx->type }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div>
                                <p class="text-sm font-bold text-gray-200">{{ $trx->customer_name }}</p>
                                <p class="text-[10px] font-mono text-gray-500">{{ $trx->customer_phone }}</p>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($trx->items as $item)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-white/5 text-gray-300 border border-white/5">
                                    @php
                                        $flagMap = ['USD' => 'us', 'SGD' => 'sg', 'EUR' => 'eu', 'AUD' => 'au', 'GBP' => 'gb', 'JPY' => 'jp', 'CNY' => 'cn', 'HKD' => 'hk', 'SAR' => 'sa', 'MYR' => 'my', 'THB' => 'th', 'KRW' => 'kr', 'TWD' => 'tw', 'CAD' => 'ca', 'CHF' => 'ch', 'IDR' => 'id', 'VND' => 'vn', 'PHP' => 'ph'];
                                        $flagCode = $flagMap[strtoupper($item->currency_code)] ?? 'un';
                                    @endphp
                                    <span class="fi fi-{{ $flagCode }} fis rounded-sm"></span>
                                    {{ $item->currency_code }}
                                </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <span class="text-sm font-mono font-black {{ $trx->type === 'JUAL' ? 'text-amber-400' : 'text-emerald-400' }}">
                                Rp {{ number_format($trx->grand_total, 2, ',', '.') }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($trx->synced_to_sheets)
                                <span class="pulse-dot inline-block bg-emerald-400" title="Synced"></span>
                            @else
                                <form action="{{ route('transactions.resync', $trx->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-red-400 hover:text-red-300 underline" title="Klik untuk sync ulang">
                                        ✕ Retry
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <a href="{{ route('transactions.show', $trx->id) }}"
                                   class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center text-gray-400 hover:bg-white/10 hover:text-white transition-colors" title="Detail">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                                <a href="{{ route('transactions.print', $trx->id) }}"
                                   class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center text-gray-400 hover:bg-white/10 hover:text-white transition-colors" title="Cetak">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </a>
                                <form action="{{ route('transactions.destroy', $trx->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data nota {{ $trx->nota_number }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center text-gray-400 hover:bg-red-500/20 hover:text-red-400 transition-colors" title="Hapus">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 rounded-2xl bg-white/5 flex items-center justify-center mb-4">
                                    <svg class="w-8 h-8 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                </div>
                                <p class="text-sm text-gray-500 mb-2">Belum ada transaksi</p>
                                <a href="{{ route('transactions.create') }}" class="text-sm text-brand-400 hover:text-brand-300 font-medium">
                                    Buat nota pertama →
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($transactions->hasPages())
        <div class="px-6 py-4 border-t border-white/5">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
