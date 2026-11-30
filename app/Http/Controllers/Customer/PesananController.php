<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePesananRequest;
use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pesanan;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class PesananController extends Controller
{
    /**
     * Daftar pesanan milik customer yang sedang login.
     */
    public function index(Request $request)
    {
        $pesanans = $request->user()
            ->pesanan()
            ->orderByDesc('id_pesanan')
            ->get();

        return view('customer.pesanan.index', compact('pesanans'));
    }

    /**
     * Formulir pemesanan dari keranjang atau untuk satu layanan langsung.
     */
    public function create(Request $request)
    {
        $pesanSekarang = $request->filled('layanan');
        $layananLangsung = null;

        if ($pesanSekarang) {
            $request->validate([
                'layanan' => ['required', 'integer', 'exists:layanan,id_layanan'],
            ]);
            $layananLangsung = Layanan::findOrFail((int) $request->query('layanan'));

            if ((float) $layananLangsung->harga <= 0) {
                return redirect()
                    ->route('layanan.show', $layananLangsung->id_layanan)
                    ->with('error', 'Harga layanan ini belum ditentukan, sehingga belum dapat dipesan.');
            }

            $cart = [
                $layananLangsung->id_layanan => [
                    'jumlah' => 1,
                ],
            ];
        } else {
            $cart = Session::get('cart', []);
        }

        if (empty($cart)) {
            return redirect()
                ->route('layanan.index')
                ->with('error', 'Keranjang kosong. Silakan tambahkan layanan terlebih dahulu.');
        }

        $layananIds = array_keys($cart);
        $layanans = Layanan::whereIn('id_layanan', $layananIds)
            ->get()
            ->keyBy('id_layanan');

        $items = [];
        foreach ($cart as $key => $item) {
            $layanan = $layanans->get($key);
            if (! $layanan || (float) $layanan->harga <= 0) {
                continue;
            }
            $items[] = [
                'id_layanan' => $layanan->id_layanan,
                'nama_layanan' => $layanan->nama_layanan,
                'harga' => (float) $layanan->harga,
                'harga_rupiah' => 'Rp '.number_format((float) $layanan->harga, 0, ',', '.'),
                'jumlah' => $item['jumlah'],
                'subtotal' => (float) $layanan->harga * $item['jumlah'],
            ];
        }

        if (empty($items)) {
            return redirect()
                ->route('layanan.index')
                ->with('error', 'Tidak ada layanan valid di keranjang.');
        }

        return view('customer.pesanan.create', [
            'cartItems' => $items,
            'total' => array_sum(array_column($items, 'subtotal')),
            'vouchers' => Voucher::aktif()->orderBy('id_voucher')->get(),
            'pesanSekarang' => $pesanSekarang,
            'layananLangsung' => $layananLangsung,
        ]);
    }

    public function store(StorePesananRequest $request)
    {
        $user = $request->user();
        $pesanSekarang = $request->boolean('pesan_sekarang');
        $cart = $pesanSekarang
            ? [(int) $request->validated()['id_layanan'] => ['jumlah' => 1]]
            : Session::get('cart', []);
        if (empty($cart)) {
            return redirect()
                ->route('layanan.index')
                ->with('error', 'Keranjang kosong.');
        }

        $layananIds = array_keys($cart);
        $layanans = Layanan::whereIn('id_layanan', $layananIds)
            ->get()
            ->keyBy('id_layanan');

        $voucher = $request->filled('kode_promo')
            ? Voucher::where('kode_promo', $request->input('kode_promo'))->first()
            : null;

        $pesanan = DB::transaction(function () use ($request, $user, $cart, $layanans, $voucher, $pesanSekarang) {
            $user->update([
                'nama' => $request->input('nama'),
                'no_hp' => $request->input('no_hp'),
            ]);

            $total = 0;
            $baris = [];

            foreach ($cart as $key => $item) {
                $layanan = $layanans->get($key);
                if (! $layanan || (float) $layanan->harga <= 0) {
                    continue;
                }
                $harga = (float) $layanan->harga;
                $jumlah = $item['jumlah'];
                $subtotal = $harga * $jumlah;
                $total += $subtotal;

                $baris[] = [
                    'id_layanan' => $layanan->id_layanan,
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'subtotal' => $subtotal,
                ];
            }

            if (empty($baris)) {
                throw new \Exception('Tidak ada layanan valid di keranjang.');
            }

            $diskon = $voucher ? $voucher->hitungDiskon($total) : 0;
            $totalAkhir = max(0, $total - $diskon);

            $pesanan = Pesanan::create([
                'id_pelanggan' => $user->id_users,
                'id_voucher' => $voucher?->id_voucher,
                'tgl_pesanan' => now(),
                'total_harga' => $totalAkhir,
                'status_pesanan' => 'menunggu_pembayaran',
                'metode_pengantaran' => $request->input('metode_pengantaran'),
                'alamat' => $request->input('alamat'),
            ]);

            foreach ($baris as $row) {
                $row['id_pesanan'] = $pesanan->id_pesanan;
                DetailPesanan::create($row);
            }

            if (! $pesanSekarang) {
                Session::forget('cart');
            }

            return $pesanan;
        });

        return redirect()
            ->route('customer.pesanan.show', $pesanan->id_pesanan)
            ->with('status', 'Pesanan berhasil dibuat. Silakan lanjutkan ke pembayaran.');
    }

    /**
     * Detail pesanan milik customer.
     */
    public function show(Request $request, Pesanan $pesanan)
    {
        // Customer hanya boleh melihat pesanannya sendiri.
        abort_unless($pesanan->id_pelanggan === $request->user()->id_users, 403);

        $pesanan->load([
            'detailPesanan.layanan',
            'detailPesanan.statusPesanan' => fn ($q) => $q->orderByDesc('id_status_pencucian'),
            'ulasan',
            'voucher',
            'pembayaran' => fn ($q) => $q->orderByDesc('id_pembayaran'),
        ]);

        $canRetryMidtrans = $pesanan->status_pesanan === 'dibatalkan'
            && $pesanan->pembayaran()
                ->whereNotNull('midtrans_order_id')
                ->where('status_pembayaran', 'ditolak')
                ->exists();
        $canContinueMidtrans = $pesanan->pembayaran()
            ->where('status_pembayaran', 'menunggu_verifikasi')
            ->whereNotNull('midtrans_order_id')
            ->whereNotNull('midtrans_snap_token')
            ->exists();

        return view('customer.pesanan.show', compact('pesanan', 'canRetryMidtrans', 'canContinueMidtrans'));
    }

    /**
     * Nota pesanan (dapat dicetak / disimpan sebagai PDF melalui browser).
     */
    public function nota(Request $request, Pesanan $pesanan)
    {
        abort_unless($pesanan->id_pelanggan === $request->user()->id_users, 403);

        $pesanan->load(['pelanggan', 'detailPesanan.layanan', 'voucher']);

        return view('customer.pesanan.nota', compact('pesanan'));
    }
}
