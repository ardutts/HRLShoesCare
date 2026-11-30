<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pesanan',
        'tanggal_pembayaran',
        'metode_pembayaran',
        'jumlah_pembayaran',
        'status_pembayaran',
        'midtrans_order_id',
        'midtrans_payment_channel',
        'midtrans_transaction_id',
        'midtrans_snap_token',
    ];

    protected $casts = [
        'tanggal_pembayaran' => 'datetime',
        'jumlah_pembayaran' => 'decimal:2',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    /**
     * Label status pembayaran yang mudah dibaca.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_pembayaran) {
            'menunggu_pembayaran' => 'Menunggu Pembayaran Tunai',
            'menunggu_verifikasi' => $this->midtrans_order_id ? 'Menunggu Pembayaran Online' : 'Menunggu Verifikasi',
            'terverifikasi' => 'Terverifikasi',
            'ditolak' => 'Ditolak',
            default => ucwords(str_replace('_', ' ', (string) $this->status_pembayaran)),
        };
    }

    /**
     * Kelas CSS badge untuk status pembayaran.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_pembayaran) {
            'menunggu_pembayaran' => 'badge--warning',
            'menunggu_verifikasi' => 'badge--warning',
            'terverifikasi' => 'badge--success',
            'ditolak' => 'badge--danger',
            default => '',
        };
    }

    /**
     * Jumlah pembayaran dalam format Rupiah.
     */
    public function getJumlahRupiahAttribute(): string
    {
        return 'Rp '.number_format((float) $this->jumlah_pembayaran, 0, ',', '.');
    }
}
