<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'faris@siforlock.test',
        ]);

        $this->post('/login', [
            'email' => 'faris@siforlock.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'faris@siforlock.test',
        ]);

        $this->post('/login', [
            'email' => 'faris@siforlock.test',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_route_returns_404(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
