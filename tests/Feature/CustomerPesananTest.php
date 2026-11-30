<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerPesananTest extends TestCase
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
            'no_hp' => '081234567890',
            'role' => 'customer',
        ]);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@hrlshoescare.test')->firstOrFail();
    }

    private function layananBerharga(): Layanan
    {
        return Layanan::where('harga', '>', 0)->firstOrFail();
    }

    /**
     * Layanan dengan harga belum ditentukan (0).
     *
     * Dibuat langsung di sini agar pengujian tidak bergantung pada isi
     * LayananSeeder (seeder dapat diubah tanpa mematahkan test ini).
     */
    private function layananTanpaHarga(): Layanan
    {
        return Layanan::create([
            'nama_layanan' => 'Layanan Tanpa Harga',
            'deskripsi' => 'Layanan uji yang harganya belum ditentukan.',
            'harga' => 0,
            'estimasi_pengerjaan' => 'Belum ditentukan',
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $layanan = $this->layananBerharga();

        $this->get('/pesanan')->assertRedirect('/login');
        $this->get('/layanan/' . $layanan->id_layanan . '/pesan')->assertRedirect('/login');
    }

    public function test_admin_tidak_boleh_mengakses_area_pemesanan(): void
    {
        $this->actingAs($this->admin())->get('/pesanan')->assertForbidden();
    }

    public function test_customer_dapat_membuka_formulir_pemesanan(): void
    {
        $layanan = $this->layananBerharga();
        $customer = $this->customer();

        // Add to cart via legacy route, then access create form
        $this->actingAs($customer)
            ->get('/layanan/' . $layanan->id_layanan . '/pesan');

        $this->actingAs($customer)
            ->get(route('customer.pesanan.create'))
            ->assertOk()
            ->assertSee('Formulir Pemesanan')
            ->assertDontSee('resume-prompt')
            ->assertDontSee('Lanjutkan pesanan Anda?');
    }

    public function test_tabel_detail_pesanan_hanya_memiliki_field_sesuai_spesifikasi(): void
    {
        $this->assertSame([
            'id_detail_pesanan',
            'id_pesanan',
            'id_layanan',
            'jumlah',
            'harga',
            'subtotal',
        ], Schema::getColumnListing('detail_pesanan'));
    }

    public function test_pesan_sekarang_hanya_memesan_satu_layanan_dan_tidak_mengubah_keranjang(): void
    {
        $customer = $this->customer();
        $layananKeranjang = $this->layananBerharga();
        $layananLangsung = Layanan::create([
            'nama_layanan' => 'Layanan Pesan Langsung',
            'deskripsi' => 'Layanan khusus untuk uji pesan langsung.',
            'harga' => 60000,
            'estimasi_pengerjaan' => '1 hari',
        ]);

        $this->actingAs($customer)->postJson('/keranjang', [
            'id_layanan' => $layananKeranjang->id_layanan,
            'jumlah' => 2,
        ])->assertOk();

        $this->get(route('customer.pesanan.create', ['layanan' => $layananLangsung->id_layanan]))
            ->assertOk()
            ->assertSee('PESANAN')
            ->assertSee('Informasi Pesanan')
            ->assertSee('Detail Pesanan')
            ->assertSee($layananLangsung->nama_layanan)
            ->assertSee('Konfirmasi Pesanan')
            ->assertSee('Batal');

        $this->post(route('customer.pesanan.store'), [
            'nama' => $customer->nama,
            'no_hp' => $customer->no_hp,
            'alamat' => 'Jl. Contoh No. 1',
            'metode_pengantaran' => 'antar_sendiri',
            'pesan_sekarang' => '1',
            'id_layanan' => $layananLangsung->id_layanan,
        ])->assertRedirect();

        $pesanan = Pesanan::latest('id_pesanan')->firstOrFail();
        $this->assertEqualsWithDelta((float) $layananLangsung->harga, (float) $pesanan->total_harga, 0.01);
        $this->assertDatabaseHas('detail_pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layananLangsung->id_layanan,
            'jumlah' => 1,
        ]);
        $this->assertDatabaseMissing('detail_pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layananKeranjang->id_layanan,
        ]);
        $this->assertEquals(2, session('cart')[$layananKeranjang->id_layanan]['jumlah']);
    }

    public function test_formulir_menolak_layanan_yang_harganya_belum_ditentukan(): void
    {
        $layanan = $this->layananTanpaHarga();

        $this->actingAs($this->customer())
            ->get('/layanan/' . $layanan->id_layanan . '/pesan')
            ->assertRedirect(route('layanan.show', $layanan->id_layanan))
            ->assertSessionHas('error');
    }

    public function test_detail_customer_tidak_menampilkan_status_layanan(): void
    {
        $layanan = $this->layananBerharga();

        $this->actingAs($this->customer())
            ->get(route('layanan.show', $layanan->id_layanan))
            ->assertOk()
            ->assertSee('Pesan Sekarang')
            ->assertDontSee('Tidak Aktif')
            ->assertDontSee('Status')
            ->assertDontSee('Layanan ini sedang tidak tersedia untuk dipesan.');
    }

    public function test_pemesanan_menyimpan_pesanan_dan_detail_dengan_total_dari_database(): void
    {
        $customer = $this->customer();
        $layanan = $this->layananBerharga();
        $jumlah = 2;
        $hargaDb = (float) $layanan->harga;

        // Cart quantity is selected before the order form, not posted by that form.
        $this->actingAs($customer)->postJson('/keranjang', [
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => $jumlah,
        ])->assertOk();

        $response = $this->actingAs($customer)->post('/pesanan', [
            'nama' => 'Nama Diperbarui',
            'no_hp' => '089900000000',
            'alamat' => 'Jl. Contoh No. 1',
            'metode_pengantaran' => 'dijemput',
            'jumlah' => [$layanan->id_layanan => 99],
            // Nilai ini harus DIABAIKAN; total dihitung dari harga di database.
            'total_harga' => 1,
            'harga' => 1,
        ]);

        $pesanan = Pesanan::latest('id_pesanan')->firstOrFail();

        $response->assertRedirect(route('customer.pesanan.show', $pesanan->id_pesanan));

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_pelanggan' => $customer->id_users,
            'status_pesanan' => 'menunggu_pembayaran',
            'metode_pengantaran' => 'dijemput',
            'alamat' => 'Jl. Contoh No. 1',
        ]);

        $this->assertEqualsWithDelta($hargaDb * $jumlah, (float) $pesanan->total_harga, 0.01);

        $this->assertDatabaseHas('detail_pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => $jumlah,
        ]);

        $detail = DetailPesanan::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();
        $this->assertEqualsWithDelta($hargaDb, (float) $detail->harga, 0.01);
        $this->assertEqualsWithDelta($hargaDb * $jumlah, (float) $detail->subtotal, 0.01);

        $this->assertDatabaseHas('users', [
            'id_users' => $customer->id_users,
            'nama' => 'Nama Diperbarui',
            'no_hp' => '089900000000',
        ]);
    }

    public function test_pemesanan_wajib_memilih_minimal_satu_layanan(): void
    {
        $layanan = $this->layananBerharga();

        $response = $this->withSession(['cart' => []])->actingAs($this->customer())
            ->from('/layanan/' . $layanan->id_layanan . '/pesan')
            ->post('/pesanan', [
                'nama' => 'Customer Uji',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Contoh',
                'metode_pengantaran' => 'antar_sendiri',
            ]);

        $response->assertSessionHasErrors('jumlah');
        $this->assertSame(0, Pesanan::count());
    }

    public function test_pemesanan_menolak_layanan_tanpa_harga(): void
    {
        $layanan = $this->layananTanpaHarga();

        $response = $this->withSession(['cart' => [
            $layanan->id_layanan => ['jumlah' => 1],
        ]])->actingAs($this->customer())
            ->from('/layanan/' . $layanan->id_layanan . '/pesan')
            ->post('/pesanan', [
                'nama' => 'Customer Uji',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Contoh',
                'metode_pengantaran' => 'dijemput',
                'jumlah' => [$layanan->id_layanan => 1],
            ]);

        $response->assertSessionHasErrors('jumlah');
        $this->assertSame(0, Pesanan::count());
    }

    public function test_validasi_mewajibkan_data_pelanggan(): void
    {
        $layanan = $this->layananBerharga();

        $response = $this->actingAs($this->customer())
            ->from('/layanan/' . $layanan->id_layanan . '/pesan')
            ->post('/pesanan', [
                'nama' => '',
                'no_hp' => '',
                'alamat' => '',
                'metode_pengantaran' => '',
                'jumlah' => [$layanan->id_layanan => 1],
            ]);

        $response->assertSessionHasErrors(['nama', 'no_hp', 'alamat', 'metode_pengantaran']);
        $this->assertSame(0, Pesanan::count());
    }

    public function test_customer_dapat_melihat_daftar_dan_detail_pesanan_sendiri(): void
    {
        $customer = $this->customer();
        $layanan = $this->layananBerharga();

        $this->actingAs($customer)->postJson('/keranjang', [
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 1,
        ])->assertOk();

        $this->actingAs($customer)->post('/pesanan', [
            'nama' => 'Customer Uji',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Contoh',
            'metode_pengantaran' => 'dijemput',
            'jumlah' => [$layanan->id_layanan => 1],
        ]);

        $pesanan = Pesanan::latest('id_pesanan')->firstOrFail();

        $this->actingAs($customer)->get('/pesanan')->assertOk()->assertSee('#' . $pesanan->id_pesanan);
        $this->actingAs($customer)
            ->get('/pesanan/' . $pesanan->id_pesanan)
            ->assertOk()
            ->assertSee($layanan->nama_layanan);
    }

    public function test_customer_tidak_boleh_melihat_pesanan_customer_lain(): void
    {
        $pemilik = $this->customer('pemilik@example.test');
        $lain = $this->customer('lain@example.test');
        $layanan = $this->layananBerharga();

        $this->actingAs($pemilik)->postJson('/keranjang', [
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 1,
        ])->assertOk();

        $this->actingAs($pemilik)->post('/pesanan', [
            'nama' => 'Pemilik',
            'no_hp' => '0812',
            'alamat' => 'Jl. Contoh',
            'metode_pengantaran' => 'dijemput',
            'jumlah' => [$layanan->id_layanan => 1],
        ]);

        $pesanan = Pesanan::latest('id_pesanan')->firstOrFail();

        $this->actingAs($lain)->get('/pesanan/' . $pesanan->id_pesanan)->assertForbidden();
    }

}
