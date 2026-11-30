<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Layanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLaporanTest extends TestCase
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

    private function buatPesanan(
        User $customer,
        float $total,
        string $status = 'diproses',
        ?string $tgl = null
    ): Pesanan {
        return Pesanan::create([
            'id_pelanggan' => $customer->id_users,
            'tgl_pesanan' => $tgl ?? now(),
            'total_harga' => $total,
            'status_pesanan' => $status,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/laporan')->assertRedirect('/login');
    }

    public function test_customer_tidak_boleh_mengakses_dashboard_dan_laporan(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/admin/laporan')->assertForbidden();
    }

    public function test_dashboard_menampilkan_statistik_dari_database(): void
    {
        $customer = $this->customer();

        $diproses = $this->buatPesanan($customer, 50000, 'diproses');
        $this->buatPesanan($customer, 30000, 'ditolak');

        Pembayaran::create([
            'id_pesanan' => $diproses->id_pesanan,
            'tanggal_pembayaran' => now(),
            'metode_pembayaran' => 'Transfer Bank',
            'jumlah_pembayaran' => 50000,
            'status_pembayaran' => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($this->admin())->get('/admin/dashboard');

        $response->assertOk();

        $this->assertSame(2, $response->viewData('totalTransaksi'));
        $this->assertSame(50000.0, (float) $response->viewData('pendapatanBulanIni'));
        $this->assertSame(1, $response->viewData('antreanVerifikasi'));
        $this->assertSame(1, $response->viewData('totalCustomer'));

        $response->assertSee('Transaksi Terbaru');
        $response->assertSee('Rp 50.000');
    }

    public function test_dashboard_tanpa_data_tidak_error(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Belum ada data transaksi.');
    }

    public function test_laporan_transaksi_dengan_filter_periode(): void
    {
        $customer = $this->customer();
        $layanan = Layanan::where('harga', '>', 0)->firstOrFail();

        $dalamPeriode = $this->buatPesanan($customer, 45000, 'diproses', '2026-10-05 10:00:00');

        DetailPesanan::create([
            'id_pesanan' => $dalamPeriode->id_pesanan,
            'id_layanan' => $layanan->id_layanan,
            'jumlah' => 3,
            'harga' => 15000,
            'subtotal' => 45000,
        ]);

        $luarPeriode = $this->buatPesanan($customer, 99999, 'diproses', '2025-01-01 10:00:00');

        $response = $this->actingAs($this->admin())
            ->get('/admin/laporan?dari=2026-10-01&sampai=2026-10-31');

        $response->assertOk();

        $this->assertSame(1, $response->viewData('totalTransaksi'));
        $this->assertSame(45000.0, (float) $response->viewData('totalPendapatan'));

        $perStatus = $response->viewData('perStatus');
        $this->assertSame(1, (int) $perStatus['diproses']);

        $terpopuler = $response->viewData('layananTerpopuler');
        $this->assertSame($layanan->nama_layanan, $terpopuler->first()->nama_layanan);
        $this->assertSame(3, (int) $terpopuler->first()->total_jumlah);

        $this->assertNotContains(
            $luarPeriode->id_pesanan,
            $response->viewData('transaksi')->pluck('id_pesanan')->all()
        );
    }

    public function test_laporan_tanpa_data_tidak_error(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/laporan?dari=2020-01-01&sampai=2020-01-31')
            ->assertOk()
            ->assertSee('Belum ada transaksi pada periode ini.');
    }

    public function test_filter_tanggal_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->from('/admin/laporan')
            ->get('/admin/laporan?dari=2026-10-10&sampai=2026-10-01')
            ->assertSessionHasErrors('sampai');
    }

}
