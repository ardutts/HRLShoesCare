<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherTest extends TestCase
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

    private function layanan(): Layanan
    {
        return Layanan::where('harga', '>', 0)->orderBy('id_layanan')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function buatVoucher(array $override = []): Voucher
    {
        return Voucher::create(array_merge([
            'kode_promo' => 'PROMO10',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 10,
            'min_transaksi' => 0,
            'tgl_mulai' => now()->subDay()->toDateString(),
            'tgl_berakhir' => now()->addDays(30)->toDateString(),
        ], $override));
    }

    private function addToCart(Layanan $layanan, int $jumlah = 1): void
    {
        $cart = session()->get('cart', []);
        $cart[$layanan->id_layanan] = [
            'id_layanan' => $layanan->id_layanan,
            'nama_layanan' => $layanan->nama_layanan,
            'harga' => (float) $layanan->harga,
            'jumlah' => $jumlah,
        ];
        session()->put('cart', $cart);
    }

    private function payloadPesanan(Layanan $layanan, int $jumlah = 1, array $override = []): array
    {
        return array_merge([
            'nama' => 'Customer Uji',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Contoh',
            'metode_pengantaran' => 'dijemput',
            'jumlah' => [$layanan->id_layanan => $jumlah],
        ], $override);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/voucher')->assertRedirect('/login');
    }

    public function test_customer_tidak_boleh_mengakses_kelola_voucher(): void
    {
        $this->actingAs($this->customer())->get('/admin/voucher')->assertForbidden();
    }

    public function test_admin_dapat_melihat_daftar_voucher(): void
    {
        $this->buatVoucher();

        $this->actingAs($this->admin())
            ->get('/admin/voucher')
            ->assertOk()
            ->assertSee('PROMO10');
    }

    public function test_admin_dapat_membuka_form_tambah_voucher(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/voucher/create')
            ->assertOk()
            ->assertSee('Tambah Voucher');
    }

    public function test_admin_dapat_menambah_voucher(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/voucher', [
                'kode_promo' => 'DISKON50',
                'tipe_diskon' => 'nominal',
                'nilai_diskon' => 5000,
                'min_transaksi' => 30000,
                'tgl_mulai' => now()->toDateString(),
                'tgl_berakhir' => now()->addDays(10)->toDateString(),
            ])
            ->assertRedirect('/admin/voucher');

        $this->assertDatabaseHas('voucher', [
            'kode_promo' => 'DISKON50',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'min_transaksi' => 30000,
        ]);
    }

    public function test_validasi_tambah_voucher(): void
    {
        $this->buatVoucher(['kode_promo' => 'ADA']);

        $admin = $this->admin();

        // Kode promo ganda.
        $this->actingAs($admin)->from('/admin/voucher/create')
            ->post('/admin/voucher', [
                'kode_promo' => 'ADA',
                'tipe_diskon' => 'persen',
                'nilai_diskon' => 10,
                'tgl_mulai' => now()->toDateString(),
                'tgl_berakhir' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('kode_promo');

        // Tipe diskon tidak valid.
        $this->actingAs($admin)->from('/admin/voucher/create')
            ->post('/admin/voucher', [
                'kode_promo' => 'BARU1',
                'tipe_diskon' => 'gratis',
                'nilai_diskon' => 10,
                'tgl_mulai' => now()->toDateString(),
                'tgl_berakhir' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('tipe_diskon');

        // Tanggal berakhir sebelum tanggal mulai.
        $this->actingAs($admin)->from('/admin/voucher/create')
            ->post('/admin/voucher', [
                'kode_promo' => 'BARU2',
                'tipe_diskon' => 'persen',
                'nilai_diskon' => 10,
                'tgl_mulai' => now()->addDays(5)->toDateString(),
                'tgl_berakhir' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('tgl_berakhir');

        // Diskon persen melebihi 100%.
        $this->actingAs($admin)->from('/admin/voucher/create')
            ->post('/admin/voucher', [
                'kode_promo' => 'BARU3',
                'tipe_diskon' => 'persen',
                'nilai_diskon' => 150,
                'tgl_mulai' => now()->toDateString(),
                'tgl_berakhir' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('nilai_diskon');

        $this->assertSame(1, Voucher::count());
    }

    public function test_admin_dapat_mengubah_voucher(): void
    {
        $voucher = $this->buatVoucher();

        $this->actingAs($this->admin())
            ->put('/admin/voucher/' . $voucher->id_voucher, [
                'kode_promo' => 'PROMO10',
                'tipe_diskon' => 'persen',
                'nilai_diskon' => 25,
                'min_transaksi' => 20000,
                'tgl_mulai' => now()->toDateString(),
                'tgl_berakhir' => now()->addDays(5)->toDateString(),
            ])
            ->assertRedirect('/admin/voucher');

        $this->assertDatabaseHas('voucher', [
            'id_voucher' => $voucher->id_voucher,
            'nilai_diskon' => 25,
            'min_transaksi' => 20000,
        ]);
    }

    public function test_admin_dapat_menghapus_voucher(): void
    {
        $voucher = $this->buatVoucher();

        $this->actingAs($this->admin())
            ->delete('/admin/voucher/' . $voucher->id_voucher)
            ->assertRedirect('/admin/voucher');

        $this->assertDatabaseMissing('voucher', ['id_voucher' => $voucher->id_voucher]);
    }

    public function test_voucher_yang_dipakai_pesanan_tidak_boleh_dihapus(): void
    {
        $voucher = $this->buatVoucher();

        Pesanan::create([
            'id_pelanggan' => $this->customer()->id_users,
            'id_voucher' => $voucher->id_voucher,
            'tgl_pesanan' => now(),
            'total_harga' => 10000,
            'status_pesanan' => 'menunggu_pembayaran',
        ]);

        $this->actingAs($this->admin())
            ->from('/admin/voucher')
            ->delete('/admin/voucher/' . $voucher->id_voucher)
            ->assertSessionHas('error');

        $this->assertDatabaseHas('voucher', ['id_voucher' => $voucher->id_voucher]);
    }

    public function test_voucher_persen_mengurangi_total_pesanan(): void
    {
        $layanan = $this->layanan();
        $customer = $this->customer();
        $voucher = $this->buatVoucher(['tipe_diskon' => 'persen', 'nilai_diskon' => 10, 'min_transaksi' => 0]);

        $harga = (float) $layanan->harga;

        $this->addToCart($layanan, 1);

        $this->actingAs($customer)->post('/pesanan', $this->payloadPesanan($layanan, 1, [
            'kode_promo' => $voucher->kode_promo,
        ]))->assertRedirect();

        $pesanan = Pesanan::latest('id_pesanan')->firstOrFail();

        $this->assertSame($voucher->id_voucher, $pesanan->id_voucher);
        $this->assertEqualsWithDelta($harga * 0.9, (float) $pesanan->total_harga, 0.01);
        $this->assertEqualsWithDelta($harga * 0.1, $pesanan->diskon_nominal, 0.01);
    }

    public function test_voucher_nominal_mengurangi_total_pesanan(): void
    {
        $layanan = $this->layanan();
        $customer = $this->customer();
        $voucher = $this->buatVoucher(['tipe_diskon' => 'nominal', 'nilai_diskon' => 5000]);

        $harga = (float) $layanan->harga;

        $this->addToCart($layanan, 2);

        $this->actingAs($customer)->post('/pesanan', $this->payloadPesanan($layanan, 2, [
            'kode_promo' => $voucher->kode_promo,
        ]))->assertRedirect();

        $pesanan = Pesanan::latest('id_pesanan')->firstOrFail();

        $this->assertEqualsWithDelta(($harga * 2) - 5000, (float) $pesanan->total_harga, 0.01);
    }


    public function test_voucher_tidak_ditemukan_ditolak(): void
    {
        $layanan = $this->layanan();

        $this->addToCart($layanan);

        $this->actingAs($this->customer())->from('/layanan/' . $layanan->id_layanan . '/pesan')
            ->post('/pesanan', $this->payloadPesanan($layanan, 1, ['kode_promo' => 'TIDAKADA']))
            ->assertSessionHasErrors('kode_promo');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_voucher_kedaluwarsa_ditolak(): void
    {
        $layanan = $this->layanan();
        $voucher = $this->buatVoucher([
            'tgl_mulai' => now()->subDays(30)->toDateString(),
            'tgl_berakhir' => now()->subDay()->toDateString(),
        ]);

        $this->addToCart($layanan);

        $this->actingAs($this->customer())->from('/layanan/' . $layanan->id_layanan . '/pesan')
            ->post('/pesanan', $this->payloadPesanan($layanan, 1, ['kode_promo' => $voucher->kode_promo]))
            ->assertSessionHasErrors('kode_promo');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_voucher_belum_berlaku_ditolak(): void
    {
        $layanan = $this->layanan();
        $voucher = $this->buatVoucher([
            'tgl_mulai' => now()->addDays(5)->toDateString(),
            'tgl_berakhir' => now()->addDays(30)->toDateString(),
        ]);

        $this->addToCart($layanan);

        $this->actingAs($this->customer())->from('/layanan/' . $layanan->id_layanan . '/pesan')
            ->post('/pesanan', $this->payloadPesanan($layanan, 1, ['kode_promo' => $voucher->kode_promo]))
            ->assertSessionHasErrors('kode_promo');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_voucher_menolak_bila_minimal_transaksi_tidak_terpenuhi(): void
    {
        $layanan = $this->layanan();
        $voucher = $this->buatVoucher(['min_transaksi' => (int) $layanan->harga * 10]);

        $this->addToCart($layanan);

        $this->actingAs($this->customer())->from('/layanan/' . $layanan->id_layanan . '/pesan')
            ->post('/pesanan', $this->payloadPesanan($layanan, 1, ['kode_promo' => $voucher->kode_promo]))
            ->assertSessionHasErrors('kode_promo');

        $this->assertSame(0, Pesanan::count());
    }

}
