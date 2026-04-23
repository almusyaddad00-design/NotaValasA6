<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')
                  ->constrained('transactions')
                  ->onDelete('cascade');
            $table->string('currency_code', 10)->comment('Kode valas: USD, SGD, EUR, dll');
            $table->decimal('amount', 20, 4)->comment('Jumlah valas');
            $table->decimal('rate', 20, 4)->comment('Harga satuan / kurs dalam IDR');
            $table->decimal('total', 20, 4)->comment('Total = amount x rate dalam IDR');
            $table->timestamps();

            $table->index('currency_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
    }
};
