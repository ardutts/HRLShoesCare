<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ulasan extends Model
{
    use HasFactory;

    protected $table = 'ulasan';

    protected $primaryKey = 'id_ulasan';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id_pesanan',
        'id_pelanggan',
        'rating',
        'komentar',
        'foto_ulasan',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pelanggan()
    {
        return $this->belongsTo(User::class, 'id_pelanggan', 'id_users');
    }

    /**
     * Rating dalam bentuk bintang (mis. "★★★★☆"), skala 1-5.
     */
    public function getRatingBintangAttribute(): string
    {
        $rating = max(0, min(5, (int) $this->rating));

        return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
    }

    /**
     * URL foto ulasan (bila ada).
     */
    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto_ulasan ? asset($this->foto_ulasan) : null;
    }
}
