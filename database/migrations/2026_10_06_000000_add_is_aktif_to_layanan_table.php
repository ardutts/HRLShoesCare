<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom status aktif pada layanan.
     *
     * Owner/Admin dapat menonaktifkan layanan tanpa menghapus
     * datanya, sehingga riwayas pesanan tetap utuh. Layanan
     * yang tidak aktif tidak dapat dipesan customer.
     */
    public function up(): void
    {
        Schema::table('layanan', function (Blueprint $table) {
            $table->boolean('is_aktif')->default(true)->after('estimasi_pengerjaan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('layanan', function (Blueprint $table) {
            $table->dropColumn('is_aktif');
        });
    }
};
