<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Services\MidtransPaymentUpdater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransNotificationController extends Controller
{
    public function handle(Request $request)
    {
        $notification = $request->validate([
            'order_id' => ['required', 'string', 'max:50'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'string'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
        ]);
        $serverKey = config('services.midtrans.server_key');

        if (blank($serverKey)) {
            Log::error('Midtrans notification received without a configured server key.');

            return response()->json(['message' => 'Payment gateway is not configured.'], 503);
        }

        $signature = hash(
            'sha512',
            $notification['order_id'].
                $notification['status_code'].
                $notification['gross_amount'].
                $serverKey
        );

        if (! hash_equals($signature, strtolower($notification['signature_key']))) {
            Log::warning('Midtrans notification signature verification failed.', [
                'order_id' => $notification['order_id'],
            ]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $pembayaran = Pembayaran::where('midtrans_order_id', $notification['order_id'])->first();

        if (! $pembayaran) {
            Log::warning('Midtrans notification references an unknown order.', [
                'order_id' => $notification['order_id'],
            ]);

            return response()->json(['message' => 'Payment not found.'], 404);
        }

        if (abs((float) $pembayaran->jumlah_pembayaran - (float) $notification['gross_amount']) >= 0.01) {
            Log::warning('Midtrans notification amount does not match the stored payment.', [
                'order_id' => $notification['order_id'],
            ]);

            return response()->json(['message' => 'Payment amount mismatch.'], 422);
        }

        app(MidtransPaymentUpdater::class)->apply(
            $pembayaran,
            strtolower($notification['transaction_status']),
            $notification['transaction_id'] ?? null
        );

        return response()->json(['message' => 'Notification processed.']);
    }
}
