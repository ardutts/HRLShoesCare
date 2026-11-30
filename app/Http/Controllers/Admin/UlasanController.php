<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ulasan;

class UlasanController extends Controller
{
    /**
     * Daftar ulasan & rating dari pelanggan.
     */
    public function index()
    {
        $ulasans = Ulasan::with(['pelanggan', 'pesanan'])
            ->orderByDesc('id_ulasan')
            ->get();

        return view('admin.ulasan.index', compact('ulasans'));
    }
}
