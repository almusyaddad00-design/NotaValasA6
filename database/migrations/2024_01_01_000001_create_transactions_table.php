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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('nota_number', 50)->unique()->comment('Nomor Nota unik');
            $table->date('transaction_date')->comment('Tanggal transaksi');
            $table->enum('type', ['JUAL', 'BELI'])->comment('Jenis transaksi: Jual atau Beli');
            $table->enum('customer_type', ['PERORANGAN', 'PERUSAHAAN'])->default('PERORANGAN');
            $table->string('customer_name', 255)->comment('Nama nasabah');
            $table->string('customer_phone', 30)->comment('No. Telepon nasabah');
            $table->string('customer_birthplace', 100)->nullable()->comment('Tempat lahir');
            $table->date('customer_birthdate')->nullable()->comment('Tanggal lahir');
            $table->string('customer_id_number', 50)->nullable()->comment('No. ID / KTP');
            $table->enum('gender', ['PRIA', 'WANITA'])->comment('Jenis Kelamin');
            $table->string('occupation', 100)->nullable()->comment('Pekerjaan');
            $table->string('nationality', 100)->nullable()->default('Indonesia')->comment('Warganegara');
            $table->text('address')->nullable()->comment('Alamat');
            $table->enum('payment_method', ['CASH', 'TRANSFER'])->default('CASH')->comment('Metode Pembayaran');
            $table->string('bank_account_number', 50)->nullable()->comment('No. Rekening jika transfer');
            $table->decimal('grand_total', 20, 4)->default(0)->comment('Total keseluruhan dalam IDR');
            $table->boolean('synced_to_sheets')->default(false)->comment('Status sinkronisasi ke Google Sheets');
            $table->timestamps();

            $table->index('transaction_date');
            $table->index('type');
            $table->index('customer_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
