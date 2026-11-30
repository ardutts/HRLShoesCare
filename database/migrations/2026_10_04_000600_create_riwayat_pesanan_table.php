<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Struktur mengikuti dokumen skripsi "Tabel Riwayat Pesanan".
     */
    public function up(): void
    {
        Schema::create('riwayat_pesanan', function (Blueprint $table) {
            $table->increments('id_riwayat');                // PK auto increment
            $table->unsignedInteger('id_pesanan');           // FK -> pesanan.id_pesanan
            $table->unsignedInteger('id_pelanggan');         // FK -> users.id_users
            $table->dateTime('tgl_pesanan');
            $table->decimal('total_harga', 10, 2);
            $table->string('status_terakhir', 50);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnDelete();
            $table->foreign('id_pelanggan')->references('id_users')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pesanan');
    }
};
