<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Struktur mengikuti dokumen skripsi "Tabel Pesanan".
     *
     * Tambahan minimal (disetujui):
     * - id_voucher  : relasi penerapan voucher pada pesanan (sesuai keterangan ERD).
     * - metode_pengantaran : alur pemesanan menyebut "dijemput" / "antar sendiri".
     */
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->increments('id_pesanan');                 // PK auto increment
            $table->unsignedInteger('id_pelanggan');          // FK -> users.id_users
            $table->unsignedInteger('id_voucher')->nullable(); // FK -> voucher.id_voucher (opsional)
            $table->dateTime('tgl_pesanan');
            $table->decimal('total_harga', 10, 2)->default(0);
            // Nilai status transaksi mengikuti dokumen (diproses, ditolak, selesai, dibatalkan);
            // 'menunggu_pembayaran' sebagai nilai awal yang akan dikonfirmasi pada tahap pembayaran.
            $table->string('status_pesanan', 50)->default('menunggu_pembayaran');
            $table->string('metode_pengantaran', 50)->nullable(); // dijemput / antar_sendiri
            $table->timestamps();

            $table->foreign('id_pelanggan')->references('id_users')->on('users');
            $table->foreign('id_voucher')->references('id_voucher')->on('voucher')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
