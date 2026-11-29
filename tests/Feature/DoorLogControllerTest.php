<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\Door;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DoorLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_stores_logs_and_returns_the_accepted_count(): void
    {
        $door = Door::factory()->create(['slug' => 'pintu-1']);

        $this->postJson('/api/v1/doors/pintu-1/logs', [
            'logs' => [
                [
                    'uid' => 'a1b2c3d4',
                    'granted' => true,
                    'reason' => 'ok',
                    'at' => '2026-11-29T10:15:03+07:00',
                ],
                [
                    'uid' => 'FFFFFFFF',
                    'granted' => false,
                    'reason' => 'unknown_card',
                    'at' => '2026-11-29T10:16:03+07:00',
                ],
            ],
        ])->assertOk()->assertExactJson(['accepted' => 2]);

        $this->assertDatabaseHas('access_logs', [
            'door_id' => $door->id,
            'card_uid' => 'A1B2C3D4',
            'granted' => true,
            'reason' => 'ok',
        ]);
        $this->assertTrue(
            AccessLog::query()->where('card_uid', 'A1B2C3D4')->first()->accessed_at->equalTo(Carbon::parse('2026-11-29T10:15:03+07:00'))
        );
    }

    public function test_uses_server_time_when_tapped_at_is_missing(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 10:15:03', 'Asia/Jakarta'));
        Door::factory()->create(['slug' => 'pintu-1']);

        $this->postJson('/api/v1/doors/pintu-1/logs', [
            'logs' => [
                ['uid' => 'A1B2C3D4', 'granted' => false, 'reason' => 'unknown_card'],
            ],
        ])->assertOk();

        $this->assertTrue(AccessLog::query()->first()->accessed_at->equalTo(now()));
    }

    public function test_stores_a_repeated_tap_again(): void
    {
        Door::factory()->create(['slug' => 'pintu-1']);
        $payload = [
            'logs' => [
                ['uid' => 'A1B2C3D4', 'granted' => true, 'reason' => 'ok', 'at' => '2026-11-29T10:15:03+07:00'],
            ],
        ];

        $this->postJson('/api/v1/doors/pintu-1/logs', $payload)->assertOk();
        $this->postJson('/api/v1/doors/pintu-1/logs', $payload)->assertOk();

        $this->assertSame(2, AccessLog::query()->count());
    }

    public function test_returns_422_and_stores_nothing_when_more_than_100_logs(): void
    {
        Door::factory()->create(['slug' => 'pintu-1']);
        $logs = array_fill(0, 101, [
            'uid' => 'A1B2C3D4',
            'granted' => true,
            'reason' => 'ok',
        ]);

        $this->postJson('/api/v1/doors/pintu-1/logs', ['logs' => $logs])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'logs' => 'The logs field must not have more than 100 items.',
            ]);

        $this->assertSame(0, AccessLog::query()->count());
    }

    public function test_returns_422_when_the_reason_is_not_allowed(): void
    {
        Door::factory()->create(['slug' => 'pintu-1']);

        $this->postJson('/api/v1/doors/pintu-1/logs', [
            'logs' => [
                ['uid' => 'A1B2C3D4', 'granted' => true, 'reason' => 'blocked'],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'logs.0.reason' => 'The selected logs.0.reason is invalid.',
            ]);

        $this->assertSame(0, AccessLog::query()->count());
    }

    public function test_returns_404_for_an_unknown_slug(): void
    {
        $this->postJson('/api/v1/doors/tidak-ada/logs', [
            'logs' => [
                ['uid' => 'A1B2C3D4', 'granted' => true, 'reason' => 'ok'],
            ],
        ])->assertNotFound();

        $this->assertSame(0, AccessLog::query()->count());
    }
}
