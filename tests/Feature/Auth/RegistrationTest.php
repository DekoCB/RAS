<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** El sistema no tiene registro publico: las cuentas las crea el personal autorizado. */
    public function test_public_registration_is_closed(): void
    {
        $this->assertNotSame(200, $this->get('/register')->getStatusCode());
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'dni' => '12345678']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
