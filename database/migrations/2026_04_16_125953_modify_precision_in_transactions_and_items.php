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
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('grand_total', 20, 4)->change();
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->decimal('amount', 20, 4)->change();
            $table->decimal('rate', 20, 4)->change();
            $table->decimal('total', 20, 4)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('grand_total', 20, 2)->change();
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->decimal('amount', 20, 2)->change();
            $table->decimal('rate', 20, 2)->change();
            $table->decimal('total', 20, 2)->change();
        });
    }
};
