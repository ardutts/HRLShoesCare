<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    /**
     * Laporan transaksi berdasarkan periode tanggal.
     *
     * Definisi "pendapatan" mengikuti dashboard: hanya pesanan dengan
     * pembayaran terverifikasi (status "diproses" atau "selesai").
     */
    public function index(Request $request)
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $dari = $data['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $data['sampai'] ?? now()->toDateString();

        $rentang = [$dari . ' 00:00:00', $sampai . ' 23:59:59'];

        $transaksi = Pesanan::with('pelanggan')
            ->whereBetween('tgl_pesanan', $rentang)
            ->orderByDesc('id_pesanan')
            ->get();

        $totalPendapatan = (float) Pesanan::whereBetween('tgl_pesanan', $rentang)
            ->whereIn('status_pesanan', ['diterima', 'diproses', 'selesai'])
            ->sum('total_harga');

        $perStatus = Pesanan::whereBetween('tgl_pesanan', $rentang)
            ->select('status_pesanan', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status_pesanan')
            ->pluck('jumlah', 'status_pesanan');

        $layananTerpopuler = DetailPesanan::query()
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
            ->join('layanan', 'layanan.id_layanan', '=', 'detail_pesanan.id_layanan')
            ->whereBetween('pesanan.tgl_pesanan', $rentang)
            ->groupBy('layanan.id_layanan', 'layanan.nama_layanan')
            ->select(
                'layanan.nama_layanan',
                DB::raw('SUM(detail_pesanan.jumlah) as total_jumlah'),
                DB::raw('SUM(detail_pesanan.subtotal) as total_subtotal')
            )
            ->orderByDesc('total_jumlah')
            ->get();

        return view('admin.laporan.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            'transaksi' => $transaksi,
            'totalTransaksi' => $transaksi->count(),
            'totalPendapatan' => $totalPendapatan,
            'perStatus' => $perStatus,
            'layananTerpopuler' => $layananTerpopuler,
            'labelStatus' => Pesanan::STATUS_LABEL,
        ]);
    }
}
