<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    use HasFactory;

    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pelanggan',
        'id_voucher',
        'tgl_pesanan',
        'total_harga',
        'status_pesanan',
        'metode_pengantaran',
        'alamat',
    ];

    protected $casts = [
        'tgl_pesanan' => 'datetime',
        'total_harga' => 'decimal:2',
    ];

    /**
     * Pemilik pesanan (tabel users).
     */
    public function pelanggan()
    {
        return $this->belongsTo(User::class, 'id_pelanggan', 'id_users');
    }

    /**
     * Voucher yang diterapkan pada pesanan (opsional).
     */
    public function voucher()
    {
        return $this->belongsTo(Voucher::class, 'id_voucher', 'id_voucher');
    }

    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'id_pesanan', 'id_pesanan');
    }

    public function riwayatPesanan()
    {
        return $this->hasMany(RiwayatPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function ulasan()
    {
        return $this->hasMany(Ulasan::class, 'id_pesanan', 'id_pesanan');
    }

    /**
     * Daftar status pesanan beserta labelnya.
     *
     * 'menunggu_pembayaran' ditetapkan saat pemesanan, lalu berubah menjadi
     * 'menunggu_verifikasi' setelah customer mengirim pembayaran. Setelah
     * pembayaran dikonfirmasi, pesanan diterima lalu masuk proses pengerjaan.
     *
     * @var array<string, string>
     */
    public const STATUS_LABEL = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi Pembayaran',
        'diterima' => 'Diterima',
        'diproses' => 'Di Proses',
        'ditolak' => 'Ditolak',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * Label status pesanan dari sebuah nilai status.
     */
    public static function labelStatus(?string $status): string
    {
        return static::STATUS_LABEL[$status]
            ?? ucwords(str_replace('_', ' ', (string) $status));
    }

    public function getStatusLabelAttribute(): string
    {
        return static::labelStatus($this->status_pesanan);
    }

    /**
     * Kelas CSS badge untuk status pesanan.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_pesanan) {
            'menunggu_pembayaran', 'menunggu_verifikasi' => 'badge--warning',
            'diterima' => 'badge--info',
            'diproses' => 'badge--info',
            'selesai' => 'badge--success',
            'ditolak', 'dibatalkan' => 'badge--danger',
            default => '',
        };
    }

    /**
     * Label metode pengantaran yang mudah dibaca.
     */
    public function getPengantaranLabelAttribute(): string
    {
        return match ($this->metode_pengantaran) {
            'dijemput' => 'Dijemput',
            'antar_sendiri' => 'Antar Sendiri',
            default => 'Belum ditentukan',
        };
    }

    /**
     * Total harga dalam format Rupiah.
     */
    public function getTotalRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->total_harga, 0, ',', '.');
    }

    /**
     * Apakah pesanan sudah pernah diberi ulasan oleh pelanggan.
     */
    public function sudahDiulas(): bool
    {
        return $this->ulasan()->exists();
    }

    /**
     * Mencatat / memperbarui rekam jejak pesanan pada tabel `riwayat_pesanan`.
     *
     * Dipanggil saat pesanan mencapai status akhir (mis. "Selesai" / "Ditolak"),
     * sesuai keterangan dokumen: tabel riwayat_pesanan menyimpan total transaksi
     * beserta status akhir pesanan.
     */
    public function catatRiwayat(string $statusTerakhir, ?string $catatan = null): RiwayatPesanan
    {
        return RiwayatPesanan::updateOrCreate(
            ['id_pesanan' => $this->id_pesanan],
            [
                'id_pelanggan' => $this->id_pelanggan,
                'tgl_pesanan' => $this->tgl_pesanan,
                'total_harga' => $this->total_harga,
                'status_terakhir' => $statusTerakhir,
                'catatan' => $catatan,
            ]
        );
    }

    /**
     * Total sebelum potongan voucher (jumlah seluruh subtotal item).
     */
    public function getTotalSebelumDiskonAttribute(): float
    {
        return (float) $this->detailPesanan->sum('subtotal');
    }

    /**
     * Nominal potongan voucher yang diterapkan pada pesanan ini.
     */
    public function getDiskonNominalAttribute(): float
    {
        return max(0, $this->total_sebelum_diskon - (float) $this->total_harga);
    }

    /**
     * Nominal potongan voucher dalam format Rupiah.
     */
    public function getDiskonRupiahAttribute(): string
    {
        return 'Rp ' . number_format($this->diskon_nominal, 0, ',', '.');
    }
}
