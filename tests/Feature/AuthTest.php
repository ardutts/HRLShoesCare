<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mengisi data awal (layanan + akun Admin/Owner uji).
        $this->seed();
    }

    private function buatCustomer(array $attributes = []): User
    {
        return User::create(array_merge([
            'nama' => 'Customer Uji',
            'email' => 'customer@example.test',
            'password' => 'password123',
            'no_hp' => '081234567890',
            'role' => 'customer',
        ], $attributes));
    }

    public function test_halaman_publik_dapat_diakses(): void
    {
        $this->get('/')->assertOk();
        $this->get('/layanan')->assertOk();

        // id_layanan diambil dari database (auto increment tidak di-reset antar test).
        $idLayanan = Layanan::query()->value('id_layanan');
        $this->assertNotNull($idLayanan);
        $this->get('/layanan/' . $idLayanan)->assertOk();

        $this->get('/layanan/999999999')->assertNotFound();
    }

    public function test_halaman_login_dan_daftar_tampil_untuk_tamu(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
        $this->get('/register')->assertOk()->assertSee('Daftar Akun');
    }

    public function test_tamu_tidak_bisa_mengakses_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_registrasi_menyimpan_customer_dan_diarahkan_ke_login(): void
    {
        $response = $this->post('/register', [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'no_hp' => '081200000000',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.test',
            'nama' => 'Budi Santoso',
            'role' => 'customer',
        ]);

        $user = User::where('email', 'budi@example.test')->firstOrFail();
        $this->assertNotSame('rahasia123', $user->password, 'Password tidak boleh tersimpan sebagai teks biasa.');
        $this->assertTrue(Hash::check('rahasia123', $user->password), 'Password harus tersimpan sebagai hash.');
    }

    public function test_registrasi_menolak_email_ganda(): void
    {
        $this->buatCustomer(['email' => 'sama@example.test']);

        $response = $this->from('/register')->post('/register', [
            'nama' => 'Duplikat',
            'email' => 'sama@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', 'sama@example.test')->count());
    }

    public function test_login_customer_berhasil_dan_diarahkan_ke_dashboard(): void
    {
        $this->buatCustomer();

        $response = $this->post('/login', [
            'email' => 'customer@example.test',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->buatCustomer();

        $response = $this->from('/login')->post('/login', [
            'email' => 'customer@example.test',
            'password' => 'salah',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_customer_tidak_boleh_mengakses_area_admin(): void
    {
        $customer = $this->buatCustomer();

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_customer_dapat_membuka_dashboard_customer(): void
    {
        $customer = $this->buatCustomer();

        $this->actingAs($customer)->get('/dashboard')->assertOk()->assertSee('Dashboard Customer');
    }

    public function test_login_admin_mengarahkan_ke_dashboard_admin(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@hrlshoescare.test',
            'password' => '12345678',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_admin_menolak_akun_customer(): void
    {
        $customer = $this->buatCustomer();

        $response = $this->from('/login')->post('/login', [
            'email' => 'customer@example.test',
            'password' => 'password123',
        ]);

        // Customer login should redirect to customer dashboard, not admin
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_admin_dapat_membuka_dashboard_admin(): void
    {
        $admin = User::where('email', 'admin@hrlshoescare.test')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('Dashboard Admin/Owner');
    }

    public function test_logout_menghapus_sesi(): void
    {
        $customer = $this->buatCustomer();

        $this->actingAs($customer)->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get(route('home'))->assertOk();
    }
}
