<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function customer(string $email = 'customer@example.test'): User
    {
        return User::create([
            'nama' => 'Customer Uji',
            'email' => $email,
            'password' => 'password123',
            'role' => 'customer',
        ]);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@hrlshoescare.test')->firstOrFail();
    }

    private function buatPesanan(User $customer): Pesanan
    {
        $layanan = Layanan::where('harga', '>', 0)->firstOrFail();
        $subtotal = (float) $layanan->harga;

        $pesanan = Pesanan::create([
            'id_pelanggan' => $customer->id_users,
            'tgl_pesanan' => now(),
            'total_harga' => $subtotal,
            'status_pesanan' => 'menunggu_pembayaran',
            'metode_pengantaran' => 'dijemput',
            'alamat' => 'Jl. Contoh No. 1',
        ]);

        DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 1,
            'harga' => $layanan->harga,
            'subtotal' => $subtotal,
        ]);

        return $pesanan;
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $pesanan = $this->buatPesanan($this->customer());

        $this->get('/pesanan/'.$pesanan->id_pesanan.'/bayar')->assertRedirect('/login');
    }

    public function test_customer_lain_tidak_boleh_membayar_pesanan_orang_lain(): void
    {
        $pesanan = $this->buatPesanan($this->customer('pemilik@example.test'));

        $this->actingAs($this->customer('lain@example.test'))
            ->get('/pesanan/'.$pesanan->id_pesanan.'/bayar')
            ->assertForbidden();
    }

    public function test_admin_tidak_boleh_mengakses_halaman_pembayaran_customer(): void
    {
        $pesanan = $this->buatPesanan($this->customer());

        $this->actingAs($this->admin())
            ->get('/pesanan/'.$pesanan->id_pesanan.'/bayar')
            ->assertForbidden();
    }

    public function test_pemilik_dapat_membuka_halaman_pembayaran(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);

        $this->actingAs($customer)
            ->get('/pesanan/'.$pesanan->id_pesanan.'/bayar')
            ->assertOk()
            ->assertSee('FORM PEMBAYARAN')
            ->assertSee('Metode Pembayaran')
            ->assertSee('BCA Virtual Account')
            ->assertSee('QRIS')
            ->assertSee('Bayar di Tempat ')
            ->assertSee('Pembayaran tunai dilakukan saat sepatu selesai dan dikembalikan.')
            ->assertSee('id="midtrans-retry"', false)
            ->assertSee('style="display: none;" hidden', false)
            ->assertDontSee('Transfer Bank')
            ->assertDontSee('Bukti Pembayaran')
            ->assertDontSee('Simulasikan Pembayaran');

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('customer.pembayaran.store'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('customer.pembayaran.simulate'));
    }

    public function test_bayar_di_tempat_diterima_dengan_status_pembayaran_belum_lunas(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);

        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.cod', $pesanan->id_pesanan))
            ->assertOk()
            ->assertJson([
                'message' => 'Pesanan diterima. Pembayaran tunai dilakukan saat sepatu selesai dan dikembalikan.',
                'redirect_url' => route('customer.pesanan.show', $pesanan->id_pesanan),
            ]);

        $pembayaran = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();

        $this->assertSame('Bayar di Tempat', $pembayaran->metode_pembayaran);
        $this->assertSame('menunggu_pembayaran', $pembayaran->status_pembayaran);
        $this->assertSame('diterima', $pesanan->fresh()->status_pesanan);

        $this->actingAs($customer)
            ->get(route('customer.pesanan.show', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('Bayar di Tempat')
            ->assertSee('Menunggu Pembayaran Tunai');
    }

    public function test_admin_dapat_melihat_daftar_pembayaran(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);

        Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'BCA Virtual Account',
            'jumlah_pembayaran' => $pesanan->total_harga,
            'status_pembayaran' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($this->admin())
            ->get('/admin/pembayaran')
            ->assertOk()
            ->assertSee('Riwayat Pembayaran')
            ->assertSee('Status pembayaran online diperbarui oleh Midtrans.')
            ->assertDontSee('Konfirmasi');
    }

    public function test_midtrans_membuat_snap_token_dengan_metode_qris_dan_bca_va_saja(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-test',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/test',
            ], 201),
        ]);

        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);

        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.midtrans', $pesanan->id_pesanan), [
                'payment_method' => 'qris',
            ])
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-test']);

        $pembayaran = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();

        $this->assertSame('QRIS', $pembayaran->metode_pembayaran);
        $this->assertSame('snap-token-test', $pembayaran->midtrans_snap_token);
        $this->assertSame('menunggu_verifikasi', $pembayaran->status_pembayaran);
        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status_pesanan);

        Http::assertSent(function ($request) use ($pembayaran) {
            $data = $request->data();

            return $data['transaction_details']['order_id'] === $pembayaran->midtrans_order_id
                && $data['enabled_payments'] === ['gopay'];
        });
    }

    public function test_refresh_sebelum_bayar_mengizinkan_melanjutkan_transaksi_snap_yang_sama(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-resume',
            ], 201),
        ]);

        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);
        $paymentUrl = route('customer.pembayaran.midtrans', $pesanan->id_pesanan);

        $this->actingAs($customer)
            ->postJson($paymentUrl, ['payment_method' => 'qris'])
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-resume']);

        $pembayaran = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();

        $this->actingAs($customer)
            ->get(route('customer.pembayaran.create', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('Lanjutkan Pembayaran')
            ->assertSee('Transaksi belum dibayar. Klik Lanjutkan Pembayaran')
            ->assertSee('value="qris"', false)
            ->assertSee('checked>', false)
            ->assertDontSee('Pesanan ini sudah dibayar atau tidak dapat melanjutkan pembayaran.');

        $this->actingAs($customer)
            ->get(route('customer.pesanan.show', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('Lanjutkan Pembayaran');

        $this->actingAs($customer)
            ->postJson($paymentUrl, ['payment_method' => 'qris'])
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-resume']);

        $this->assertSame(1, Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->count());
        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status_pesanan);
        $this->assertSame('Menunggu Pembayaran Online', $pembayaran->fresh()->status_label);
        Http::assertSentCount(1);
    }

    public function test_memilih_qris_mengganti_transaksi_bca_va_yang_masih_pending(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::sequence()
                ->push(['token' => 'snap-token-bca'], 201)
                ->push(['token' => 'snap-token-qris'], 201),
            'https://api.sandbox.midtrans.com/v2/*/cancel' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, transaction is canceled',
            ]),
        ]);

        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);

        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.midtrans', $pesanan->id_pesanan), [
                'payment_method' => 'bca_va',
            ])
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-bca']);

        $pembayaranLama = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();

        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.midtrans', $pesanan->id_pesanan), [
                'payment_method' => 'qris',
            ])
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-qris']);

        $this->assertSame('ditolak', $pembayaranLama->fresh()->status_pembayaran);

        $pembayaranQris = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)
            ->where('metode_pembayaran', 'QRIS')
            ->firstOrFail();
        $this->assertSame('snap-token-qris', $pembayaranQris->midtrans_snap_token);

        Http::assertSent(function ($request) use ($pembayaranQris) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->data()['transaction_details']['order_id'] === $pembayaranQris->midtrans_order_id
                && $request->data()['enabled_payments'] === ['gopay'];
        });
    }

    public function test_token_qris_lama_diganti_dengan_kanal_gopay_qris(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/cancel' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, transaction is canceled',
            ]),
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-qris-updated',
            ], 201),
        ]);

        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);
        $pembayaranLama = Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'QRIS',
            'jumlah_pembayaran' => $pesanan->total_harga,
            'status_pembayaran' => 'menunggu_verifikasi',
            'midtrans_order_id' => 'HRL-'.$pesanan->id_pesanan.'-OLD-QRIS',
            'midtrans_snap_token' => 'old-token-created-with-qris-channel',
        ]);
        $pesanan->update(['status_pesanan' => 'menunggu_verifikasi']);

        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.midtrans', $pesanan->id_pesanan), [
                'payment_method' => 'qris',
            ])
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-qris-updated']);

        $this->assertSame('ditolak', $pembayaranLama->fresh()->status_pembayaran);

        $pembayaranBaru = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)
            ->where('midtrans_payment_channel', 'gopay')
            ->firstOrFail();
        $this->assertSame('QRIS', $pembayaranBaru->metode_pembayaran);

        Http::assertSent(function ($request) use ($pembayaranBaru) {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->data()['enabled_payments'] === ['gopay']
                && $request->data()['transaction_details']['order_id'] === $pembayaranBaru->midtrans_order_id;
        });
    }

    public function test_notifikasi_midtrans_settlement_memverifikasi_pembayaran(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);
        $pembayaran = Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'QRIS',
            'jumlah_pembayaran' => $pesanan->total_harga,
            'status_pembayaran' => 'menunggu_verifikasi',
            'midtrans_order_id' => 'HRL-'.$pesanan->id_pesanan.'-SETTLED',
        ]);
        $grossAmount = number_format((float) $pembayaran->jumlah_pembayaran, 2, '.', '');
        $payload = [
            'order_id' => $pembayaran->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-transaction-123',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'sandbox-server-key'
        );

        $this->postJson('/api/midtrans/notification', $payload)
            ->assertOk()
            ->assertJson(['message' => 'Notification processed.']);

        $this->assertSame('terverifikasi', $pembayaran->fresh()->status_pembayaran);
        $this->assertSame('midtrans-transaction-123', $pembayaran->fresh()->midtrans_transaction_id);
        $this->assertSame('diterima', $pesanan->fresh()->status_pesanan);
    }

    public function test_callback_sukses_memeriksa_status_midtrans_dan_memverifikasi_pembayaran(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);
        $pembayaran = Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'QRIS',
            'jumlah_pembayaran' => $pesanan->total_harga,
            'status_pembayaran' => 'menunggu_verifikasi',
            'midtrans_order_id' => 'HRL-TEST-SETTLED',
        ]);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'order_id' => $pembayaran->midtrans_order_id,
                'status_code' => '200',
                'gross_amount' => number_format((float) $pembayaran->jumlah_pembayaran, 2, '.', ''),
                'transaction_status' => 'settlement',
                'transaction_id' => 'midtrans-confirm-123',
            ]),
        ]);

        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.midtrans.confirm', $pesanan->id_pesanan), [
                'order_id' => $pembayaran->midtrans_order_id,
            ])
            ->assertOk()
            ->assertJson(['payment_status' => 'terverifikasi']);

        $this->assertSame('terverifikasi', $pembayaran->fresh()->status_pembayaran);
        $this->assertSame('midtrans-confirm-123', $pembayaran->fresh()->midtrans_transaction_id);
        $this->assertSame('diterima', $pesanan->fresh()->status_pesanan);
    }

    public function test_callback_sukses_tidak_menganggap_transaksi_pending_sudah_lunas(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);
        $pembayaran = Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'QRIS',
            'jumlah_pembayaran' => $pesanan->total_harga,
            'status_pembayaran' => 'menunggu_verifikasi',
            'midtrans_order_id' => 'HRL-TEST-PENDING',
        ]);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'order_id' => $pembayaran->midtrans_order_id,
                'gross_amount' => number_format((float) $pembayaran->jumlah_pembayaran, 2, '.', ''),
                'transaction_status' => 'pending',
            ]),
        ]);

        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.midtrans.confirm', $pesanan->id_pesanan), [
                'order_id' => $pembayaran->midtrans_order_id,
            ])
            ->assertOk()
            ->assertJson(['payment_status' => 'menunggu_verifikasi']);

        $this->assertSame('menunggu_verifikasi', $pembayaran->fresh()->status_pembayaran);
        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status_pesanan);
    }

    public function test_notifikasi_midtrans_expire_membatalkan_pesanan(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);
        $pembayaran = Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'BCA Virtual Account',
            'jumlah_pembayaran' => $pesanan->total_harga,
            'status_pembayaran' => 'menunggu_verifikasi',
            'midtrans_order_id' => 'HRL-'.$pesanan->id_pesanan.'-EXPIRED',
        ]);
        $grossAmount = number_format((float) $pembayaran->jumlah_pembayaran, 2, '.', '');
        $payload = [
            'order_id' => $pembayaran->midtrans_order_id,
            'status_code' => '407',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'expire',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'sandbox-server-key'
        );

        $this->postJson('/api/midtrans/notification', $payload)->assertOk();

        $this->assertSame('ditolak', $pembayaran->fresh()->status_pembayaran);
        $this->assertSame('dibatalkan', $pesanan->fresh()->status_pesanan);

        $this->actingAs($customer)
            ->get(route('customer.pesanan.show', $pesanan->id_pesanan))
            ->assertOk()
            ->assertSee('Coba Bayar Lagi');

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-retry',
            ], 201),
        ]);

        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.midtrans', $pesanan->id_pesanan), [
                'payment_method' => 'bca_va',
            ])
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-retry']);

        $this->assertSame(2, Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->count());
        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status_pesanan);
    }

    public function test_notifikasi_midtrans_dengan_signature_tidak_valid_ditolak(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);
        $pembayaran = Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'QRIS',
            'jumlah_pembayaran' => $pesanan->total_harga,
            'status_pembayaran' => 'menunggu_verifikasi',
            'midtrans_order_id' => 'HRL-'.$pesanan->id_pesanan.'-INVALID',
        ]);

        $this->postJson('/api/midtrans/notification', [
            'order_id' => $pembayaran->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => number_format((float) $pembayaran->jumlah_pembayaran, 2, '.', ''),
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid',
        ])->assertUnauthorized();

        $this->assertSame('menunggu_verifikasi', $pembayaran->fresh()->status_pembayaran);
        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status_pesanan);
    }
}
