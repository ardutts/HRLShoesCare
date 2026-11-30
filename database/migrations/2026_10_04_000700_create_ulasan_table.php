<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Struktur mengikuti dokumen skripsi "Tabel Ulasan dan Rating".
     */
    public function up(): void
    {
        Schema::create('ulasan', function (Blueprint $table) {
            $table->increments('id_ulasan');                 // PK auto increment
            $table->unsignedInteger('id_pesanan');           // FK -> pesanan.id_pesanan
            $table->unsignedInteger('id_pelanggan');         // FK -> users.id_users
            $table->tinyInteger('rating');                   // skala 1-5
            $table->text('komentar')->nullable();
            $table->string('foto_ulasan', 255)->nullable();
            $table->timestamps();

            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnDelete();
            $table->foreign('id_pelanggan')->references('id_users')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
