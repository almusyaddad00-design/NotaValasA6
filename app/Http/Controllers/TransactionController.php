<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\GoogleSheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransactionController extends Controller
{
    protected GoogleSheetService $sheetService;

    public function __construct(GoogleSheetService $sheetService)
    {
        $this->sheetService = $sheetService;
    }

    /**
     * Tampilkan halaman utama - daftar transaksi.
     */
    public function index(Request $request)
    {
        // Secara default tampilkan transaksi hari ini
        $date = $request->query('date', now()->toDateString());

        $transactions = Transaction::with('items')
            ->whereDate('transaction_date', $date)
            ->latest()
            ->paginate(25);

        return view('transactions.index', compact('transactions', 'date'));
    }

    /**
     * Tampilkan form buat nota baru.
     */
    public function create()
    {
        $notaNumber = Transaction::generateNotaNumber();

        return view('transactions.create', compact('notaNumber'));
    }

    /**
     * Simpan transaksi baru ke DB lokal dan kirim ke Google Sheets.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:JUAL,BELI',
            'customer_type' => 'required|in:PERORANGAN,PERUSAHAAN',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:30',
            'customer_birthplace' => 'nullable|string|max:100',
            'customer_birthdate' => 'nullable|date',
            'customer_id_number' => 'nullable|string|max:50',
            'gender' => 'required|in:PRIA,WANITA',
            'occupation' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'payment_method' => 'required|in:CASH,TRANSFER',
            'bank_account_number' => 'nullable|required_if:payment_method,TRANSFER|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.currency_code' => 'required|string|max:10',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.rate' => 'required|numeric|min:0',
        ]);

        try {
            $transaction = DB::transaction(function () use ($validated) {
                // Double Submission Protection: Cek jika nota_number ini sudah ada (jarang terjadi tapi mungkin)
                $notaNumber = Transaction::generateNotaNumber();
                
                // Jika ingin lebih aman, bisa tambahkan lock atau cek unik di DB
                // Di sini kita percayakan pada DB transaction & unique constraint jika ada.
                
                // Hitung grand total
                $grandTotal = 0;
                foreach ($validated['items'] as $item) {
                    $grandTotal += $item['amount'] * $item['rate'];
                }

                // Buat transaksi
                $transaction = Transaction::create([
                    'nota_number' => Transaction::generateNotaNumber(),
                    'transaction_date' => now()->toDateString(),
                    'type' => $validated['type'],
                    'customer_type' => $validated['customer_type'],
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'customer_birthplace' => $validated['customer_birthplace'] ?? null,
                    'customer_birthdate' => $validated['customer_birthdate'] ?? null,
                    'customer_id_number' => $validated['customer_id_number'] ?? null,
                    'gender' => $validated['gender'],
                    'occupation' => $validated['occupation'] ?? null,
                    'nationality' => $validated['nationality'] ?? 'Indonesia',
                    'address' => $validated['address'] ?? null,
                    'payment_method' => $validated['payment_method'],
                    'bank_account_number' => $validated['bank_account_number'] ?? null,
                    'grand_total' => $grandTotal,
                ]);

                // Simpan item valas
                foreach ($validated['items'] as $item) {
                    TransactionItem::create([
                        'transaction_id' => $transaction->id,
                        'currency_code' => strtoupper($item['currency_code']),
                        'amount' => $item['amount'],
                        'rate' => $item['rate'],
                        'total' => $item['amount'] * $item['rate'],
                    ]);
                }

                return $transaction;
            });

            // Muat relasi items
            $transaction->load('items');

            // Sinkronisasi ke Google Sheets (Asynchronous - after response)
            dispatch(function () use ($transaction) {
                try {
                    $synced = $this->sheetService->appendTransaction($transaction);
                    if ($synced) {
                        $transaction->update(['synced_to_sheets' => true]);
                    }
                } catch (\Exception $e) {
                    Log::warning('Async Google Sheets sync failed', [
                        'nota_number' => $transaction->nota_number,
                        'error' => $e->getMessage(),
                    ]);
                }
            })->afterResponse();

            return redirect()
                ->route('transactions.print', $transaction->id)
                ->with('success', 'Nota berhasil disimpan! Data akan disinkronkan ke Google Sheets di latar belakang.');

        } catch (\Exception $e) {
            Log::error('Failed to store transaction', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan nota: ' . $e->getMessage() . (config('app.debug') ? ' at ' . $e->getFile() . ':' . $e->getLine() : ''));
        }
    }

    /**
     * Tampilkan halaman cetak nota A6.
     */
    public function print(Transaction $transaction)
    {
        $transaction->load('items');

        return view('transactions.print', compact('transaction'));
    }

    /**
     * Tampilkan detail transaksi.
     */
    public function show(Transaction $transaction)
    {
        $transaction->load('items');

        return view('transactions.show', compact('transaction'));
    }

    /**
     * Re-sync transaksi ke Google Sheets.
     */
    public function resync(Transaction $transaction)
    {
        $transaction->load('items');

        try {
            $synced = $this->sheetService->appendTransaction($transaction);

            if ($synced) {
                $transaction->update(['synced_to_sheets' => true]);
                return back()->with('success', 'Berhasil sinkronisasi ulang ke Google Sheets.');
            }

            return back()->with('error', 'Gagal sinkronisasi ke Google Sheets.');

        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Hapus transaksi.
     */
    public function destroy(Transaction $transaction)
    {
        try {
            $synced = $transaction->synced_to_sheets;
            
            // Backup object info
            $transactionToSync = clone $transaction;

            $transaction->delete();

            $msg = 'Transaksi berhasil dihapus.';

            // Jika pernah disync ke Sheets, coba hapus juga dari sana
            if ($synced) {
                try {
                    $sheetDeleted = $this->sheetService->deleteTransaction($transactionToSync);
                    if ($sheetDeleted) {
                        $msg .= ' (Baris di Google Sheets otomatis dihapus).';
                    } else {
                        $msg .= ' (Data di DB terhapus, namun gagal menemukan/menghapus baris di Google Sheets otomatis, silakan hapus manual).';
                    }
                } catch (\Exception $e) {
                    $msg .= ' (Error menghapus dari Sheets).';
                }
            }

            return redirect()->route('transactions.index')->with('success', $msg);
        } catch (\Exception $e) {
            Log::error('Failed to delete transaction', ['error' => $e->getMessage()]);
            return back()->with('error', 'Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Setup Google Sheets headers (sekali saja).
     */
    public function setupSheets()
    {
        try {
            $result = $this->sheetService->setupHeaders();

            if ($result) {
                return back()->with('success', 'Header Google Sheets berhasil dibuat.');
            }

            return back()->with('error', 'Gagal membuat header Google Sheets.');
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * API: Ambil data nasabah berdasarkan No Telp.
     */
    public function getCustomerByPhone($phone)
    {
        $transaction = Transaction::where('customer_phone', $phone)
            ->orderBy('created_at', 'desc')
            ->first();

        if ($transaction) {
            return response()->json([
                'found' => true,
                'customer_type' => $transaction->customer_type,
                'customer_name' => $transaction->customer_name,
                'customer_birthplace' => $transaction->customer_birthplace,
                'customer_birthdate' => $transaction->customer_birthdate,
                'customer_id_number' => $transaction->customer_id_number,
                'gender' => $transaction->gender,
                'occupation' => $transaction->occupation,
                'nationality' => $transaction->nationality,
                'address' => $transaction->address,
            ]);
        }

        return response()->json(['found' => false]);
    }
}
