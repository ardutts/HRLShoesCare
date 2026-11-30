<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const STATUS_LAMA = [
        'pencucian' => 'diproses',
        'pengeringan' => 'diproses',
        'quality_check' => 'diproses',
        'siap_diambil' => 'selesai',
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE status_pesanan MODIFY status_proses '
                ."ENUM('diterima', 'diproses', 'selesai', 'pencucian', 'pengeringan', 'quality_check', 'siap_diambil') NOT NULL"
            );
        }

        foreach (self::STATUS_LAMA as $lama => $baru) {
            DB::table('status_pesanan')
                ->where('status_proses', $lama)
                ->update(['status_proses' => $baru]);
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE status_pesanan MODIFY status_proses '
                ."ENUM('diterima', 'diproses', 'selesai') NOT NULL"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE status_pesanan MODIFY status_proses '
                ."ENUM('diterima', 'diproses', 'selesai', 'pencucian', 'pengeringan', 'quality_check', 'siap_diambil') NOT NULL"
            );
        }

        DB::table('status_pesanan')
            ->where('status_proses', 'diproses')
            ->update(['status_proses' => 'pencucian']);
        DB::table('status_pesanan')
            ->where('status_proses', 'selesai')
            ->update(['status_proses' => 'siap_diambil']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE status_pesanan MODIFY status_proses '
                ."ENUM('diterima', 'pencucian', 'pengeringan', 'quality_check', 'siap_diambil') NOT NULL"
            );
        }
    }
};
