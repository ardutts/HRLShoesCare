<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\StatusPesanan;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    /**
     * Daftar seluruh pesanan yang masuk.
     */
    public function index()
    {
        $pesanans = Pesanan::with('pelanggan')
            ->withCount('detailPesanan')
            ->orderByDesc('id_pesanan')
            ->get();

        return view('admin.pesanan.index', compact('pesanans'));
    }

    /**
     * Detail pesanan + pengelolaan status pencucian tiap item.
     */
    public function show(Pesanan $pesanan)
    {
        $pesanan->load([
            'pelanggan',
            'detailPesanan.layanan',
            'detailPesanan.statusPesanan' => fn ($q) => $q->orderByDesc('id_status_pencucian'),
            'pembayaran',
        ]);

        return view('admin.pesanan.show', [
            'pesanan' => $pesanan,
            'tahapan' => StatusPesanan::PROSES,
        ]);
    }

    /**
     * Menandai pesanan selesai.
     *
     * Setelah selesai, pesanan dicatat pada tabel `riwayat_pesanan`
     * (status_terakhir = "Selesai") dan customer dapat memberikan ulasan.
     */
    public function selesaikan(Pesanan $pesanan)
    {
        if ($pesanan->status_pesanan === 'selesai') {
            return redirect()
                ->route('admin.pesanan.show', $pesanan->id_pesanan)
                ->with('error', 'Pesanan ini sudah berstatus selesai.');
        }

        DB::transaction(function () use ($pesanan) {
            $pesanan->update(['status_pesanan' => 'selesai']);
            $pesanan->catatRiwayat('Selesai');
        });

        return redirect()
            ->route('admin.pesanan.show', $pesanan->id_pesanan)
            ->with('status', 'Pesanan ditandai selesai. Customer kini dapat memberikan ulasan.');
    }
}
