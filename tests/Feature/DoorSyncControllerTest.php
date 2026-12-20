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

    public function test_returns_304_when_etag_matches_and_still_updates_last_sync_at(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 03:00:00', 'Asia/Jakarta'));

        $door = Door::factory()->create([
            'slug' => 'pintu-1',
            'unlock_seconds' => 5,
        ]);
        $card = Card::factory()->create([
            'uid' => 'A1B2C3D4',
            'is_active' => true,
        ]);
        $door->cards()->attach($card);

        $initial = $this->getJson('/api/v1/doors/pintu-1/sync')
            ->assertOk()
            ->assertHeader('X-Server-Time', '2026-11-30T03:00:00+07:00');

        $etag = $initial->headers->get('ETag');
        $this->assertNotNull($etag);

        Carbon::setTestNow(Carbon::parse('2026-11-30 03:05:00', 'Asia/Jakarta'));

        $this->withHeader('If-None-Match', $etag)
            ->getJson('/api/v1/doors/pintu-1/sync')
            ->assertStatus(304)
            ->assertHeader('ETag', $etag)
            ->assertHeader('X-Server-Time', '2026-11-30T03:05:00+07:00');

        $this->assertTrue($door->refresh()->last_sync_at->equalTo(now()));
    }

    public function test_returns_200_with_new_etag_immediately_when_a_new_card_is_added(): void
    {
        $door = Door::factory()->create([
            'slug' => 'pintu-1',
            'unlock_seconds' => 5,
        ]);
        $firstCard = Card::factory()->create([
            'uid' => 'A1B2C3D4',
            'is_active' => true,
        ]);
        $door->cards()->attach($firstCard);

        $initial = $this->getJson('/api/v1/doors/pintu-1/sync')->assertOk();
        $oldEtag = $initial->headers->get('ETag');

        $newCard = Card::factory()->create([
            'uid' => '11223344',
            'is_active' => true,
        ]);
        $door->cards()->attach($newCard);

        $updated = $this->withHeader('If-None-Match', $oldEtag)
            ->getJson('/api/v1/doors/pintu-1/sync')
            ->assertOk()
            ->assertJsonPath('uids', ['11223344', 'A1B2C3D4']);

        $this->assertNotSame($oldEtag, $updated->headers->get('ETag'));
    }

    public function test_returns_200_with_new_etag_when_unlock_seconds_or_card_status_changes(): void
    {
        $door = Door::factory()->create([
            'slug' => 'pintu-1',
            'unlock_seconds' => 5,
        ]);
        $card = Card::factory()->create([
            'uid' => 'A1B2C3D4',
            'is_active' => true,
        ]);
        $door->cards()->attach($card);

        $initial = $this->getJson('/api/v1/doors/pintu-1/sync')->assertOk();
        $etag1 = $initial->headers->get('ETag');

        $door->update(['unlock_seconds' => 8]);

        $afterUnlockChange = $this->withHeader('If-None-Match', $etag1)
            ->getJson('/api/v1/doors/pintu-1/sync')
            ->assertOk()
            ->assertJsonPath('unlock_seconds', 8);

        $etag2 = $afterUnlockChange->headers->get('ETag');
        $this->assertNotSame($etag1, $etag2);

        $card->update(['is_active' => false]);

        $afterCardBlock = $this->withHeader('If-None-Match', $etag2)
            ->getJson('/api/v1/doors/pintu-1/sync')
            ->assertOk()
            ->assertJsonPath('uids', []);

        $this->assertNotSame($etag2, $afterCardBlock->headers->get('ETag'));
    }
}
