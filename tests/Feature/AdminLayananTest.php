<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminLayananTest extends TestCase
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

    private function customer(): User
    {
        return User::create([
            'nama' => 'Customer Uji',
            'email' => 'customer@example.test',
            'password' => 'password123',
            'role' => 'customer',
        ]);
    }

    private function fakeImage(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/nRkAAAAASUVORK5CYII=')
        );
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/admin/layanan')->assertRedirect('/login');
    }

    public function test_customer_tidak_boleh_mengakses_kelola_layanan(): void
    {
        $this->actingAs($this->customer())->get('/admin/layanan')->assertForbidden();
    }

    public function test_admin_melihat_daftar_layanan_dari_database(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/layanan');

        $response->assertOk();
        $response->assertSee('Fast Clean');
        $response->assertSee('Bag Clean');
        $response->assertSee('Hat Clean');
        $response->assertDontSee('Status');
        $this->assertSame(10, Layanan::count());
    }

    public function test_admin_dapat_membuka_form_tambah_layanan(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/layanan/create')
            ->assertOk()
            ->assertSee('Tambah Layanan')
            ->assertSee('name="gambar"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertDontSee('name="is_aktif"', false);
    }

    public function test_admin_dapat_menambah_layanan(): void
    {
        $response = $this->actingAs($this->admin())->post('/admin/layanan', [
            'nama_layanan' => 'Sneaker Premium Wash',
            'deskripsi' => 'Perawatan khusus sneaker premium.',
            'harga' => 75000,
            'estimasi_pengerjaan' => 'Belum ditentukan',
        ]);

        $response->assertRedirect('/admin/layanan');
        $this->assertDatabaseHas('layanan', [
            'nama_layanan' => 'Sneaker Premium Wash',
            'harga' => 75000.00,
        ]);
    }

    public function test_foto_layanan_yang_diunggah_tampil_di_katalog_customer(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post('/admin/layanan', [
            'nama_layanan' => 'Sneaker Premium Wash',
            'deskripsi' => 'Perawatan khusus sneaker premium.',
            'harga' => 75000,
            'estimasi_pengerjaan' => '1 hari',
            'gambar' => $this->fakeImage('sneaker.png'),
        ])->assertRedirect('/admin/layanan');

        $layanan = Layanan::where('nama_layanan', 'Sneaker Premium Wash')->firstOrFail();
        $this->assertNotNull($layanan->gambar);
        Storage::disk('public')->assertExists($layanan->gambar);

        $this->get('http://127.0.0.1:8000/layanan')
            ->assertOk()
            ->assertSee('http://127.0.0.1:8000/storage/' . $layanan->gambar, false);
    }

    public function test_admin_dapat_mengganti_foto_layanan(): void
    {
        Storage::fake('public');
        $layanan = Layanan::where('nama_layanan', 'Fast Clean')->firstOrFail();
        $gambarLama = $this->fakeImage('lama.png')->store('layanan', 'public');
        $layanan->update(['gambar' => $gambarLama]);

        $this->actingAs($this->admin())->put('/admin/layanan/' . $layanan->id_layanan, [
            'nama_layanan' => $layanan->nama_layanan,
            'deskripsi' => 'Deskripsi diperbarui.',
            'harga' => 40000,
            'estimasi_pengerjaan' => '1 hari',
            'gambar' => $this->fakeImage('baru.png'),
        ])->assertRedirect('/admin/layanan');

        $layanan->refresh();
        $this->assertNotSame($gambarLama, $layanan->gambar);
        Storage::disk('public')->assertExists($layanan->gambar);
        Storage::disk('public')->assertMissing($gambarLama);
    }

    public function test_validasi_gagal_saat_data_tidak_lengkap(): void
    {
        $response = $this->actingAs($this->admin())
            ->from('/admin/layanan/create')
            ->post('/admin/layanan', [
                'nama_layanan' => '',
                'deskripsi' => '',
                'harga' => '',
                'estimasi_pengerjaan' => '',
            ]);

        $response->assertSessionHasErrors(['nama_layanan', 'deskripsi', 'harga', 'estimasi_pengerjaan']);
        $this->assertSame(10, Layanan::count());
    }

    public function test_tidak_boleh_menambah_nama_layanan_ganda(): void
    {
        $response = $this->actingAs($this->admin())
            ->from('/admin/layanan/create')
            ->post('/admin/layanan', [
                'nama_layanan' => 'Fast Clean',
                'deskripsi' => 'Data duplikat.',
                'harga' => 10000,
                'estimasi_pengerjaan' => 'Belum ditentukan',
            ]);

        $response->assertSessionHasErrors('nama_layanan');
        $this->assertSame(10, Layanan::count());
    }

    public function test_admin_dapat_mengubah_layanan(): void
    {
        $layanan = Layanan::where('nama_layanan', 'Fast Clean')->firstOrFail();

        $response = $this->actingAs($this->admin())->put('/admin/layanan/' . $layanan->id_layanan, [
            'nama_layanan' => 'Fast Clean',
            'deskripsi' => 'Deskripsi diperbarui.',
            'harga' => 40000,
            'estimasi_pengerjaan' => '1 hari',
        ]);

        $response->assertRedirect('/admin/layanan');
        $this->assertDatabaseHas('layanan', [
            'id_layanan' => $layanan->id_layanan,
            'deskripsi' => 'Deskripsi diperbarui.',
            'harga' => 40000.00,
            'estimasi_pengerjaan' => '1 hari',
        ]);
    }

    public function test_admin_dapat_menghapus_layanan(): void
    {
        $layanan = Layanan::where('nama_layanan', 'Bag Clean')->firstOrFail();

        $response = $this->actingAs($this->admin())
            ->delete('/admin/layanan/' . $layanan->id_layanan);

        $response->assertRedirect('/admin/layanan');
        $this->assertDatabaseMissing('layanan', ['id_layanan' => $layanan->id_layanan]);
    }

    public function test_admin_dapat_menghapus_layanan_yang_dipakai_pesanan_dan_riwayat_pesanan_tetap_tersimpan(): void
    {
        $layanan = Layanan::where('nama_layanan', 'Deep Clean')->firstOrFail();
        $customer = $this->customer();

        $pesanan = Pesanan::create([
            'id_pelanggan' => $customer->id_users,
            'tgl_pesanan' => now(),
            'total_harga' => 45000,
            'status_pesanan' => 'menunggu_pembayaran',
        ]);

        DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 1,
            'harga' => 45000,
            'subtotal' => 45000,
        ]);

        $response = $this->actingAs($this->admin())
            ->from('/admin/layanan')
            ->delete('/admin/layanan/' . $layanan->id_layanan);

        $response->assertRedirect('/admin/layanan');
        $this->assertDatabaseMissing('layanan', ['id_layanan' => $layanan->id_layanan]);
        $this->assertDatabaseHas('detail_pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => null,
            'harga' => 45000,
            'subtotal' => 45000,
        ]);

        $this->actingAs($this->admin())
            ->get('/admin/pesanan/' . $pesanan->id_pesanan)
            ->assertOk()
            ->assertSee('Layanan tidak ditemukan')
            ->assertSee('Rp 45.000');
    }

    public function test_admin_dapat_melihat_detail_layanan(): void
    {
        $layanan = Layanan::first();

        $this->actingAs($this->admin())
            ->get('/admin/layanan/' . $layanan->id_layanan)
            ->assertOk()
            ->assertSee($layanan->nama_layanan)
            ->assertDontSee('Status')
            ->assertDontSee('Aktifkan')
            ->assertDontSee('Nonaktifkan');
    }

    public function test_endpoint_ubah_status_layanan_sudah_dihapus(): void
    {
        $layanan = Layanan::firstOrFail();

        $this->actingAs($this->admin())
            ->post('/admin/layanan/' . $layanan->id_layanan . '/toggle')
            ->assertNotFound();
    }
}
