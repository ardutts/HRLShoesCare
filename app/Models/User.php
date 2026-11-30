<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    /**
     * Nama tabel yang digunakan model ini.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * Primary key tabel (bukan "id"), mengikuti dokumen skripsi.
     *
     * @var string
     */
    protected $primaryKey = 'id_users';

    /**
     * Primary key bertipe auto increment integer.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Tipe data primary key.
     *
     * @var string
     */
    protected $keyType = 'int';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama',
        'email',
        'password',
        'no_hp',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'password' => 'hashed',
    ];

    /**
     * Apakah pengguna memiliki hak akses Admin/Owner.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'Admin/Owner';
    }

    /**
     * Apakah pengguna memiliki hak akses Customer.
     */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function pesanan()
    {
        return $this->hasMany(Pesanan::class, 'id_pelanggan', 'id_users');
    }

    public function riwayatPesanan()
    {
        return $this->hasMany(RiwayatPesanan::class, 'id_pelanggan', 'id_users');
    }

    public function ulasan()
    {
        return $this->hasMany(Ulasan::class, 'id_pelanggan', 'id_users');
    }
}
