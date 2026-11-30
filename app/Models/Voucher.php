<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use HasFactory;

    protected $table = 'voucher';

    protected $primaryKey = 'id_voucher';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'kode_promo',
        'tipe_diskon',
        'nilai_diskon',
        'min_transaksi',
        'tgl_mulai',
        'tgl_berakhir',
    ];

    protected $casts = [
        'tgl_mulai' => 'date',
        'tgl_berakhir' => 'date',
    ];

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'id_voucher', 'id_voucher');
    }

    /**
     * Voucher yang sedang berlaku (berdasarkan tanggal).
     */
    public function scopeAktif($query)
    {
        $hariIni = now()->toDateString();

        return $query->whereDate('tgl_mulai', '<=', $hariIni)
            ->whereDate('tgl_berakhir', '>=', $hariIni);
    }

    /**
     * Apakah voucher sedang dalam masa berlaku.
     */
    public function berlaku(): bool
    {
        if (! $this->tgl_mulai || ! $this->tgl_berakhir) {
            return false;
        }

        $hariIni = now()->startOfDay();

        return $hariIni->greaterThanOrEqualTo($this->tgl_mulai->startOfDay())
            && $hariIni->lessThanOrEqualTo($this->tgl_berakhir->endOfDay());
    }

    /**
     * Menghitung nominal potongan untuk sebuah total transaksi.
     * Hasil tidak akan melebihi total transaksi.
     */
    public function hitungDiskon(float $total): float
    {
        $diskon = $this->tipe_diskon === 'persen'
            ? $total * ((float) $this->nilai_diskon / 100)
            : (float) $this->nilai_diskon;

        return (float) min($diskon, $total);
    }

    /**
     * Label besaran diskon (mis. "10%" atau "Rp 5.000").
     */
    public function getDiskonLabelAttribute(): string
    {
        if ($this->tipe_diskon === 'persen') {
            $teks = rtrim(rtrim(number_format((float) $this->nilai_diskon, 2, ',', '.'), '0'), ',');

            return $teks . '%';
        }

        return 'Rp ' . number_format((float) $this->nilai_diskon, 0, ',', '.');
    }

    /**
     * Label periode berlaku (mis. "01-10-2026 s/d 31-10-2026").
     */
    public function getPeriodeLabelAttribute(): string
    {
        return ($this->tgl_mulai?->format('d-m-Y') ?? '-')
            . ' s/d '
            . ($this->tgl_berakhir?->format('d-m-Y') ?? '-');
    }

    /**
     * Minimal transaksi dalam format Rupiah.
     */
    public function getMinTransaksiRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->min_transaksi, 0, ',', '.');
    }
}
