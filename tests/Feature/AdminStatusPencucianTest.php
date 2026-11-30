<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pesanan;
use App\Models\StatusPesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStatusPencucianTest extends TestCase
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

    /**
     * @return array{0: Pesanan, 1: DetailPesanan, 2: User}
     */
    private function buatPesananDenganDetail(): array
    {
        $customer = $this->customer();
        $layanan = Layanan::where('harga', '>', 0)->firstOrFail();

        $pesanan = Pesanan::create([
            'id_pelanggan' => $customer->id_users,
            'tgl_pesanan' => now(),
            'total_harga' => $layanan->harga,
            'status_pesanan' => 'diproses',
            'metode_pengantaran' => 'dijemput',
            'alamat' => 'Jl. Contoh',
        ]);

        $detail = DetailPesanan::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 1,
            'harga' => $layanan->harga,
            'subtotal' => $layanan->harga,
        ]);

        return [$pesanan, $detail, $customer];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/pesanan')->assertRedirect('/login');
    }

    public function test_customer_tidak_boleh_mengakses_kelola_pesanan(): void
    {
        $this->actingAs($this->customer())->get('/admin/pesanan')->assertForbidden();
    }

    public function test_admin_dapat_melihat_daftar_pesanan(): void
    {
        [$pesanan] = $this->buatPesananDenganDetail();

        $this->actingAs($this->admin())
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertSee('#'.$pesanan->id_pesanan);
    }

    public function test_admin_dapat_membuka_detail_pesanan(): void
    {
        [$pesanan] = $this->buatPesananDenganDetail();

        $this->actingAs($this->admin())
            ->get('/admin/pesanan/'.$pesanan->id_pesanan)
            ->assertOk()
            ->assertSee('Status Pengerjaan')
            ->assertSee('value="diterima"', false)
            ->assertSee('value="diproses"', false)
            ->assertSee('value="selesai"', false)
            ->assertDontSee('value="pengeringan"', false);
    }

    public function test_admin_dapat_menambah_status_pencucian(): void
    {
        [, $detail] = $this->buatPesananDenganDetail();

        $this->actingAs($this->admin())
            ->post('/admin/detail-pesanan/'.$detail->id_detail_pesanan.'/status', [
                'status_proses' => 'diproses',
                'catatan_kondisi' => 'sol sedikit terkikis',
            ])
            ->assertRedirect(route('admin.pesanan.show', $detail->id_pesanan));

        $this->assertDatabaseHas('status_pesanan', [
            'id_detail_pesanan' => $detail->id_detail_pesanan,
            'status_proses' => 'diproses',
            'catatan_kondisi' => 'sol sedikit terkikis',
        ]);
        $this->assertSame('diproses', $detail->pesanan->fresh()->status_pesanan);
    }

    public function test_status_harus_sesuai_tahapan_pencucian_yang_didukung(): void
    {
        [, $detail] = $this->buatPesananDenganDetail();

        $this->actingAs($this->admin())
            ->from('/admin/pesanan/'.$detail->id_pesanan)
            ->post('/admin/detail-pesanan/'.$detail->id_detail_pesanan.'/status', [
                'status_proses' => 'status_ngawur',
            ])
            ->assertSessionHasErrors('status_proses');

        $this->assertSame(0, StatusPesanan::count());
    }

    public function test_riwayat_status_tersimpan_dan_terbaru_diambil(): void
    {
        [, $detail] = $this->buatPesananDenganDetail();

        foreach (['diterima', 'diproses', 'selesai'] as $proses) {
            $this->actingAs($this->admin())
                ->post('/admin/detail-pesanan/'.$detail->id_detail_pesanan.'/status', [
                    'status_proses' => $proses,
                ]);
        }

        $this->assertSame(3, StatusPesanan::where('id_detail_pesanan', $detail->id_detail_pesanan)->count());
        $this->assertSame('selesai', $detail->fresh()->statusTerakhir->status_proses);
        $this->assertSame('Selesai', $detail->fresh()->statusTerakhir->status_label);
        $this->assertSame('selesai', $detail->pesanan->fresh()->status_pesanan);
    }

    public function test_customer_melihat_status_pencucian_pada_detail_pesanan(): void
    {
        [$pesanan, $detail, $customer] = $this->buatPesananDenganDetail();

        $this->actingAs($this->admin())
            ->post('/admin/detail-pesanan/'.$detail->id_detail_pesanan.'/status', [
                'status_proses' => 'diproses',
                'catatan_kondisi' => 'catatan uji',
            ])
            ->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $this->actingAs($customer)
            ->get('/pesanan/'.$pesanan->id_pesanan)
            ->assertOk()
            ->assertSee('Status Pengerjaan')
            ->assertSee('Di Proses')
            ->assertSee('Diproses')
            ->assertSee('catatan uji');
    }

    public function test_customer_tidak_boleh_mengubah_status_pencucian(): void
    {
        [, $detail, $customer] = $this->buatPesananDenganDetail();

        $this->actingAs($customer)
            ->post('/admin/detail-pesanan/'.$detail->id_detail_pesanan.'/status', [
                'status_proses' => 'pencucian',
            ])
            ->assertForbidden();

        $this->assertSame(0, StatusPesanan::count());
    }

    public function test_customer_tidak_boleh_membuka_halaman_kelola_pesanan_admin(): void
    {
        [$pesanan, , $customer] = $this->buatPesananDenganDetail();

        $this->actingAs($customer)
            ->get('/admin/pesanan/'.$pesanan->id_pesanan)
            ->assertForbidden();
    }
}
