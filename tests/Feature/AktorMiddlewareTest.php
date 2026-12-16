<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AktorMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:' . base64_encode(str_repeat('a', 32))]);
    }

    public function test_tamu_harus_login_untuk_mengakses_route_aktor(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/home-pelanggan')->assertRedirect(route('login'));
        $this->get('/checkout')->assertRedirect(route('login'));
        $this->get('/register-admin')->assertRedirect(route('login'));
        $this->postJson('/keranjang/pilih')->assertUnauthorized();
    }

    public function test_pelanggan_ditolak_dari_route_pengelola(): void
    {
        $this->withSession(['id_pelanggan' => 1]);

        $this->get('/admin/dashboard')->assertForbidden();
        $this->post('/form-registerAdmin')->assertForbidden();
        $this->post('/tambah-menu')->assertForbidden();
        $this->post('/tambahan-pesanan/123')->assertForbidden();
        $this->get('/checkout-lunas/123')->assertForbidden();
        $this->get('/batal-reservasi/123')->assertForbidden();

        $this->post('/reset-session')->assertRedirect(route('home'));
    }

    public function test_pengelola_ditolak_dari_route_pelanggan(): void
    {
        $this->withSession(['id_pengelola' => 1]);

        $this->get('/home-pelanggan')->assertForbidden();
        $this->get('/keranjang')->assertForbidden();
        $this->post('/form-reservasi')->assertForbidden();
        $this->get('/riwayat-transaksi')->assertForbidden();

        $this->from('/admin/setting')
            ->post('/admin/setting/update-footer')
            ->assertRedirect('/admin/setting')
            ->assertSessionHas('success');
    }

    public function test_session_dengan_dua_aktor_ditolak(): void
    {
        $this->withSession(['id_pelanggan' => 1, 'id_pengelola' => 2])
            ->get('/checkout')
            ->assertForbidden();
    }

    public function test_kedua_aktor_dapat_melewati_middleware_checkout(): void
    {
        Route::middleware(['web', 'aktor:pelanggan,pengelola'])
            ->get('/_test/aktor-checkout', fn () => response()->noContent());

        $this->withSession(['id_pelanggan' => 1])
            ->get('/_test/aktor-checkout')
            ->assertNoContent();

        $this->flushSession();
        $this->withSession(['id_pengelola' => 1])
            ->get('/_test/aktor-checkout')
            ->assertNoContent();
    }

    public function test_route_publik_dan_webhook_tidak_memerlukan_session_aktor(): void
    {
        $routes = app('router')->getRoutes();

        foreach (['home', 'login', 'login-pelanggan', 'register', 'form-register', 'menu-minuman', 'menu-makanan', 'detail-makanan', 'detail-minuman'] as $name) {
            $middleware = $routes->getByName($name)->gatherMiddleware();
            $this->assertFalse(collect($middleware)->contains(fn ($value) => is_string($value) && str_starts_with($value, 'aktor:')));
        }

        $this->assertSame('register', $routes->getByName('register')->uri());
        $this->assertSame('register-admin', $routes->getByName('register-admin')->uri());

        $this->assertContains('aktor:pelanggan,pengelola', $routes->getByName('checkout')->gatherMiddleware());
        $this->assertContains('aktor:pelanggan,pengelola', $routes->getByName('pilihTempatDuduk')->gatherMiddleware());

        config(['services.xendit.callback_token' => 'expected-test-token']);
        $this->postJson('/xendit/callback')->assertForbidden();
        $this->postJson('/api/xendit/callback')->assertForbidden();
    }
}
