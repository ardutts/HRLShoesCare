<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class VoucherSeeder extends Seeder
{
    /**
     * Data voucher promo awal.
     *
     * @var array<int, array<string, mixed>>
     */
    protected array $vouchers = [
        [
            'kode_promo' => 'DISKON10',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 10,
            'min_transaksi' => 50000,
            'tgl_mulai' => '2026-01-01',
            'tgl_berakhir' => '2026-12-31',
        ],
        [
            'kode_promo' => 'HEMAT5K',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'min_transaksi' => 30000,
            'tgl_mulai' => '2026-01-01',
            'tgl_berakhir' => '2026-12-31',
        ],
        [
            'kode_promo' => 'NEWUSER15',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 15,
            'min_transaksi' => 100000,
            'tgl_mulai' => '2026-01-01',
            'tgl_berakhir' => '2026-12-31',
        ],
    ];

    public function run(): void
    {
        foreach ($this->vouchers as $voucher) {
            Voucher::updateOrCreate(
                ['kode_promo' => $voucher['kode_promo']],
                $voucher
            );
        }
    }
}