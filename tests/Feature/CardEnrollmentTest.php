<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Door;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_enroll_flow_from_web_and_esp32(): void
    {
        $user = User::factory()->create();
        $door = Door::factory()->create(['slug' => 'pintu-1', 'name' => 'Pintu Lab']);

        // Awalnya tidak dalam mode enroll
        $this->getJson('/api/v1/doors/pintu-1/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => false]);

        // Admin menekan tombol Scan kartu di web
        $this->actingAs($user)
            ->postJson(route('cards.enroll.start'), ['door_id' => $door->id])
            ->assertOk()
            ->assertJson([
                'status' => 'waiting',
                'door_id' => $door->id,
                'door_name' => 'Pintu Lab',
            ]);

        // ESP32 mengecek status enroll -> aktif
        $this->getJson('/api/v1/doors/pintu-1/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => true]);

        // ESP32 mengirim UID kartu yang ditempel
        $this->postJson('/api/v1/doors/pintu-1/enroll', [
            'uid' => 'a1:b2:c3:d4',
        ])
            ->assertOk()
            ->assertExactJson([
                'captured' => true,
                'uid' => 'A1B2C3D4',
            ]);

        // Mode enroll selesai di sisi ESP32
        $this->getJson('/api/v1/doors/pintu-1/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => false]);

        // Browser polling status -> mendapat UID kartu baru
        $this->actingAs($user)
            ->getJson(route('cards.enroll.status', ['door_id' => $door->id]))
            ->assertOk()
            ->assertExactJson([
                'status' => 'captured',
                'uid' => 'A1B2C3D4',
                'already_exists' => false,
                'existing_holder' => null,
            ]);
    }

    public function test_reports_already_exists_when_tapped_card_is_registered(): void
    {
        $user = User::factory()->create();
        $door = Door::factory()->create(['slug' => 'pintu-1']);
        Card::factory()->create([
            'uid' => 'A1B2C3D4',
            'holder_name' => 'Budi',
        ]);

        $this->actingAs($user)
            ->postJson(route('cards.enroll.start'), ['door_id' => $door->id])
            ->assertOk();

        $this->postJson('/api/v1/doors/pintu-1/enroll', ['uid' => 'A1B2C3D4'])
            ->assertOk();

        $this->actingAs($user)
            ->getJson(route('cards.enroll.status', ['door_id' => $door->id]))
            ->assertOk()
            ->assertExactJson([
                'status' => 'captured',
                'uid' => 'A1B2C3D4',
                'already_exists' => true,
                'existing_holder' => 'Budi',
            ]);
    }

    public function test_rejects_enroll_submission_when_door_is_not_waiting(): void
    {
        Door::factory()->create(['slug' => 'pintu-1']);

        $this->postJson('/api/v1/doors/pintu-1/enroll', ['uid' => 'A1B2C3D4'])
            ->assertStatus(409)
            ->assertJson(['captured' => false]);
    }

    public function test_captures_uid_via_logs_endpoint_as_fallback_when_waiting(): void
    {
        $user = User::factory()->create();
        $door = Door::factory()->create(['slug' => 'pintu-1']);

        $this->actingAs($user)
            ->postJson(route('cards.enroll.start'), ['door_id' => $door->id])
            ->assertOk();

        $this->postJson('/api/v1/doors/pintu-1/logs', [
            'logs' => [
                ['uid' => 'DEADBEEF', 'granted' => false, 'reason' => 'unknown_card'],
            ],
        ])
            ->assertOk()
            ->assertExactJson(['accepted' => 1]);

        $this->actingAs($user)
            ->getJson(route('cards.enroll.status', ['door_id' => $door->id]))
            ->assertOk()
            ->assertJson([
                'status' => 'captured',
                'uid' => 'DEADBEEF',
                'already_exists' => false,
            ]);
    }

    public function test_cancel_resets_enrollment_to_idle(): void
    {
        $user = User::factory()->create();
        $door = Door::factory()->create(['slug' => 'pintu-1']);

        $this->actingAs($user)
            ->postJson(route('cards.enroll.start'), ['door_id' => $door->id])
            ->assertOk();

        $this->actingAs($user)
            ->deleteJson(route('cards.enroll.cancel'), ['door_id' => $door->id])
            ->assertOk()
            ->assertExactJson(['status' => 'idle']);

        $this->getJson('/api/v1/doors/pintu-1/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => false]);
    }

    public function test_opening_create_card_page_auto_starts_enrollment_on_all_doors(): void
    {
        $user = User::factory()->create();
        $doorA = Door::factory()->create(['slug' => 'pintu-a', 'name' => 'Pintu A']);
        $doorB = Door::factory()->create(['slug' => 'pintu-b', 'name' => 'Pintu B']);

        $this->actingAs($user)
            ->get(route('cards.create'))
            ->assertOk();

        $this->getJson('/api/v1/doors/pintu-a/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => true]);

        $this->getJson('/api/v1/doors/pintu-b/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => true]);

        // Kartu ditempelkan di pintu-b
        $this->postJson('/api/v1/doors/pintu-b/enroll', ['uid' => '11:22:33:44'])
            ->assertOk()
            ->assertExactJson([
                'captured' => true,
                'uid' => '11223344',
            ]);

        // Status tanpa door_id mengembalikan UID & pintu asal, serta membatalkan pintu lain
        $this->actingAs($user)
            ->getJson(route('cards.enroll.status'))
            ->assertOk()
            ->assertExactJson([
                'status' => 'captured',
                'uid' => '11223344',
                'door_id' => $doorB->id,
                'door_name' => 'Pintu B',
                'already_exists' => false,
                'existing_holder' => null,
            ]);

        $this->getJson('/api/v1/doors/pintu-a/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => false]);

        $this->assertNotNull($doorA);
    }

    public function test_start_and_cancel_without_door_id_targets_all_doors(): void
    {
        $user = User::factory()->create();
        Door::factory()->create(['slug' => 'pintu-1']);
        Door::factory()->create(['slug' => 'pintu-2']);

        $this->actingAs($user)
            ->postJson(route('cards.enroll.start'), ['door_id' => null])
            ->assertOk()
            ->assertJson([
                'status' => 'waiting',
                'door_id' => null,
                'door_name' => 'semua reader',
            ]);

        $this->getJson('/api/v1/doors/pintu-1/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => true]);

        $this->getJson('/api/v1/doors/pintu-2/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => true]);

        $this->actingAs($user)
            ->deleteJson(route('cards.enroll.cancel'), ['door_id' => null])
            ->assertOk()
            ->assertExactJson(['status' => 'idle']);

        $this->getJson('/api/v1/doors/pintu-1/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => false]);

        $this->getJson('/api/v1/doors/pintu-2/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => false]);
    }

    public function test_storing_card_clears_active_enrollment_state(): void
    {
        $user = User::factory()->create();
        $door = Door::factory()->create(['slug' => 'pintu-1']);

        $this->actingAs($user)
            ->get(route('cards.create'))
            ->assertOk();

        $this->getJson('/api/v1/doors/pintu-1/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => true]);

        $this->actingAs($user)
            ->post(route('cards.store'), [
                'uid' => 'AABBCCDD',
                'holder_name' => 'Ani',
                'is_active' => '1',
                'door_ids' => [$door->id],
            ])
            ->assertRedirect(route('cards.index'));

        $this->getJson('/api/v1/doors/pintu-1/enroll')
            ->assertOk()
            ->assertExactJson(['enrolling' => false]);
    }
}
