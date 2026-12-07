<?php

namespace Tests\Feature;

use App\Models\AccessLog;
use App\Models\Card;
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

    public function test_logs_display_card_holder_name_and_fallbacks(): void
    {
        $door = Door::factory()->create();

        $namedCard = Card::factory()->create([
            'uid' => '0418C5825F2B80',
            'holder_name' => 'Dr. Budi Santoso',
        ]);
        $unnamedCard = Card::factory()->create([
            'uid' => 'A1B2C3D4',
            'holder_name' => null,
        ]);

        AccessLog::factory()->create([
            'door_id' => $door->id,
            'card_uid' => $namedCard->uid,
            'accessed_at' => now(),
        ]);
        AccessLog::factory()->create([
            'door_id' => $door->id,
            'card_uid' => $unnamedCard->uid,
            'accessed_at' => now()->subMinute(),
        ]);
        AccessLog::factory()->create([
            'door_id' => $door->id,
            'card_uid' => 'DEADBEEF',
            'accessed_at' => now()->subMinutes(2),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('logs.index'))
            ->assertOk()
            ->assertSee('Dr. Budi Santoso')
            ->assertSee('Tanpa nama')
            ->assertSee('Kartu tidak terdaftar');
    }
}
