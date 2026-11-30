<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Struktur dasar tabel pembayaran; kolom transaksi Midtrans ditambahkan
     * melalui migrasi terpisah agar data lama tetap kompatibel.
     */
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->increments('id_pembayaran');             // PK auto increment
            $table->unsignedInteger('id_pesanan');           // FK -> pesanan.id_pesanan
            $table->dateTime('tanggal_pembayaran');
            $table->string('metode_pembayaran', 50);
            $table->decimal('jumlah_pembayaran', 10, 2);
            $table->string('status_pembayaran', 50)->default('menunggu_verifikasi');
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
