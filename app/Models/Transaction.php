<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property \Illuminate\Support\Carbon $transaction_date
 * @property \Illuminate\Support\Carbon|null $customer_birthdate
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'nota_number',
        'transaction_date',
        'type',
        'customer_type',
        'customer_name',
        'customer_phone',
        'customer_birthplace',
        'customer_birthdate',
        'customer_id_number',
        'gender',
        'occupation',
        'nationality',
        'address',
        'payment_method',
        'bank_account_number',
        'grand_total',
        'synced_to_sheets',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'customer_birthdate' => 'date',
        'grand_total' => 'decimal:2',
        'synced_to_sheets' => 'boolean',
    ];

    /**
     * Relasi ke item-item valas dalam transaksi ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    /**
     * Generate nomor nota otomatis.
     * Format: KHV-YYYYMMDD-XXXX
     */
    public static function generateNotaNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "KHV-{$date}-";

        $lastNota = static::where('nota_number', 'like', "{$prefix}%")
            ->orderBy('nota_number', 'desc')
            ->first();

        if ($lastNota) {
            $lastNumber = (int) substr($lastNota->nota_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
}
