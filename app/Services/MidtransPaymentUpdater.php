<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;

class MidtransPaymentUpdater
{
    public function apply(Pembayaran $pembayaran, string $status, ?string $transactionId = null): string
    {
        return DB::transaction(function () use ($pembayaran, $status, $transactionId) {
            $pesanan = Pesanan::whereKey($pembayaran->id_pesanan)
                ->lockForUpdate()
                ->first();
            $pembayaranTerkunci = Pembayaran::whereKey($pembayaran->getKey())
                ->lockForUpdate()
                ->first();

            if (! $pesanan || ! $pembayaranTerkunci) {
                return 'not_found';
            }

            if ($pembayaranTerkunci->status_pembayaran === 'terverifikasi') {
                return 'terverifikasi';
            }

            if ($pembayaranTerkunci->status_pembayaran === 'ditolak'
                && ! in_array($status, ['capture', 'settlement'], true)) {
                return 'ditolak';
            }

            $updates = [];

            if ($transactionId) {
                $updates['midtrans_transaction_id'] = $transactionId;
            }

            if (in_array($status, ['capture', 'settlement'], true)) {
                $updates['status_pembayaran'] = 'terverifikasi';
                $pesanan->update(['status_pesanan' => 'diterima']);
            } elseif (in_array($status, ['cancel', 'deny', 'expire'], true)) {
                $updates['status_pembayaran'] = 'ditolak';
                $pesanan->update(['status_pesanan' => 'dibatalkan']);
            } elseif ($status === 'pending') {
                $updates['status_pembayaran'] = 'menunggu_verifikasi';
            } else {
                return $pembayaranTerkunci->status_pembayaran;
            }

            $pembayaranTerkunci->update($updates);

            return $pembayaranTerkunci->fresh()->status_pembayaran;
        });
    }
}
