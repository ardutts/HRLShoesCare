<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;

class PembayaranController extends Controller
{
    /**
     * Riwayat pembayaran dengan status yang diperbarui oleh Midtrans.
     */
    public function index()
    {
        $pembayarans = Pembayaran::with(['pesanan.pelanggan'])
            ->orderByDesc('id_pembayaran')
            ->get();

        return view('admin.pembayaran.index', compact('pembayarans'));
    }
}
