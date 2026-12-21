<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Door;
use App\Models\User;
use App\Support\DoorDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_card_makes_the_next_heartbeat_require_a_sync(): void
    {
        $door = Door::factory()->create(['slug' => 'pintu-1']);
        $card = Card::factory()->create(['uid' => 'A1B2C3D4', 'is_active' => true]);
        $door->cards()->attach($card);
        $etag = $this->getJson('/api/v1/doors/pintu-1/sync')->headers->get('ETag');

        $this->postJson('/api/v1/doors/pintu-1/heartbeat', ['etag' => $etag])
            ->assertOk()
            ->assertExactJson(['enrolling' => false, 'sync_required' => false, 'open_door' => false, 'lock_command' => null]);

        $this->actingAs(User::factory()->create())
            ->delete(route('cards.destroy', $card))
            ->assertRedirect(route('cards.index'));

        $this->postJson('/api/v1/doors/pintu-1/heartbeat', ['etag' => $etag])
            ->assertOk()
            ->assertExactJson(['enrolling' => false, 'sync_required' => true, 'open_door' => false, 'lock_command' => null]);

        $this->withHeader('If-None-Match', $etag)
            ->getJson('/api/v1/doors/pintu-1/sync')
            ->assertOk()
            ->assertJsonPath('uids', []);
    }

    public function test_sync_button_triggers_the_device_until_it_has_synced(): void
    {
        $door = Door::factory()->create(['slug' => 'pintu-1']);
        $etag = $door->syncEtag();
        $this->postJson('/api/v1/doors/pintu-1/heartbeat', ['etag' => $etag])->assertOk();

        $this->actingAs(User::factory()->create())
            ->postJson(route('devices.sync', $door))
            ->assertAccepted()
            ->assertJsonPath('sync_pending', true);

        $this->postJson('/api/v1/doors/pintu-1/heartbeat', ['etag' => $etag])
            ->assertJsonPath('sync_required', true);

        $this->withHeader('If-None-Match', $etag)
            ->getJson('/api/v1/doors/pintu-1/sync')
            ->assertStatus(304);

        $this->postJson('/api/v1/doors/pintu-1/heartbeat', ['etag' => $etag])
            ->assertJsonPath('sync_required', false);
        $this->getJson(route('devices.status'))
            ->assertJsonPath('devices.0.sync_pending', false);
    }

    public function test_sync_button_is_rejected_when_the_device_is_offline(): void
    {
        $door = Door::factory()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('devices.sync', $door))
            ->assertConflict();

        $this->assertFalse(DoorDevice::isSyncRequested($door));
    }

    public function test_heartbeat_reports_enroll_mode(): void
    {
        $door = Door::factory()->create(['slug' => 'pintu-1']);
        $this->actingAs(User::factory()->create())
            ->postJson(route('cards.enroll.start'), ['door_id' => $door->id])
            ->assertOk();

        $this->postJson('/api/v1/doors/pintu-1/heartbeat', ['etag' => $door->syncEtag()])
            ->assertExactJson(['enrolling' => true, 'sync_required' => false, 'open_door' => false, 'lock_command' => null]);
    }

    public function test_status_shows_the_report_and_turns_offline_when_heartbeats_stop(): void
    {
        $this->freezeSecond();
        $door = Door::factory()->create(['slug' => 'pintu-1', 'name' => 'Pintu Lab']);
        $this->postJson('/api/v1/doors/pintu-1/heartbeat', [
            'etag' => $door->syncEtag(),
            'ip' => '192.168.1.12',
            'rssi' => -58,
            'uptime_seconds' => 3720,
            'reader_ok' => false,
            'card_count' => 3,
            'pending_logs' => 0,
        ])->assertOk();
        $this->actingAs(User::factory()->create());

        $this->getJson(route('devices.status'))
            ->assertOk()
            ->assertJsonPath('devices.0.online', true)
            ->assertJsonPath('devices.0.fields.Alamat IP', '192.168.1.12')
            ->assertJsonPath('devices.0.fields.Sinyal WiFi', '-58 dBm')
            ->assertJsonPath('devices.0.fields.Menyala selama', '1 jam 2 menit')
            ->assertJsonPath('devices.0.fields.Reader RFID', 'Tidak merespons')
            ->assertJsonPath('devices.0.fields.Log tertunda', '0')
            ->assertJsonPath('devices.0.fields.Daftar kartu', 'Sesuai server');
        $this->get(route('devices.index'))
            ->assertOk()
            ->assertSeeText(['Pintu Lab', 'Online', '192.168.1.12']);

        $this->travel(DoorDevice::ONLINE_WINDOW_SECONDS + 1)->seconds();

        $this->getJson(route('devices.status'))->assertJsonPath('devices.0.online', false);
    }

    public function test_heartbeat_rejects_invalid_reports_and_unknown_doors(): void
    {
        $door = Door::factory()->create(['slug' => 'pintu-1']);

        $this->postJson('/api/v1/doors/pintu-1/heartbeat', ['ip' => '<script>', 'rssi' => 'kuat'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ip', 'rssi']);
        $this->postJson('/api/v1/doors/tidak-ada/heartbeat')->assertNotFound();

        $this->assertNull(DoorDevice::lastReport($door));
    }

    public function test_guests_cannot_view_or_control_devices(): void
    {
        $door = Door::factory()->create();

        $this->get(route('devices.index'))->assertRedirect(route('login'));
        $this->getJson(route('devices.status'))->assertUnauthorized();
        $this->postJson(route('devices.sync', $door))->assertUnauthorized();
    }
}
