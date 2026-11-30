<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahan minimal: kolom `alamat` pada tabel `pesanan`.
     *
     * Alasan teknis: alur pemesanan pada dokumen skripsi meminta customer
     * mengisi "nama, nomor telepon, alamat, jenis sepatu, dan metode
     * pengantaran" (khususnya alamat dibutuhkan untuk metode "dijemput"),
     * sedangkan tabel `pesanan` pada spesifikasi basis data belum memiliki
     * kolom alamat. Kolom dibuat nullable agar tidak mengubah data lama.
     */
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('alamat', 255)->nullable()->after('metode_pengantaran');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn('alamat');
        });
    }
};
