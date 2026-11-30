<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStatusPencucianRequest;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use App\Models\StatusPesanan;
use Illuminate\Support\Facades\DB;

class StatusPencucianController extends Controller
{
    /**
     * Menambahkan catatan tahapan pencucian untuk sebuah item pesanan.
     *
     * Tabel `status_pesanan` merekam histori tahapan pengerjaan, sehingga
     * setiap pembaruan disimpan sebagai baris baru (bukan menimpa).
     */
    public function store(StoreStatusPencucianRequest $request, DetailPesanan $detailPesanan)
    {
        DB::transaction(function () use ($request, $detailPesanan) {
            StatusPesanan::create([
                'id_detail_pesanan' => $detailPesanan->id_detail_pesanan,
                'status_proses' => $request->input('status_proses'),
                'catatan_kondisi' => $request->input('catatan_kondisi'),
            ]);

            $pesanan = Pesanan::with('detailPesanan.statusTerakhir')
                ->findOrFail($detailPesanan->id_pesanan);
            $statuses = $pesanan->detailPesanan
                ->map(fn (DetailPesanan $detail) => $detail->statusTerakhir?->status_proses);

            if ($statuses->isNotEmpty() && $statuses->every(fn ($status) => $status === 'selesai')) {
                $pesanan->update(['status_pesanan' => 'selesai']);
                $pesanan->catatRiwayat('Selesai');
            } elseif ($statuses->contains('diproses')) {
                $pesanan->update(['status_pesanan' => 'diproses']);
            } elseif ($statuses->contains('diterima')) {
                $pesanan->update(['status_pesanan' => 'diterima']);
            }
        });

        return redirect()
            ->route('admin.pesanan.show', $detailPesanan->id_pesanan)
            ->with('status', 'Status pencucian berhasil diperbarui.');
    }
}
