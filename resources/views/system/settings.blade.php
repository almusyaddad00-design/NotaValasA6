@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="animate-fade-in-up">

    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold gradient-text">Pengaturan Sistem</h1>
        <p class="text-sm text-gray-500 mt-1">Kelola data dan pemeliharaan sistem nota valas.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- ==================== DATABASE INFO ==================== -->
        <div class="lg:col-span-2 space-y-6">
            <div class="glass rounded-2xl p-6">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-blue-600/20 flex items-center justify-center text-blue-400">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white">Status Database</h2>
                        <p class="text-xs text-gray-500">Informasi penyimpanan lokal SQLite.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white/5 rounded-xl p-4 border border-white/5">
                        <p class="text-[10px] text-gray-500 uppercase font-semibold">Ukuran File</p>
                        <p class="text-xl font-bold text-gray-200 mt-1">{{ number_format($dbSize / 1024, 2) }} KB</p>
                    </div>
                    <div class="bg-white/5 rounded-xl p-4 border border-white/5">
                        <p class="text-[10px] text-gray-500 uppercase font-semibold">Total Nota</p>
                        <p class="text-xl font-bold text-gray-200 mt-1">{{ number_format($totalTransactions) }}</p>
                    </div>
                    <div class="bg-white/5 rounded-xl p-4 border border-white/5">
                        <p class="text-[10px] text-gray-500 uppercase font-semibold">Total Item Valas</p>
                        <p class="text-xl font-bold text-gray-200 mt-1">{{ number_format($totalItems) }}</p>
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-white/5">
                    <a href="{{ route('system.backup') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-brand-600 text-white font-semibold text-sm hover:bg-brand-500 transition-all shadow-lg shadow-brand-600/20">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Download Backup Database (.sqlite)
                    </a>
                </div>
            </div>

            <!-- GOOGLE SHEETS INFO -->
            <div class="glass rounded-2xl p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600/20 flex items-center justify-center text-emerald-400">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 2v-6m10 10V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white">Integrasi Cloud</h2>
                        <p class="text-xs text-gray-500">Sinkronisasi ke Google Sheets.</p>
                    </div>
                </div>
                <div class="bg-emerald-500/5 border border-emerald-500/20 rounded-xl p-4 flex items-start gap-3">
                    <svg class="w-5 h-5 text-emerald-400 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="text-sm text-gray-400 leading-relaxed">
                        Data transaksi otomatis dikirim ke Google Sheets setiap kali nota disimpan. Jika sinkronisasi gagal, status akan ditandai <span class="text-red-400">Retry</span> di halaman riwayat. Tab bulanan (misal: "Mei 2026") akan dibuat otomatis jika belum ada.
                    </div>
                </div>
                <div class="mt-6">
                    <form action="{{ route('setup.sheets') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-emerald-400 hover:text-emerald-300 flex items-center gap-2">
                             Inisialisasi Ulang Header Google Sheets &rarr;
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ==================== DANGER ZONE ==================== -->
        <div class="space-y-6">
            <div class="glass rounded-2xl p-6 border-red-500/20">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-xl bg-red-600/20 flex items-center justify-center text-red-400">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white">Danger Zone</h2>
                        <p class="text-xs text-gray-500 font-semibold text-red-400/70 uppercase tracking-tighter">Hanya untuk darurat</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="p-4 rounded-xl bg-red-500/5 border border-red-500/10">
                        <h3 class="text-sm font-semibold text-red-400 mb-2">Reset Data Transaksi</h3>
                        <p class="text-xs text-gray-500 leading-relaxed mb-4">
                            Tindakan ini akan menghapus <strong>seluruh data transaksi lokal</strong> selamanya. Data di Google Sheets tidak akan dihapus.
                        </p>
                        <form action="{{ route('system.reset') }}" method="POST" onsubmit="return confirm('Apakah Anda benar-benar yakin? Ini tidak bisa dibatalkan!')">
                            @csrf
                            <div class="space-y-3">
                                <label class="block text-[10px] text-gray-500 uppercase font-bold">Ketik "HAPUS_SEMUA_DATA" untuk konfirmasi:</label>
                                <input type="text" name="confirmation" required class="form-input w-full rounded-lg px-3 py-2 text-xs font-mono" placeholder="...">
                                <button type="submit" class="w-full py-2.5 rounded-lg bg-red-600/80 hover:bg-red-600 text-white text-xs font-bold transition-all">
                                    WIPE DATA LOKAL SEKARANG
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- APP INFO -->
            <div class="text-center">
                <p class="text-[10px] text-gray-600 uppercase tracking-widest font-bold">Nota Valas A6 v1.1.0</p>
                <p class="text-[9px] text-gray-700 mt-1">&copy; 2026 PT Kaylash Hifzil Valasindo</p>
            </div>
        </div>
    </div>
</div>
@endsection
