<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Door;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DoorSyncControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_active_uids_for_that_door_and_records_sync_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 03:00:12', 'Asia/Jakarta'));

        $door = Door::factory()->create([
            'slug' => 'pintu-1',
            'unlock_seconds' => 7,
        ]);
        $other = Door::factory()->create();
        $open = Card::factory()->create([
            'uid' => 'A1B2C3D4',
            'is_active' => true,
        ]);
        $blocked = Card::factory()->create([
            'uid' => 'BBBBBBBB',
            'is_active' => false,
        ]);
        $elsewhere = Card::factory()->create([
            'uid' => 'CCCCCCCC',
            'is_active' => true,
        ]);

        $door->cards()->attach([$open->id, $blocked->id]);
        $other->cards()->attach($elsewhere);

        $this->getJson('/api/v1/doors/pintu-1/sync')
            ->assertOk()
            ->assertExactJson([
                'server_time' => '2026-11-30T03:00:12+07:00',
                'unlock_seconds' => 7,
                'uids' => ['A1B2C3D4'],
            ]);

        $this->assertTrue($door->refresh()->last_sync_at->equalTo(now()));
    }

    public function test_returns_empty_uids_when_the_door_is_inactive(): void
    {
        $door = Door::factory()->create([
            'slug' => 'pintu-1',
            'is_active' => false,
            'unlock_seconds' => 5,
        ]);
        $card = Card::factory()->create([
            'uid' => 'A1B2C3D4',
            'is_active' => true,
        ]);
        $door->cards()->attach($card);

        $this->getJson('/api/v1/doors/pintu-1/sync')
            ->assertOk()
            ->assertJsonPath('uids', [])
            ->assertJsonPath('unlock_seconds', 5);

        $this->assertNotNull($door->refresh()->last_sync_at);
    }

    public function test_returns_404_for_an_unknown_slug(): void
    {
        $this->getJson('/api/v1/doors/tidak-ada/sync')->assertNotFound();
    }
}
