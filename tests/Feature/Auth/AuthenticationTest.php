<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertSee('logo_pln.png', false)
            ->assertSee('itpln-campus.jpg', false)
            ->assertSee('Masuk ke Ruang Kerja')
            ->assertSee('34 Unit Kerja')
            ->assertSee('SS 01 s/d SS 08')
            ->assertSee('Matriks 5 x 5')
            ->assertDontSee('Buat akun unit');

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML($response->getContent());
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertGreaterThan(0, $xpath->query('//header')->length);
        $this->assertGreaterThan(0, $xpath->query('//nav')->length);
        $this->assertSame(1, $xpath->query('//main')->length);
        $this->assertGreaterThan(0, $xpath->query('//footer')->length);
    }

    public function test_guest_layout_renders_with_default_props_without_undefined_variable(): void
    {
        $html = view('layouts.guest', ['slot' => 'Konten Uji'])->render();

        $this->assertStringContainsString('Masuk ke Ruang Kerja', $html);
        $this->assertStringContainsString('Konten Uji', $html);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }
}
