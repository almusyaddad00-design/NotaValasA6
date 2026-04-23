<?php

use App\Http\Controllers\TransactionController;
use App\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Nota Valas A6
|--------------------------------------------------------------------------
*/

// Redirect root ke halaman transaksi
Route::get('/', function () {
    return redirect()->route('transactions.index');
});

// Transaksi
Route::prefix('transactions')->name('transactions.')->group(function () {
    Route::get('/', [TransactionController::class, 'index'])->name('index');
    Route::get('/create', [TransactionController::class, 'create'])->name('create');
    Route::post('/', [TransactionController::class, 'store'])->name('store');
    Route::get('/{transaction}', [TransactionController::class, 'show'])->name('show');
    Route::get('/{transaction}/print', [TransactionController::class, 'print'])->name('print');
    Route::post('/{transaction}/resync', [TransactionController::class, 'resync'])->name('resync');
    Route::delete('/{transaction}', [TransactionController::class, 'destroy'])->name('destroy');
    Route::get('/api/customer/{phone}', [TransactionController::class, 'getCustomerByPhone'])->name('api.customer');
});

// Google Sheets setup
Route::post('/setup-sheets', [TransactionController::class, 'setupSheets'])->name('setup.sheets');

// Sistem / Pengaturan
Route::get('/system/settings', [SystemController::class, 'settings'])->name('system.settings');
Route::post('/system/reset', [SystemController::class, 'resetData'])->name('system.reset');
Route::get('/system/backup', [SystemController::class, 'downloadBackup'])->name('system.backup');
