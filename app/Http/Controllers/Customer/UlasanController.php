<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUlasanRequest;
use App\Models\Pesanan;
use App\Models\Ulasan;
use Illuminate\Support\Str;

class UlasanController extends Controller
{
    public function create(Pesanan $pesanan)
    {
        $this->pastikanPemilik($pesanan);

        if (! $this->bisaDiulas($pesanan)) {
            return redirect()
                ->route('customer.pesanan.show', $pesanan->id_pesanan)
                ->with('error', 'Ulasan belum tersedia. Ulasan dapat diberikan setelah pesanan selesai.');
        }

        return view('customer.ulasan.create', compact('pesanan'));
    }
    public function store(StoreUlasanRequest $request, Pesanan $pesanan)
    {
        $this->pastikanPemilik($pesanan);

        if (! $this->bisaDiulas($pesanan)) {
            return redirect()
                ->route('customer.pesanan.show', $pesanan->id_pesanan)
                ->with('error', 'Ulasan belum tersedia.');
        }

        $foto = null;

        if ($request->hasFile('foto_ulasan')) {
            $file = $request->file('foto_ulasan');

            $tujuan = public_path('uploads/foto-ulasan');

            if (! is_dir($tujuan)) {
                mkdir($tujuan, 0755, true);
            }

            $ekstensi = strtolower($file->getClientOriginalExtension());
            $ekstensi = in_array($ekstensi, ['jpg', 'jpeg', 'png'], true) ? $ekstensi : 'jpg';
            $namaFile = Str::random(24) . '.' . $ekstensi;

            $file->move($tujuan, $namaFile);

            $foto = 'uploads/foto-ulasan/' . $namaFile;
        }

        Ulasan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_pelanggan' => $pesanan->id_pelanggan,
            'rating' => $request->input('rating'),
            'komentar' => $request->input('komentar'),
            'foto_ulasan' => $foto,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Terima kasih! Ulasan dan rating Anda berhasil dikirim.');
    }

    /**
     * Memastikan pesanan milik customer yang sedang login.
     */
    private function pastikanPemilik(Pesanan $pesanan): void
    {
        abort_unless($pesanan->id_pelanggan === auth()->user()->id_users, 403);
    }

    /**
     * Ulasan hanya bisa diberikan satu kali, setelah pesanan selesai.
     */
    private function bisaDiulas(Pesanan $pesanan): bool
    {
        return $pesanan->status_pesanan === 'selesai' && ! $pesanan->sudahDiulas();
    }
}
