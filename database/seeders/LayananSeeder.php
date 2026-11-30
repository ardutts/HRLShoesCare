<?php

namespace Database\Seeders;

use App\Models\Layanan;
use Illuminate\Database\Seeder;

class LayananSeeder extends Seeder
{
    /**
     * Data layanan awal HRLShoesCare.
     *
     * CATATAN PENTING:
     * - Jalankan ulang seeder ini (php artisan db:seed --class=LayananSeeder)
     *   setiap kali data layanan berubah: updateOrCreate pada run()
     *   memperbarui baris dengan nama_layanan yang sama, bukan menggandakan.
     * - Gambar tiap layanan dibaca otomatis dari public/image/layanan/
     *   memakai nama layanan tanpa spasi + ".jpg", mis. "Fast Clean" ->
     *   fastclean.jpg, "Hat Clean" -> hatclean.jpg. Nama berkas yang
     *   berbeda dapat dipetakan lewat Layanan::IMAGE_ALIAS.
     *
     * @var array<int, array<string, mixed>>
     */
    protected array $layanans = [
        [
            'nama_layanan' => 'Fast Clean',
            'deskripsi' => 'Pembersihan cepat untuk sepatu casual dan sneakers ringan.',
            'harga' => 35000,
            'estimasi_pengerjaan' => '1 Hari',
        ],
        [
            'nama_layanan' => 'Deep Clean',
            'deskripsi' => 'Pembersihan menyeluruh untuk menghilangkan kotoran yang lebih membandel.',
            'harga' => 45000,
            'estimasi_pengerjaan' => '1-3 hari',
        ],
        [
            'nama_layanan' => 'Hard Clean',
            'deskripsi' => 'Pembersihan khusus untuk kotoran berat dan noda membandel.',
            'harga' => 50000,
            'estimasi_pengerjaan' => '1-3 Hari',
        ],
        [
            'nama_layanan' => 'Women Shoes',
            'deskripsi' => 'Perawatan khusus untuk sepatu wanita dengan penanganan sesuai kebutuhan.',
            'harga' => 40000,
            'estimasi_pengerjaan' => '1-3 Hari',
        ],
        [
            'nama_layanan' => 'Unyellowing',
            'deskripsi' => 'Perawatan untuk membantu mengurangi warna kuning pada bagian sepatu.',
            'harga' => 55000,
            'estimasi_pengerjaan' => '5 Hari',
        ],
        [
            'nama_layanan' => 'Rewhitening',
            'deskripsi' => 'Perawatan untuk mengembalikan tampilan putih agar terlihat lebih cerah.',
            'harga' => 60000,
            'estimasi_pengerjaan' => '5 Hari',
        ],
        [
            'nama_layanan' => 'Repaint',
            'deskripsi' => 'Pengecatan ulang pada bagian sepatu yang warna atau tampilannya memudar.',
            'harga' => 100000,
            'estimasi_pengerjaan' => '5 Hari',
        ],
        [
            'nama_layanan' => 'Glue Minor Repair',
            'deskripsi' => 'Perbaikan ringan pada bagian sepatu yang terlepas atau membutuhkan pengeleman ulang.',
            'harga' => 75000,
            'estimasi_pengerjaan' => '1 Hari',
        ],
        [
            'nama_layanan' => 'Bag Clean',
            'deskripsi' => 'Pembersihan dan perawatan tas untuk menjaga kebersihan dan kondisi material.',
            'harga' => 50000,
            'estimasi_pengerjaan' => '3 Hari',
        ],
        [
            'nama_layanan' => 'Hat Clean',
            'deskripsi' => 'Pembersihan dan perawatan topi agar kembali bersih dan nyaman dipakai.',
            'harga' => 40000,
            'estimasi_pengerjaan' => '1-3 Hari',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->layanans as $layanan) {
            // updateOrCreate mencegah data ganda jika seeder dijalankan ulang.
            Layanan::updateOrCreate(
                ['nama_layanan' => $layanan['nama_layanan']],
                $layanan
            );
        }
    }
}
