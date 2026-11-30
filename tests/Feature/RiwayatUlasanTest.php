<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\RiwayatPesanan;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RiwayatUlasanTest extends TestCase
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

    private function buatPesanan(User $customer, string $status = 'diproses'): Pesanan
    {
        $layanan = Layanan::where('harga', '>', 0)->firstOrFail();

        $pesanan = Pesanan::create([
            'id_pelanggan' => $customer->id_users,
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

    /**
     * Membuat berkas gambar uji tanpa bergantung pada ekstensi GD.
     */
    private function gambarTiruan(string $nama = 'ulasan.png'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'ulasan').'.png';
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($path, $nama, 'image/png', null, true);
    }

    public function test_admin_menandai_pesanan_selesai_dan_mencatat_riwayat(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer, 'diproses');

        $this->actingAs($this->admin())
            ->post('/admin/pesanan/'.$pesanan->id_pesanan.'/selesai')
            ->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status_pesanan' => 'selesai',
        ]);

        $this->assertDatabaseHas('riwayat_pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'id_pelanggan' => $customer->id_users,
            'status_terakhir' => 'Selesai',
        ]);

        $this->assertSame(1, RiwayatPesanan::where('id_pesanan', $pesanan->id_pesanan)->count());
    }

    public function test_pesanan_selesai_tidak_bisa_ditandai_selesai_lagi(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer, 'selesai');

        $this->actingAs($this->admin())
            ->post('/admin/pesanan/'.$pesanan->id_pesanan.'/selesai')
            ->assertSessionHas('error');

        $this->assertSame(0, RiwayatPesanan::count());
    }

    public function test_notifikasi_midtrans_cancel_membatalkan_pesanan(): void
    {
        config(['services.midtrans.server_key' => 'sandbox-server-key']);
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer, 'menunggu_pembayaran');

        $pembayaran = Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'QRIS',
            'jumlah_pembayaran' => $pesanan->total_harga,
            'status_pembayaran' => 'menunggu_verifikasi',
            'midtrans_order_id' => 'HRL-'.$pesanan->id_pesanan.'-CANCEL',
        ]);
        $grossAmount = number_format((float) $pembayaran->jumlah_pembayaran, 2, '.', '');
        $notification = [
            'order_id' => $pembayaran->midtrans_order_id,
            'status_code' => '201',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'cancel',
        ];
        $notification['signature_key'] = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].'sandbox-server-key'
        );

        $this->postJson('/api/midtrans/notification', $notification)->assertOk();

        $this->assertSame('ditolak', $pembayaran->fresh()->status_pembayaran);
        $this->assertSame('dibatalkan', $pesanan->fresh()->status_pesanan);
    }

    public function test_customer_dapat_membuka_nota_pesanan(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer);

        $this->actingAs($customer)
            ->get('/pesanan/'.$pesanan->id_pesanan.'/nota')
            ->assertOk()
            ->assertSee('Nota Pesanan')
            ->assertSee($pesanan->total_rupiah);
    }

    public function test_customer_lain_tidak_boleh_membuka_nota(): void
    {
        $pemilik = $this->customer('pemilik@example.test');
        $lain = $this->customer('lain@example.test');
        $pesanan = $this->buatPesanan($pemilik);

        $this->actingAs($lain)
            ->get('/pesanan/'.$pesanan->id_pesanan.'/nota')
            ->assertForbidden();
    }

    public function test_ulasan_belum_tersedia_bila_pesanan_belum_selesai(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer, 'diproses');

        $this->actingAs($customer)
            ->get('/pesanan/'.$pesanan->id_pesanan.'/ulasan')
            ->assertRedirect(route('customer.pesanan.show', $pesanan->id_pesanan))
            ->assertSessionHas('error');
    }

    public function test_customer_dapat_memberikan_ulasan_setelah_selesai(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer, 'selesai');

        $this->actingAs($customer)
            ->get('/pesanan/'.$pesanan->id_pesanan.'/ulasan')
            ->assertOk()
            ->assertSee('Ulasan');

        $this->actingAs($customer)
            ->post('/pesanan/'.$pesanan->id_pesanan.'/ulasan', [
                'rating' => 5,
                'komentar' => 'Hasil pencucian sangat memuaskan.',
                'foto_ulasan' => $this->gambarTiruan(),
            ])
            ->assertRedirect(route('dashboard'));

        $ulasan = Ulasan::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();

        $this->assertSame(5, $ulasan->rating);
        $this->assertSame('Hasil pencucian sangat memuaskan.', $ulasan->komentar);
        $this->assertNotNull($ulasan->foto_ulasan);
        $this->assertFileExists(public_path($ulasan->foto_ulasan));
        $this->assertSame('★★★★★', $ulasan->rating_bintang);

        $this->actingAs($customer)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Ulasan Saya')
            ->assertSee('Hasil pencucian sangat memuaskan.');

        $this->actingAs($customer)
            ->get('/pesanan/'.$pesanan->id_pesanan)
            ->assertOk()
            ->assertDontSee('Hasil pencucian sangat memuaskan.');

        @unlink(public_path($ulasan->foto_ulasan));
    }

    public function test_rating_harus_antara_1_sampai_5(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer, 'selesai');
        $url = '/pesanan/'.$pesanan->id_pesanan.'/ulasan';

        $this->actingAs($customer)->from($url)
            ->post($url, ['rating' => 0])
            ->assertSessionHasErrors('rating');

        $this->actingAs($customer)->from($url)
            ->post($url, ['rating' => 6])
            ->assertSessionHasErrors('rating');

        $this->assertSame(0, Ulasan::count());
    }

    public function test_tidak_bisa_memberikan_ulasan_dua_kali(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer, 'selesai');
        $url = '/pesanan/'.$pesanan->id_pesanan.'/ulasan';

        $this->actingAs($customer)->post($url, ['rating' => 4])->assertRedirect();
        $this->actingAs($customer)->post($url, ['rating' => 2])
            ->assertRedirect(route('customer.pesanan.show', $pesanan->id_pesanan))
            ->assertSessionHas('error');

        $this->assertSame(1, Ulasan::where('id_pesanan', $pesanan->id_pesanan)->count());
    }

    public function test_customer_lain_tidak_boleh_memberikan_ulasan(): void
    {
        $pemilik = $this->customer('pemilik@example.test');
        $lain = $this->customer('lain@example.test');
        $pesanan = $this->buatPesanan($pemilik, 'selesai');

        $this->actingAs($lain)
            ->post('/pesanan/'.$pesanan->id_pesanan.'/ulasan', ['rating' => 5])
            ->assertForbidden();

        $this->assertSame(0, Ulasan::count());
    }

    public function test_admin_dapat_melihat_daftar_ulasan(): void
    {
        $customer = $this->customer();
        $pesanan = $this->buatPesanan($customer, 'selesai');

        Ulasan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_pelanggan' => $customer->id_users,
            'rating' => 5,
            'komentar' => 'Mantap',
        ]);

        $this->actingAs($this->admin())
            ->get('/admin/ulasan')
            ->assertOk()
            ->assertSee('Mantap');
    }

    public function test_customer_tidak_boleh_mengakses_daftar_ulasan_admin(): void
    {
        $this->actingAs($this->customer())->get('/admin/ulasan')->assertForbidden();
    }
}
