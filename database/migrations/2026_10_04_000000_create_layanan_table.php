<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Struktur tabel sesuai dokumen skripsi (tabel: layanan).
     * Catatan: tabel ini sengaja TIDAK menambahkan kolom `kategori` maupun
     * `gambar`, karena dokumen skripsi hanya mendefinisikan kolom di bawah ini.
     */
    public function up(): void
    {
        Schema::create('layanan', function (Blueprint $table) {
            $table->increments('id_layanan');            // integer primary key auto increment
            $table->string('nama_layanan', 100);         // VARCHAR(100)
            $table->text('deskripsi');                   // TEXT
            $table->decimal('harga', 10, 2)->default(0); // DECIMAL(10,2), 0 = belum ditentukan
            $table->string('estimasi_pengerjaan', 50);   // VARCHAR(50)
            $table->timestamps();                        // created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('layanan');
    }
};
