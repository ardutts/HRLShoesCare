<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\StatusPesanan;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Uji alur end-to-end: setiap langkah diverifikasi langsung ke database
 * (data benar-benar tersimpan dan dapat dibaca kembali).
 */
class AlurEndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@hrlshoescare.test')->firstOrFail();
    }

    /**
     * Menyiapkan customer + pesanan berstatus "diproses" (pembayaran terverifikasi).
     *
     * @return array{0: User, 1: Pesanan, 2: DetailPesanan}
     */
    private function siapkanPesananTerverifikasi(): array
    {
        $customer = User::create([
            'nama' => 'Customer E2E',
            'email' => 'e2e@example.test',
            'password' => 'rahasia123',
            'no_hp' => '081234567890',
            'role' => 'customer',
        ]);

        $layanan = Layanan::where('harga', '>', 0)->orderBy('id_layanan')->firstOrFail();

        $pesanan = Pesanan::create([
            'id_pelanggan' => $customer->id_users,
            'tgl_pesanan' => now(),
            'total_harga' => $layanan->harga,
            'status_pesanan' => 'diproses',
            'metode_pengantaran' => 'dijemput',
            'alamat' => 'Jl. Merdeka No. 10',
        ]);

        $detail = DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 1,
            'harga' => $layanan->harga,
            'subtotal' => $layanan->harga,
        ]);

        return [$customer, $pesanan, $detail];
    }

    public function test_alur_pemesanan_sampai_pembayaran_midtrans_berhasil(): void
    {
        // 1) Tamu melihat katalog layanan (data dari database).
        $this->get('/layanan')->assertOk()->assertSee('Fast Clean');

        // 2) Registrasi customer.
        $this->post('/register', [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'no_hp' => '081200000000',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/login');

        $customer = User::where('email', 'budi@example.test')->firstOrFail();
        $this->assertSame('customer', $customer->role);

        // 3) Login.
        $this->post('/login', ['email' => 'budi@example.test', 'password' => 'rahasia123'])
            ->assertRedirect('/dashboard');

        // 4) Admin membuat voucher promo.
        $this->actingAs($this->admin())->post('/admin/voucher', [
            'kode_promo' => 'E2E10',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 10,
            'min_transaksi' => 0,
            'tgl_mulai' => now()->toDateString(),
            'tgl_berakhir' => now()->addDays(10)->toDateString(),
        ])->assertRedirect('/admin/voucher');

        $voucher = Voucher::where('kode_promo', 'E2E10')->firstOrFail();

        // 5) Customer membuka formulir pemesanan (voucher aktif tampil).
        $layanan = Layanan::where('nama_layanan', 'Fast Clean')->firstOrFail();
        $harga = (float) $layanan->harga;

        // Add to cart first (2 items)
        $this->actingAs($customer)
            ->get('/layanan/'.$layanan->id_layanan.'/pesan');
        // Add another one to make it 2
        $cart = session()->get('cart', []);
        $cart[$layanan->id_layanan]['jumlah'] = 2;
        session()->put('cart', $cart);

        $this->actingAs($customer)
            ->get('/pesanan/create')
            ->assertOk()
            ->assertSee('E2E10');

        // 6) Customer memesan 2 item + voucher.
        $this->actingAs($customer)->post('/pesanan', [
            'nama' => 'Budi Santoso',
            'no_hp' => '081200000000',
            'alamat' => 'Jl. Merdeka No. 10',
            'metode_pengantaran' => 'dijemput',
            'jumlah' => [$layanan->id_layanan => 2],
            'kode_promo' => 'E2E10',
        ])->assertRedirect();

        $pesanan = Pesanan::where('id_pelanggan', $customer->id_users)->firstOrFail();

        $this->assertSame('menunggu_pembayaran', $pesanan->status_pesanan);
        $this->assertSame($voucher->id_voucher, $pesanan->id_voucher);
        $this->assertEqualsWithDelta(2 * $harga * 0.9, (float) $pesanan->total_harga, 0.01);

        $this->assertDatabaseHas('detail_pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 2,
        ]);

        // 7) Customer memulai pembayaran Midtrans Sandbox.
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-e2e',
            ], 201),
        ]);
        $this->actingAs($customer)
            ->postJson(route('customer.pembayaran.midtrans', $pesanan->id_pesanan), [
                'payment_method' => 'qris',
            ])
            ->assertOk()
            ->assertJson(['snap_token' => 'snap-token-e2e']);

        $pembayaran = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();
        $this->assertSame('menunggu_verifikasi', $pembayaran->status_pembayaran);
        $this->assertSame('menunggu_pembayaran', $pesanan->fresh()->status_pesanan);

        // 8) Midtrans mengirim notifikasi sukses dan memperbarui status otomatis.
        $grossAmount = number_format((float) $pembayaran->jumlah_pembayaran, 2, '.', '');
        $notification = [
            'order_id' => $pembayaran->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-e2e-transaction',
        ];
        $notification['signature_key'] = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].'sandbox-server-key'
        );
        $this->postJson('/api/midtrans/notification', $notification)->assertOk();

        $this->assertSame('terverifikasi', $pembayaran->fresh()->status_pembayaran);
        $this->assertSame('diterima', $pesanan->fresh()->status_pesanan);
    }

    public function test_alur_pencucian_sampai_rating_dan_laporan(): void
    {
        [$customer, $pesanan, $detail] = $this->siapkanPesananTerverifikasi();
        $admin = $this->admin();

        // 9) Admin memperbarui status pencucian tahap demi tahap.
        foreach (['diterima', 'diproses', 'selesai'] as $proses) {
            $this->actingAs($admin)
                ->post('/admin/detail-pesanan/'.$detail->id_detail_pesanan.'/status', [
                    'status_proses' => $proses,
                    'catatan_kondisi' => 'uji '.$proses,
                ])->assertRedirect();
        }

        $this->assertSame(3, StatusPesanan::where('id_detail_pesanan', $detail->id_detail_pesanan)->count());
        $this->assertSame('selesai', $detail->fresh()->statusTerakhir->status_proses);

        // 10) Customer melihat pelacakan status.
        $this->actingAs($customer)
            ->get('/pesanan/'.$pesanan->id_pesanan)
            ->assertOk()
            ->assertSee('Status Pengerjaan')
            ->assertSee('Riwayat Status Pengerjaan')
            ->assertSee('Selesai');

        // 11) Admin menandai pesanan selesai -> tercatat di riwayat_pesanan.
        $this->actingAs($admin)
            ->post('/admin/pesanan/'.$pesanan->id_pesanan.'/selesai')
            ->assertRedirect();

        $this->assertSame('selesai', $pesanan->fresh()->status_pesanan);
        $this->assertDatabaseHas('riwayat_pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status_terakhir' => 'Selesai',
        ]);

        // 12) Customer memberi rating & ulasan.
        $this->actingAs($customer)
            ->post('/pesanan/'.$pesanan->id_pesanan.'/ulasan', [
                'rating' => 5,
                'komentar' => 'Hasilnya bagus sekali.',
            ])->assertRedirect();

        $this->assertDatabaseHas('ulasan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_pelanggan' => $customer->id_users,
            'rating' => 5,
            'komentar' => 'Hasilnya bagus sekali.',
        ]);

        $this->assertSame('★★★★★', Ulasan::firstOrFail()->rating_bintang);

        // 13) Customer membuka nota (dapat dicetak/disimpan PDF).
        $this->actingAs($customer)
            ->get('/pesanan/'.$pesanan->id_pesanan.'/nota')
            ->assertOk()
            ->assertSee('Nota Pesanan')
            ->assertSee($pesanan->total_rupiah);

        // 14) Admin melihat laporan; angka sesuai data database.
        $response = $this->actingAs($admin)->get('/admin/laporan');
        $response->assertOk();
        $this->assertSame(1, $response->viewData('totalTransaksi'));
        $this->assertEqualsWithDelta(
            (float) $pesanan->total_harga,
            (float) $response->viewData('totalPendapatan'),
            0.01
        );

        // 15) Alamat/route yang tidak terdaftar -> 404.
        $this->get('/halaman-tidak-ada')->assertNotFound();
        $this->actingAs($customer)->get('/pesanan/999999999')->assertNotFound();
    }
}
