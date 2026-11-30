<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Struktur mengikuti dokumen skripsi "Tabel Status Pesanan"
     * (tracking tahapan pengerjaan cuci sepatu per detail pesanan).
     */
    public function up(): void
    {
        Schema::create('status_pesanan', function (Blueprint $table) {
            $table->increments('id_status_pencucian');        // PK auto increment
            $table->unsignedInteger('id_detail_pesanan');     // FK -> detail_pesanan.id_detail_pesanan
            $table->enum('status_proses', [
                'diterima',
                'diproses',
                'selesai',
            ]);
            $table->text('catatan_kondisi')->nullable();
            $table->timestamps();

            $table->foreign('id_detail_pesanan')->references('id_detail_pesanan')->on('detail_pesanan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_pesanan');
    }
};
