<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatusPesanan extends Model
{
    use HasFactory;

    protected $table = 'status_pesanan';

    protected $primaryKey = 'id_status_pencucian';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_detail_pesanan',
        'status_proses',
        'catatan_kondisi',
    ];

    /** @var array<int, string> */
    public const PROSES = [
        'diterima',
        'diproses',
        'selesai',
    ];

    public function detailPesanan()
    {
        return $this->belongsTo(DetailPesanan::class, 'id_detail_pesanan', 'id_detail_pesanan');
    }

    /**
     * Label tahapan proses yang mudah dibaca.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_proses) {
            'diterima' => 'Diterima',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
            default => ucwords(str_replace('_', ' ', (string) $this->status_proses)),
        };
    }

    /**
     * Kelas CSS badge untuk tahapan proses.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_proses) {
            'diterima' => 'badge--info',
            'diproses' => 'badge--warning',
            'selesai' => 'badge--success',
            default => '',
        };
    }
}
