<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Ulasan;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    
    public function index(Request $request)
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('customer.dashboard', [
            'layanans' => Layanan::aktif()->orderBy('id_layanan')->get(),
            'vouchers' => Voucher::aktif()->orderBy('id_voucher')->get(),
            'ulasans' => Ulasan::with(['pelanggan', 'pesanan.detailPesanan.layanan'])
                ->orderByDesc('id_ulasan')
                ->limit(6)
                ->get(),
        ]);
    }

    public function profile(Request $request)
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('customer.profile', [
            'user' => $request->user(),
            'totalPesanan' => $request->user()->pesanan()->count(),
            'pesananAktif' => $request->user()->pesanan()
                ->whereIn('status_pesanan', ['menunggu_pembayaran', 'menunggu_verifikasi', 'diterima', 'diproses'])
                ->count(),
            'totalLayanan' => Layanan::aktif()->count(),
            'ulasanSaya' => Ulasan::where('id_pelanggan', $request->user()->id_users)
                ->with('pesanan.detailPesanan.layanan')
                ->orderByDesc('id_ulasan')
                ->get(),
        ]);
    }

    public function admin()
    {
        $statusTerverifikasi = ['diterima', 'diproses', 'selesai'];

        return view('admin.dashboard', [
            'totalLayanan' => Layanan::count(),
            'totalTransaksi' => Pesanan::count(),
            'totalCustomer' => User::where('role', 'customer')->count(),
            'pendapatanBulanIni' => (float) Pesanan::whereIn('status_pesanan', $statusTerverifikasi)
                ->whereBetween('tgl_pesanan', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total_harga'),
            'antreanVerifikasi' => Pembayaran::where('status_pembayaran', 'menunggu_verifikasi')->count(),
            'transaksiTerbaru' => Pesanan::with('pelanggan')
                ->orderByDesc('id_pesanan')
                ->limit(5)
                ->get(),
        ]);
    }
}
