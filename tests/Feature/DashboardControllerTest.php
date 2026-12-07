<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_active_and_total_card_counts(): void
    {
        Card::factory()->create(['is_active' => true]);
        Card::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aktif: 1')
            ->assertSee('Total: 2');
    }
}
