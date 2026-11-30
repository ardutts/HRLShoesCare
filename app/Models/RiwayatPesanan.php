<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatPesanan extends Model
{
    use HasFactory;

    protected $table = 'riwayat_pesanan';

    protected $primaryKey = 'id_riwayat';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pesanan',
        'id_pelanggan',
        'tgl_pesanan',
        'total_harga',
        'status_terakhir',
        'catatan',
    ];

    protected $casts = [
        'tgl_pesanan' => 'datetime',
        'total_harga' => 'decimal:2',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pelanggan()
    {
        return $this->belongsTo(User::class, 'id_pelanggan', 'id_users');
    }
}
