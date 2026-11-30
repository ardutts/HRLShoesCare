<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->dropForeign(['id_layanan']);
            $table->unsignedInteger('id_layanan')->nullable()->change();
            $table->foreign('id_layanan')
                ->references('id_layanan')
                ->on('layanan')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->dropForeign(['id_layanan']);
            $table->unsignedInteger('id_layanan')->nullable(false)->change();
            $table->foreign('id_layanan')
                ->references('id_layanan')
                ->on('layanan');
        });
    }
};
