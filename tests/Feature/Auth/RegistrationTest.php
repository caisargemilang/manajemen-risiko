<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class RegistrationTest extends TestCase
{
    public function test_public_registration_routes_are_unavailable(): void
    {
        $this->get('/register')
            ->assertNotFound();

        $this->post('/register')
            ->assertNotFound();
    }

    public function test_login_page_does_not_show_a_registration_link(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Buat akun unit');
    }
}
