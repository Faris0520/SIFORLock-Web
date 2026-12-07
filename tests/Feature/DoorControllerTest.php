<?php

namespace Tests\Feature;

use App\Models\Door;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoorControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_door_with_a_lowercase_slug(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('doors.store'), [
                'name' => 'Ruang Dosen',
                'slug' => 'Pintu-1',
                'location' => 'Lantai 2',
                'unlock_seconds' => 5,
                'is_active' => '1',
            ])
            ->assertRedirect(route('doors.index'));

        $this->assertDatabaseHas('doors', [
            'name' => 'Ruang Dosen',
            'slug' => 'pintu-1',
            'unlock_seconds' => 5,
        ]);
    }

    public function test_updating_a_door_does_not_change_its_slug(): void
    {
        $door = Door::factory()->create([
            'slug' => 'pintu-1',
            'name' => 'Lama',
        ]);

        $this->actingAs(User::factory()->create())
            ->put(route('doors.update', $door), [
                'name' => 'Baru',
                'slug' => 'pintu-9',
                'location' => '',
                'unlock_seconds' => 8,
                'is_active' => '1',
            ])
            ->assertRedirect(route('doors.index'));

        $door->refresh();

        $this->assertSame('pintu-1', $door->slug);
        $this->assertSame('Baru', $door->name);
        $this->assertSame(8, $door->unlock_seconds);
    }

    public function test_invalid_slug_shows_the_format_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('doors.create'))
            ->post(route('doors.store'), [
                'name' => 'Ruang Dosen',
                'slug' => 'Pintu 1',
                'unlock_seconds' => 5,
                'is_active' => '1',
            ])
            ->assertRedirect(route('doors.create'))
            ->assertSessionHasErrors([
                'slug' => 'Slug hanya huruf kecil, angka, dan tanda hubung.',
            ]);
    }

    public function test_door_name_is_escaped_on_the_list(): void
    {
        Door::factory()->create([
            'name' => '<script>alert(1)</script>',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('doors.index'))
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_door_sync_state_is_marked_on_the_list(): void
    {
        Door::factory()->create([
            'name' => 'Awal',
            'last_sync_at' => null,
        ]);
        Door::factory()->create([
            'name' => 'Baru',
            'last_sync_at' => now()->subHour(),
        ]);
        Door::factory()->create([
            'name' => 'Lama',
            'last_sync_at' => now()->subHours(49),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('doors.index'))
            ->assertOk()
            ->assertSeeInOrder(['Awal', 'Bermasalah', 'Baru', 'Sinkron', 'Lama', 'Bermasalah']);
    }
}
