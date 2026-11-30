<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['jenis_sepatu', 'created_at', 'updated_at'] as $column) {
            if (Schema::hasColumn('detail_pesanan', $column)) {
                Schema::table('detail_pesanan', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }

    public function down(): void
    {
        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->string('jenis_sepatu', 50)->nullable();
            $table->timestamps();
        });
    }
};
