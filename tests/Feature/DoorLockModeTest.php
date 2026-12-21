<?php

namespace Tests\Feature;

use App\Models\Door;
use App\Models\User;
use App\Support\DoorDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DoorLockModeTest extends TestCase
{
    use RefreshDatabase;

    private function heartbeat(Door $door, array $report = ['lock_disabled' => false]): TestResponse
    {
        return $this->postJson("/api/v1/doors/{$door->slug}/heartbeat", $report);
    }

    public function test_disabling_the_lock_hands_the_command_to_the_next_heartbeat_once(): void
    {
        $door = Door::factory()->create();
        $this->heartbeat($door)->assertOk();

        $this->actingAs(User::factory()->create())
            ->postJson(route('doors.lock-mode', $door), ['disabled' => true])
            ->assertAccepted()
            ->assertJsonPath('id', $door->id)
            ->assertJsonPath('lock.pending', DoorDevice::LOCK_COMMAND_DISABLE)
            ->assertJsonPath('lock.disabled', false);

        $this->heartbeat($door)->assertOk()->assertJsonPath('lock_command', 'disable');
        $this->heartbeat($door, ['lock_disabled' => true])->assertOk()->assertJsonPath('lock_command', null);

        $this->getJson(route('devices.status'))
            ->assertOk()
            ->assertJsonPath('devices.0.lock.disabled', true)
            ->assertJsonPath('devices.0.lock.pending', null)
            ->assertJsonPath('devices.0.lock.can_enable', true)
            ->assertJsonPath('devices.0.lock.can_disable', false)
            ->assertJsonPath('devices.0.can_open', false)
            ->assertJsonPath('devices.0.fields.Kunci', 'Dimatikan (pintu terbuka terus)');
    }

    public function test_enabling_the_lock_sends_the_enable_command(): void
    {
        $door = Door::factory()->create();
        $this->heartbeat($door, ['lock_disabled' => true])->assertOk();

        $this->actingAs(User::factory()->create())
            ->postJson(route('doors.lock-mode', $door), ['disabled' => false])
            ->assertAccepted()
            ->assertJsonPath('lock.pending', DoorDevice::LOCK_COMMAND_ENABLE);

        $this->heartbeat($door, ['lock_disabled' => true])->assertJsonPath('lock_command', 'enable');
        $this->heartbeat($door)->assertJsonPath('lock_command', null);

        $this->getJson(route('devices.status'))
            ->assertJsonPath('devices.0.lock.disabled', false)
            ->assertJsonPath('devices.0.can_open', true);
    }

    public function test_the_lock_turned_back_on_at_the_device_shows_on_the_dashboard(): void
    {
        $door = Door::factory()->create();
        $this->heartbeat($door, ['lock_disabled' => true])->assertOk();
        $this->actingAs(User::factory()->create());

        $this->getJson(route('devices.status'))->assertJsonPath('devices.0.lock.disabled', true);

        // Tombol reset di ESP32 ditekan: heartbeat berikutnya melaporkan kunci aktif lagi.
        $this->heartbeat($door)->assertOk();

        $this->getJson(route('devices.status'))
            ->assertJsonPath('devices.0.lock.disabled', false)
            ->assertJsonPath('devices.0.lock.badge', 'Kunci aktif');
    }

    public function test_lock_mode_is_rejected_when_the_device_is_offline(): void
    {
        $door = Door::factory()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('doors.lock-mode', $door), ['disabled' => true])
            ->assertConflict()
            ->assertJsonPath('message', 'ESP32 sedang offline, jadi status kunci belum bisa diubah dari dashboard.');

        $this->assertNull(DoorDevice::pendingLockCommand($door));
    }

    public function test_the_lock_of_an_inactive_door_cannot_be_disabled_but_can_be_enabled(): void
    {
        $door = Door::factory()->create(['is_active' => false]);
        $this->heartbeat($door, ['lock_disabled' => true])->assertOk();
        $this->actingAs(User::factory()->create());

        $this->postJson(route('doors.lock-mode', $door), ['disabled' => true])->assertConflict();
        $this->postJson(route('doors.lock-mode', $door), ['disabled' => false])->assertAccepted();

        $this->heartbeat($door)->assertJsonPath('lock_command', 'enable');
    }

    public function test_a_door_deactivated_after_the_press_never_gets_the_disable_command(): void
    {
        $door = Door::factory()->create();
        $this->heartbeat($door)->assertOk();
        $this->actingAs(User::factory()->create())
            ->postJson(route('doors.lock-mode', $door), ['disabled' => true])
            ->assertAccepted();

        $door->update(['is_active' => false]);

        $this->heartbeat($door)->assertJsonPath('lock_command', null);
    }

    public function test_an_expired_command_is_not_handed_to_the_device(): void
    {
        $door = Door::factory()->create();
        $this->heartbeat($door)->assertOk();
        $this->actingAs(User::factory()->create())
            ->postJson(route('doors.lock-mode', $door), ['disabled' => true])
            ->assertAccepted();

        $this->travel(DoorDevice::LOCK_COMMAND_TTL_SECONDS + 1)->seconds();

        $this->heartbeat($door)->assertOk()->assertJsonPath('lock_command', null);
    }

    public function test_a_command_only_reaches_the_door_it_was_made_for(): void
    {
        $target = Door::factory()->create();
        $other = Door::factory()->create();
        $this->heartbeat($target)->assertOk();
        $this->heartbeat($other)->assertOk();
        $this->actingAs(User::factory()->create())
            ->postJson(route('doors.lock-mode', $target), ['disabled' => true])
            ->assertAccepted();

        $this->heartbeat($other)->assertJsonPath('lock_command', null);
        $this->heartbeat($target)->assertJsonPath('lock_command', 'disable');
    }

    public function test_the_disabled_flag_is_required(): void
    {
        $door = Door::factory()->create();
        $this->heartbeat($door)->assertOk();

        $this->actingAs(User::factory()->create())
            ->postJson(route('doors.lock-mode', $door))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('disabled');
    }

    public function test_heartbeat_rejects_a_non_boolean_lock_state(): void
    {
        $door = Door::factory()->create();

        $this->heartbeat($door, ['lock_disabled' => 'yes'])->assertUnprocessable();
    }

    public function test_guests_cannot_change_the_lock(): void
    {
        $door = Door::factory()->create();
        $this->heartbeat($door)->assertOk();

        $this->postJson(route('doors.lock-mode', $door), ['disabled' => true])->assertUnauthorized();

        $this->assertNull(DoorDevice::pendingLockCommand($door));
    }

    public function test_changing_the_lock_is_throttled(): void
    {
        $door = Door::factory()->create();
        $this->heartbeat($door)->assertOk();
        $this->actingAs(User::factory()->create());

        foreach (range(1, 10) as $attempt) {
            $this->postJson(route('doors.lock-mode', $door), ['disabled' => true])->assertAccepted();
        }

        $this->postJson(route('doors.lock-mode', $door), ['disabled' => true])->assertStatus(429);
    }

    public function test_the_dashboard_shows_the_lock_button(): void
    {
        $door = Door::factory()->create(['name' => 'Ruang Dosen']);
        $this->heartbeat($door, ['lock_disabled' => true])->assertOk();

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Hidupkan kunci')
            ->assertSee('Kunci dimatikan')
            ->assertSee(route('doors.lock-mode', $door), false);
    }
}
