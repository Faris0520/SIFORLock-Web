<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\Door;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_are_newest_first_and_can_be_filtered_by_door(): void
    {
        $door = Door::factory()->create();
        $other = Door::factory()->create();

        AccessLog::factory()->create([
            'door_id' => $door->id,
            'card_uid' => 'AAAAAAA1',
            'accessed_at' => now()->subMinute(),
        ]);
        AccessLog::factory()->create([
            'door_id' => $door->id,
            'card_uid' => 'AAAAAAA2',
            'accessed_at' => now(),
        ]);
        AccessLog::factory()->create([
            'door_id' => $other->id,
            'card_uid' => 'BBBBBBB1',
            'accessed_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('logs.index', ['door' => $door->id]))
            ->assertOk()
            ->assertSeeInOrder(['AAAAAAA2', 'AAAAAAA1'])
            ->assertDontSee('BBBBBBB1');
    }
}
