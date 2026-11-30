<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Akun Admin/Owner untuk keperluan pengujian sistem.
     *
     * CATATAN PENTING:
     * - Akun ini adalah akun UJI (domain .test), BUKAN kredensial resmi
     *   HRLShoesCare. Ganti dengan kredensial sebenarnya sebelum sistem
     *   digunakan pada lingkungan nyata.
     * - Kata sandi disimpan ter-hash otomatis oleh cast 'hashed' pada model User.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@hrlshoescare.test'],
            [
                'nama' => 'Admin HRLShoesCare',
                'password' => '12345678',
                'no_hp' => null,
                'role' => 'Admin/Owner',
            ]
        );
    }
}
