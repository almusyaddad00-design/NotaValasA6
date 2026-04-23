<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemController extends Controller
{
    /**
     * Tampilkan halaman pengaturan sistem.
     */
    public function settings()
    {
        $dbSize = 0;
        $dbPath = database_path('database.sqlite');
        if (file_exists($dbPath)) {
            $dbSize = filesize($dbPath);
        }

        $totalTransactions = Transaction::count();
        $totalItems = TransactionItem::count();

        return view('system.settings', compact('dbSize', 'totalTransactions', 'totalItems'));
    }

    /**
     * Reset semua data transaksi (Sangat Berbahaya).
     */
    public function resetData(Request $request)
    {
        $request->validate([
            'confirmation' => 'required|string',
        ]);

        if ($request->confirmation !== 'HAPUS_SEMUA_DATA') {
            return back()->with('error', 'Konfirmasi salah! Data tidak dihapus.');
        }

        try {
            DB::transaction(function () {
                // Nonaktifkan foreign keys (untuk SQLite)
                DB::statement('PRAGMA foreign_keys = OFF');

                TransactionItem::truncate();
                Transaction::truncate();

                DB::statement('PRAGMA foreign_keys = ON');
            });

            return redirect()->route('transactions.index')->with('success', 'Semua data transaksi lokal berhasil di-reset ke nol.');

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mereset data: ' . $e->getMessage());
        }
    }

    /**
     * Download backup database SQLite.
     */
    public function downloadBackup()
    {
        $dbPath = database_path('database.sqlite');
        
        if (!file_exists($dbPath)) {
            return back()->with('error', 'Database file tidak ditemukan.');
        }

        return response()->download($dbPath, 'backup_notavalas_' . now()->format('Ymd_His') . '.sqlite');
    }
}
