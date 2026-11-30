<?php

namespace App\Http\Controllers;

use App\Models\Layanan;

class LayananController extends Controller
{
 
    public function index()
    {
        $layanans = Layanan::aktif()->orderBy('id_layanan')->get();

        return view('layanan.index', compact('layanans'));
    }

    public function show(Layanan $layanan)
    {
        return view('layanan.show', compact('layanan'));
    }
}
