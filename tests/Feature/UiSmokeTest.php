<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test: memastikan seluruh halaman utama dapat dibuka tanpa error
 * setelah perubahan tampilan (Tahap 11).
 */
class UiSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Layanan $layanan;

    private Voucher $voucher;

    private Pesanan $pesananBelumBayar;

    private Pesanan $pesananSelesai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->admin = User::where('email', 'admin@hrlshoescare.test')->firstOrFail();
        $this->layanan = Layanan::where('harga', '>', 0)->firstOrFail();

        $this->customer = User::create([
            'nama' => 'Customer Uji',
            'email' => 'customer@example.test',
            'password' => 'password123',
            'no_hp' => '081234567890',
            'role' => 'customer',
        ]);

        $this->voucher = Voucher::create([
            'kode_promo' => 'SMOKE10',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 10,
            'min_transaksi' => 0,
            'tgl_mulai' => now()->subDay()->toDateString(),
            'tgl_berakhir' => now()->addDays(30)->toDateString(),
        ]);

        $this->pesananBelumBayar = $this->buatPesanan('menunggu_pembayaran');
        $this->pesananSelesai = $this->buatPesanan('selesai');
    }

    private function buatPesanan(string $status, ?User $pelanggan = null): Pesanan
    {
        $pelanggan ??= $this->customer;
        $layanan = $this->layanan;

        $pesanan = Pesanan::create([
            'id_pelanggan' => $pelanggan->id_users,
            'tgl_pesanan' => now(),
            'total_harga' => $layanan->harga,
            'status_pesanan' => $status,
            'metode_pengantaran' => 'dijemput',
            'alamat' => 'Jl. Contoh No. 1',
        ]);

        DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 1,
            'harga' => $layanan->harga,
            'subtotal' => $layanan->harga,
        ]);

        return $pesanan;
    }

public function test_halaman_publik_dapat_dibuka(): void
    {
        $this->get('/')->assertOk();
        $this->get('/layanan')->assertOk();
        $this->get('/layanan/'.$this->layanan->id_layanan)->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_halaman_customer_dapat_dibuka(): void
    {
        $this->actingAs($this->customer)->get('/dashboard')->assertOk();
        $this->actingAs($this->customer)->get('/pesanan')->assertOk();

        $this->actingAs($this->customer)
            ->get('/layanan/'.$this->layanan->id_layanan.'/pesan')
            ->assertRedirect(); // redirects to /pesanan/create after adding to cart

        $this->actingAs($this->customer)
            ->get('/pesanan/'.$this->pesananBelumBayar->id_pesanan)
            ->assertOk();

        $this->actingAs($this->customer)
            ->get('/pesanan/'.$this->pesananBelumBayar->id_pesanan.'/bayar')
            ->assertOk();

        $this->actingAs($this->customer)
            ->get('/pesanan/'.$this->pesananBelumBayar->id_pesanan.'/nota')
            ->assertOk();

        $this->actingAs($this->customer)
            ->get('/pesanan/'.$this->pesananSelesai->id_pesanan.'/ulasan')
            ->assertOk();
    }

    public function test_halaman_admin_dapat_dibuka(): void
    {
        $admin = $this->admin;
        $layananId = $this->layanan->id_layanan;

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/laporan')->assertOk();

        // Layanan
        $this->actingAs($admin)->get('/admin/layanan')->assertOk();
        $this->actingAs($admin)->get('/admin/layanan/create')->assertOk();
        $this->actingAs($admin)->get('/admin/layanan/'.$layananId)->assertOk();
        $this->actingAs($admin)->get('/admin/layanan/'.$layananId.'/edit')->assertOk();

        // Voucher
        $voucherId = $this->voucher->id_voucher;
        $this->actingAs($admin)->get('/admin/voucher')->assertOk();
        $this->actingAs($admin)->get('/admin/voucher/create')->assertOk();
        $this->actingAs($admin)->get('/admin/voucher/'.$voucherId)->assertOk();
        $this->actingAs($admin)->get('/admin/voucher/'.$voucherId.'/edit')->assertOk();

        // Pesanan, pembayaran, ulasan
        $this->actingAs($admin)->get('/admin/pesanan')->assertOk();
        $this->actingAs($admin)
            ->get('/admin/pesanan/'.$this->pesananBelumBayar->id_pesanan)
            ->assertOk();
        $this->actingAs($admin)->get('/admin/pembayaran')->assertOk();
        $this->actingAs($admin)->get('/admin/ulasan')->assertOk();
    }

    public function test_berkas_css_tersedia(): void
    {
        $this->assertFileExists(public_path('css/hrls.css'));
    }

    public function test_gambar_layanan_dicari_dari_nama_layanan(): void
    {
        // Nama berkas gambar diturunkan dari nama layanan tanpa spasi,
        // mis. "Fast Clean" -> fastclean.jpg. Nama berkas yang tidak dapat
        // diturunkan otomatis dipetakan di Layanan::IMAGE_ALIAS.
        $contoh = [
            'Fast Clean' => 'fastclean.jpg',
            'Glue Minor Repair' => 'glue.jpg',
            'Hat Clean' => 'hatclean.jpg',
        ];

        foreach ($contoh as $namaLayanan => $berkas) {
            $this->assertFileExists(
                public_path('image/layanan/'.$berkas),
                "Berkas $berkas harus tersedia di public/image/layanan/."
            );

            $layanan = new Layanan(['nama_layanan' => $namaLayanan]);

            $this->assertStringContainsString(
                'image/layanan/'.$berkas,
                (string) $layanan->image_url
            );
        }
    }

    public function test_katalog_menampilkan_layanan_baru_dan_gambarnya(): void
    {
        $response = $this->get('/layanan');

        $response->assertOk();
        $response->assertDontSee('Hubungi Kami');
        $response->assertSee('Hat Clean');
        $response->assertSee('LAYANAN');
        $response->assertSee('Pesan Sekarang');
        $response->assertDontSee('data-add-to-cart', false);
        $response->assertDontSee('Pilih layanan perawatan sepatu dan tas yang sesuai kebutuhan kamu.');
        $response->assertDontSee('hero--foto', false);
        $response->assertSee('image/layanan/fastclean.jpg', false);
        $response->assertSee('image/layanan/hatclean.jpg', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('hero--foto', false)
            ->assertSee('image/layanan/bghrl.jpg', false)
            ->assertSee('Pilih layanan perawatan sepatu dan tas yang sesuai kebutuhan kamu.')
            ->assertSee('LAYANAN')
            ->assertDontSee('Hubungi Kami')
            ->assertSee('HRLSHOESCARE. SEMUA HAK DILINDUNGI.');
    }

    public function test_footer_menampilkan_informasi_kontak_di_halaman_customer(): void
    {
        $this->actingAs($this->customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Hubungi Kami')
            ->assertSee('@HRLSHOESCARE')
            ->assertSee('https://wa.me/6285814166355', false)
            ->assertSee('mailto:aryadutasatriaa@gmail.com', false)
            ->assertSee('HRL Tomang')
            ->assertSee('<iframe', false)
            ->assertSee('title="Peta lokasi HRL Tomang"', false)
            ->assertSee('https://maps.app.goo.gl/S5RPK82eLPJdBM4J7', false)
            ->assertSee('HRL SHOES CARE')
            ->assertSee('HRLSHOESCARE. SEMUA HAK DILINDUNGI.');
    }

    public function test_profile_hanya_menampilkan_informasi_akun_dan_tanpa_kontak(): void
    {
        $this->actingAs($this->customer)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Pesanan Aktif')
            ->assertSee('Total Pesanan')
            ->assertSee('Layanan Tersedia')
            ->assertSee('Menu Cepat')
            ->assertSee('Pesan Layanan')
            ->assertSee('profile-details')
            ->assertDontSee('<span class="badge badge--info">Customer</span>', false)
            ->assertDontSee('Promo Aktif')
            ->assertDontSee('Ulasan dan Rating')
            ->assertDontSee('Hubungi Kami');

        $this->actingAs($this->customer)
            ->get('/layanan')
            ->assertOk()
            ->assertDontSee('Hubungi Kami')
            ->assertDontSee('Promo Aktif')
            ->assertDontSee('Ulasan Saya');
    }

    public function test_dashboard_menampilkan_hero_layanan_promo_dan_ulasan(): void
    {
        $pelangganLain = User::create([
            'nama' => 'Pelanggan Lain',
            'email' => 'pelanggan.lain@example.test',
            'password' => 'password123',
            'no_hp' => '081234567891',
            'role' => 'customer',
        ]);

        $pesananPelangganLain = $this->buatPesanan('selesai', $pelangganLain);

        Ulasan::create([
            'id_pesanan' => $this->pesananSelesai->id_pesanan,
            'id_pelanggan' => $this->customer->id_users,
            'rating' => 5,
            'komentar' => 'Ulasan milik saya.',
        ]);
        Ulasan::create([
            'id_pesanan' => $pesananPelangganLain->id_pesanan,
            'id_pelanggan' => $pelangganLain->id_users,
            'rating' => 4,
            'komentar' => 'Ulasan pelanggan lain.',
        ]);

        $this->actingAs($this->customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Pesanan Aktif')
            ->assertDontSee('Menu Cepat')
            ->assertSee('hero--foto', false)
            ->assertSee('image/layanan/bghrl.jpg', false)
            ->assertSee('Pilih layanan perawatan sepatu dan tas yang sesuai kebutuhan kamu.')
            ->assertSee('LAYANAN')
            ->assertSee('+ Keranjang')
            ->assertSee('Pesan Sekarang')
            ->assertSee('Promo Aktif')
            ->assertSee('Ulasan dan Rating')
            ->assertSee('Ulasan milik saya.')
            ->assertSee('Ulasan pelanggan lain.')
            ->assertSee('★★★★★');

        $this->actingAs($this->customer)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Ulasan Saya')
            ->assertSee('Ulasan milik saya.')
            ->assertDontSee('Ulasan pelanggan lain.')
            ->assertSee('★★★★★')
            ->assertSee('ulasan yang Anda kirim.');
    }

    public function test_dialog_konfirmasi_logout_tampil_di_layout_customer_dan_admin(): void
    {
        $this->actingAs($this->customer)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-logout-form', false)
            ->assertSee('id="logout-confirmation"', false)
            ->assertSee('Apakah yakin ingin keluar?')
            ->assertSee('image/layanan/hrllogo.jpg', false)
            ->assertSee('data-logout-cancel', false);

        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('data-logout-form', false)
            ->assertSee('id="logout-confirmation"', false)
            ->assertSee('Apakah yakin ingin keluar?')
            ->assertSee('image/layanan/hrllogo.jpg', false)
            ->assertSee('data-logout-cancel', false);
    }
}
