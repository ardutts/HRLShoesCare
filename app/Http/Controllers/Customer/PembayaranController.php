<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\MidtransPaymentUpdater;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
    public function create(Pesanan $pesanan)
    {
        $this->pastikanPemilik($pesanan);
        $pembayaranMidtransAktif = $this->pembayaranMidtransAktif($pesanan);

        if (! $this->bisaDibayar($pesanan)
            && ! $this->dapatMencobaUlangPembayaran($pesanan)
            && ! $pembayaranMidtransAktif) {
            return redirect()
                ->route('customer.pesanan.show', $pesanan->id_pesanan)
                ->with('error', 'Pesanan ini sudah dibayar atau tidak dapat melanjutkan pembayaran.');
        }

        $pesanan->load(['detailPesanan.layanan']);

        return view('customer.pembayaran.create', [
            'pesanan' => $pesanan,
            'midtransClientKey' => config('services.midtrans.client_key'),
            'midtransSnapUrl' => 'https://app.sandbox.midtrans.com/snap/snap.js',
            'midtransTransactionUrl' => route('customer.pembayaran.midtrans', $pesanan->id_pesanan),
            'cashOnDeliveryUrl' => route('customer.pembayaran.cod', $pesanan->id_pesanan),
            'pesananUrl' => route('customer.pesanan.show', $pesanan->id_pesanan),
            'metodeMidtransAktif' => $pembayaranMidtransAktif?->metode_pembayaran,
        ]);
    }

    public function bayarDiTempat(Request $request, Pesanan $pesanan)
    {
        $this->pastikanPemilik($pesanan);

        $dibuat = DB::transaction(function () use ($pesanan) {
            $pesananTerkunci = Pesanan::whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->bisaDibayar($pesananTerkunci)
                && ! $this->dapatMencobaUlangPembayaran($pesananTerkunci)) {
                return false;
            }

            Pembayaran::create([
                'id_pesanan' => $pesananTerkunci->id_pesanan,
                'tanggal_pembayaran' => now(),
                'metode_pembayaran' => 'Bayar di Tempat',
                'jumlah_pembayaran' => $pesananTerkunci->total_harga,
                'status_pembayaran' => 'menunggu_pembayaran',
            ]);

            $pesananTerkunci->update(['status_pesanan' => 'diterima']);

            return true;
        });

        if (! $dibuat) {
            return redirect()
                ->route('customer.pesanan.show', $pesanan->id_pesanan)
                ->with('error', 'Pesanan ini tidak dapat menggunakan metode Bayar di Tempat.');
        }

        $message = 'Pesanan diterima. Pembayaran tunai dilakukan saat sepatu selesai dan dikembalikan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect_url' => route('customer.pesanan.show', $pesanan->id_pesanan),
            ]);
        }

        return redirect()
            ->route('customer.pesanan.show', $pesanan->id_pesanan)
            ->with('status', $message);
    }

    public function konfirmasiMidtrans(Request $request, Pesanan $pesanan, MidtransPaymentUpdater $paymentUpdater)
    {
        $this->pastikanPemilik($pesanan);

        $validated = $request->validate([
            'order_id' => ['required', 'string', 'max:50'],
        ]);
        $pembayaran = $pesanan->pembayaran()
            ->where('midtrans_order_id', $validated['order_id'])
            ->firstOrFail();
        $serverKey = config('services.midtrans.server_key');

        if (blank($serverKey)) {
            Log::error('Midtrans server key is not configured for status confirmation.');

            return response()->json(['message' => 'Konfirmasi pembayaran belum tersedia.'], 503);
        }

        $caCert = config('services.midtrans.ca_cert');

        if ($caCert && ! is_file($caCert)) {
            Log::error('Configured Midtrans CA certificate file was not found.', ['path' => $caCert]);

            return response()->json(['message' => 'Sertifikat koneksi pembayaran tidak ditemukan.'], 503);
        }

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->withOptions(['verify' => $caCert ?: true])
                ->timeout(15)
                ->get(rtrim(config('services.midtrans.api_url'), '/').'/'.rawurlencode($pembayaran->midtrans_order_id).'/status');
        } catch (ConnectionException $exception) {
            Log::error('Unable to verify Midtrans transaction status.', [
                'order_id' => $pembayaran->midtrans_order_id,
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Status pembayaran belum dapat dikonfirmasi.'], 503);
        }

        $notification = $response->json();

        if (! $response->successful()
            || ! is_array($notification)
            || ($notification['order_id'] ?? null) !== $pembayaran->midtrans_order_id
            || ! isset($notification['gross_amount'], $notification['transaction_status'])
            || abs((float) $pembayaran->jumlah_pembayaran - (float) $notification['gross_amount']) >= 0.01) {
            Log::warning('Midtrans status response is invalid or does not match the stored payment.', [
                'order_id' => $pembayaran->midtrans_order_id,
                'http_status' => $response->status(),
            ]);

            return response()->json(['message' => 'Respons status pembayaran tidak valid.'], 502);
        }

        $status = $paymentUpdater->apply(
            $pembayaran,
            strtolower((string) $notification['transaction_status']),
            isset($notification['transaction_id']) ? (string) $notification['transaction_id'] : null
        );

        return response()->json(['payment_status' => $status]);
    }

    public function createSnapTransaction(Request $request, Pesanan $pesanan)
    {
        $this->pastikanPemilik($pesanan);

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['bca_va', 'qris'])],
        ]);
        $serverKey = config('services.midtrans.server_key');

        if (blank($serverKey)) {
            Log::error('Midtrans server key is not configured.');

            return response()->json([
                'message' => 'Pembayaran online belum dikonfigurasi. Silakan hubungi administrator.',
            ], 503);
        }

        $caCert = config('services.midtrans.ca_cert');

        if ($caCert && ! is_file($caCert)) {
            Log::error('Configured Midtrans CA certificate file was not found.', [
                'path' => $caCert,
            ]);

            return response()->json([
                'message' => 'Sertifikat koneksi pembayaran tidak ditemukan. Silakan hubungi administrator.',
            ], 503);
        }

        $jumlah = (int) round((float) $pesanan->total_harga);

        if ($jumlah <= 0) {
            return response()->json(['message' => 'Nominal pesanan tidak valid.'], 422);
        }

        $kanalMidtrans = $this->kanalMidtrans($validated['payment_method']);

        $transaksi = DB::transaction(function () use ($pesanan, $validated, $jumlah, $kanalMidtrans) {
            $pesananTerkunci = Pesanan::whereKey($pesanan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $pembayaranAktif = $pesananTerkunci->pembayaran()
                ->where('status_pembayaran', 'menunggu_verifikasi')
                ->whereNotNull('midtrans_order_id')
                ->latest('id_pembayaran')
                ->first();

            if ($pembayaranAktif) {
                if ($pembayaranAktif->metode_pembayaran !== $this->labelMetodeMidtrans($validated['payment_method'])
                    || $pembayaranAktif->midtrans_payment_channel !== $kanalMidtrans) {
                    return [
                        'batalkan_pembayaran' => $pembayaranAktif,
                    ];
                }

                return [
                    'pembayaran' => $pembayaranAktif,
                    'snap_token' => $pembayaranAktif->midtrans_snap_token,
                    'baru' => false,
                ];
            }

            if (! $this->bisaDibayar($pesananTerkunci)
                && ! $this->dapatMencobaUlangPembayaran($pesananTerkunci)) {
                return null;
            }

            $orderId = 'HRL-'.$pesananTerkunci->id_pesanan.'-'.Str::upper(Str::random(12));
            $pembayaran = Pembayaran::create([
                'id_pesanan' => $pesananTerkunci->id_pesanan,
                'tanggal_pembayaran' => now(),
                'metode_pembayaran' => $validated['payment_method'] === 'bca_va' ? 'BCA Virtual Account' : 'QRIS',
                'jumlah_pembayaran' => $jumlah,
                'status_pembayaran' => 'menunggu_verifikasi',
                'midtrans_order_id' => $orderId,
                'midtrans_payment_channel' => $kanalMidtrans,
            ]);

            if ($pesananTerkunci->status_pesanan === 'dibatalkan') {
                $pesananTerkunci->update(['status_pesanan' => 'menunggu_pembayaran']);
            }

            return [
                'pembayaran' => $pembayaran,
                'snap_token' => null,
                'baru' => true,
            ];
        });

        if (! $transaksi) {
            return response()->json([
                'message' => 'Pesanan ini tidak dapat dibayar.',
            ], 409);
        }

        if (isset($transaksi['batalkan_pembayaran'])) {
            $pembayaranLama = $transaksi['batalkan_pembayaran'];

            try {
                $responsePembatalan = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->withOptions(['verify' => $caCert ?: true])
                    ->timeout(15)
                    ->post(rtrim(config('services.midtrans.api_url'), '/').'/'.$pembayaranLama->midtrans_order_id.'/cancel');
            } catch (ConnectionException $exception) {
                Log::error('Unable to cancel the previous Midtrans payment.', [
                    'order_id' => $pembayaranLama->midtrans_order_id,
                    'message' => $exception->getMessage(),
                ]);

                return response()->json([
                    'message' => 'Transaksi sebelumnya belum dapat dibatalkan. Silakan lanjutkan pembayaran dengan metode yang sudah dibuat.',
                ], 503);
            }

            if (! $responsePembatalan->successful()) {
                Log::warning('Midtrans did not cancel the previous payment.', [
                    'order_id' => $pembayaranLama->midtrans_order_id,
                    'http_status' => $responsePembatalan->status(),
                ]);

                return response()->json([
                    'message' => 'Transaksi sebelumnya tidak dapat dibatalkan. Selesaikan atau tunggu transaksi tersebut sebelum mengganti metode.',
                ], 409);
            }

            $dibatalkan = DB::transaction(function () use ($pembayaranLama, $pesanan) {
                $pesananTerkunci = Pesanan::whereKey($pesanan->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();
                $pembayaranTerkunci = Pembayaran::whereKey($pembayaranLama->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $pembayaranTerkunci
                    || $pembayaranTerkunci->status_pembayaran !== 'menunggu_verifikasi') {
                    return false;
                }

                $pembayaranTerkunci->update(['status_pembayaran' => 'ditolak']);

                if ($pesananTerkunci->status_pesanan === 'menunggu_verifikasi') {
                    $pesananTerkunci->update(['status_pesanan' => 'menunggu_pembayaran']);
                }

                return true;
            });

            if (! $dibatalkan) {
                return response()->json([
                    'message' => 'Status transaksi berubah saat metode pembayaran diganti. Muat ulang halaman pesanan untuk memeriksa status terbaru.',
                ], 409);
            }

            return $this->createSnapTransaction($request, $pesanan);
        }

        if ($transaksi['snap_token']) {
            return response()->json([
                'snap_token' => $transaksi['snap_token'],
                'order_id' => $transaksi['pembayaran']->midtrans_order_id,
            ]);
        }

        if (! $transaksi['baru']) {
            return response()->json([
                'message' => 'Transaksi sedang disiapkan. Silakan muat ulang halaman beberapa saat lagi.',
            ], 409);
        }

        $pesanan->loadMissing('pelanggan');
        $payload = [
            'transaction_details' => [
                'order_id' => $transaksi['pembayaran']->midtrans_order_id,
                'gross_amount' => $jumlah,
            ],
            'customer_details' => [
                'first_name' => Str::limit($pesanan->pelanggan->nama ?? 'Pelanggan', 50, ''),
                'email' => $pesanan->pelanggan->email ?? '',
            ],
            'enabled_payments' => [$kanalMidtrans],
        ];

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->withOptions(['verify' => $caCert ?: true])
                ->timeout(15)
                ->post(config('services.midtrans.snap_url'), $payload);
        } catch (ConnectionException $exception) {
            Log::error('Unable to connect to Midtrans Snap.', [
                'order_id' => $transaksi['pembayaran']->midtrans_order_id,
                'message' => $exception->getMessage(),
            ]);
            $this->gagalkanPembuatanTransaksi($transaksi['pembayaran']);

            return response()->json([
                'message' => 'Koneksi pembayaran sedang bermasalah. Silakan coba kembali.',
            ], 503);
        }

        if (! $response->successful()) {
            Log::error('Midtrans Snap rejected the transaction request.', [
                'order_id' => $transaksi['pembayaran']->midtrans_order_id,
                'http_status' => $response->status(),
            ]);

            $this->gagalkanPembuatanTransaksi($transaksi['pembayaran']);

            return response()->json([
                'message' => 'Midtrans tidak dapat membuat transaksi. Silakan coba kembali.',
            ], 502);
        }

        $snapToken = $response->json('token');

        if (! is_string($snapToken) || $snapToken === '') {
            Log::error('Midtrans Snap returned a response without a token.', [
                'order_id' => $transaksi['pembayaran']->midtrans_order_id,
            ]);
            $this->gagalkanPembuatanTransaksi($transaksi['pembayaran']);

            return response()->json([
                'message' => 'Token pembayaran tidak diterima dari Midtrans. Silakan coba kembali.',
            ], 502);
        }

        $transaksi['pembayaran']->update(['midtrans_snap_token' => $snapToken]);

        return response()->json([
            'snap_token' => $snapToken,
            'order_id' => $transaksi['pembayaran']->midtrans_order_id,
        ]);
    }

    private function labelMetodeMidtrans(string $metode): string
    {
        return $metode === 'bca_va' ? 'BCA Virtual Account' : 'QRIS';
    }

    private function kanalMidtrans(string $metode): string
    {
        return $metode === 'qris' ? 'gopay' : 'bca_va';
    }

    /**
     * Memastikan pesanan milik customer yang sedang login.
     */
    private function pastikanPemilik(Pesanan $pesanan): void
    {
        abort_unless($pesanan->id_pelanggan === auth()->user()->id_users, 403);
    }

    /**
     * Pesanan dapat dibayar hanya jika statusnya masih menunggu pembayaran
     * dan belum ada pembayaran yang menunggu verifikasi atau sudah terverifikasi.
     */
    private function bisaDibayar(Pesanan $pesanan): bool
    {
        if ($pesanan->status_pesanan !== 'menunggu_pembayaran') {
            return false;
        }

        return ! $pesanan->pembayaran()
            ->whereIn('status_pembayaran', ['menunggu_verifikasi', 'terverifikasi'])
            ->exists();
    }

    private function dapatMencobaUlangPembayaran(Pesanan $pesanan): bool
    {
        return $pesanan->status_pesanan === 'dibatalkan'
            && $pesanan->pembayaran()
                ->whereNotNull('midtrans_order_id')
                ->where('status_pembayaran', 'ditolak')
                ->exists();
    }

    private function pembayaranMidtransAktif(Pesanan $pesanan): ?Pembayaran
    {
        return $pesanan->pembayaran()
            ->where('status_pembayaran', 'menunggu_verifikasi')
            ->whereNotNull('midtrans_order_id')
            ->whereNotNull('midtrans_snap_token')
            ->latest('id_pembayaran')
            ->first();
    }

    private function gagalkanPembuatanTransaksi(Pembayaran $pembayaran): void
    {
        DB::transaction(function () use ($pembayaran) {
            $pesanan = Pesanan::whereKey($pembayaran->id_pesanan)
                ->lockForUpdate()
                ->first();

            $pembayaranTerkunci = Pembayaran::whereKey($pembayaran->getKey())
                ->lockForUpdate()
                ->first();

            if (! $pesanan || ! $pembayaranTerkunci
                || $pembayaranTerkunci->status_pembayaran !== 'menunggu_verifikasi') {
                return;
            }

            $pembayaranTerkunci->update(['status_pembayaran' => 'ditolak']);

            if ($pesanan->status_pesanan === 'menunggu_verifikasi') {
                $pesanan->update(['status_pesanan' => 'menunggu_pembayaran']);
            }
        });
    }
}
