<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahan minimal: kolom `bukti_pembayaran` pada tabel `pembayaran`.
     *
     * Alasan teknis: alur konfirmasi pembayaran pada dokumen menyatakan
     * Admin/Owner "memeriksa kelayakan serta keabsahan bukti pembayaran yang
     * dikirimkan oleh pelanggan", namun tabel `pembayaran` pada spesifikasi
     * basis data belum memiliki kolom untuk menyimpan berkas bukti tersebut.
     * Kolom dibuat nullable (opsional) agar tidak mengubah data lama.
     */
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('bukti_pembayaran', 255)->nullable()->after('status_pembayaran');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropColumn('bukti_pembayaran');
        });
    }
};
