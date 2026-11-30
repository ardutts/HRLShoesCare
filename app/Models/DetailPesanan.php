<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailPesanan extends Model
{
    use HasFactory;

    protected $table = 'detail_pesanan';

    protected $primaryKey = 'id_detail_pesanan';

    public $timestamps = false;

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pesanan',
        'id_layanan',
        'jumlah',
        'harga',
        'subtotal',
    ];

    protected $casts = [
        'harga' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class, 'id_layanan', 'id_layanan');
    }

    public function statusPesanan()
    {
        return $this->hasMany(StatusPesanan::class, 'id_detail_pesanan', 'id_detail_pesanan');
    }

    /**
     * Status pencucian terbaru untuk item ini (pelacakan posisi pengerjaan).
     */
    public function statusTerakhir()
    {
        return $this->hasOne(StatusPesanan::class, 'id_detail_pesanan', 'id_detail_pesanan')
            ->latestOfMany('id_status_pencucian');
    }

    /**
     * Harga satuan dalam format Rupiah.
     */
    public function getHargaRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->harga, 0, ',', '.');
    }

    /**
     * Subtotal dalam format Rupiah.
     */
    public function getSubtotalRupiahAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->subtotal, 0, ',', '.');
    }
}
