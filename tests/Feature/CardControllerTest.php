<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Door;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_links_a_card_to_the_selected_door(): void
    {
        $door = Door::factory()->create();
        $other = Door::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('cards.store'), [
                'uid' => 'a1b2c3d4',
                'holder_name' => 'Faris',
                'is_active' => '1',
                'door_ids' => [$door->id],
            ])
            ->assertRedirect(route('cards.index'));

        $card = Card::query()->where('uid', 'A1B2C3D4')->first();

        $this->assertNotNull($card);
        $this->assertTrue($card->doors()->whereKey($door->id)->exists());
        $this->assertFalse($card->doors()->whereKey($other->id)->exists());
    }

    public function test_colon_separated_uid_is_stored_without_separators(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('cards.store'), [
                'uid' => '04:18:C5:82:5F:2B:80',
                'is_active' => '1',
            ])
            ->assertRedirect(route('cards.index'));

        $this->assertDatabaseHas('cards', [
            'uid' => '0418C5825F2B80',
        ]);
    }

    public function test_invalid_uid_shows_the_format_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('cards.create'))
            ->post(route('cards.store'), [
                'uid' => 'bukan-uid',
                'is_active' => '1',
            ])
            ->assertRedirect(route('cards.create'))
            ->assertSessionHasErrors([
                'uid' => 'UID harus 8 atau 14 karakter hex.',
            ]);
    }

    public function test_deleting_a_card_removes_its_door_access(): void
    {
        $door = Door::factory()->create();
        $card = Card::factory()->create();
        $card->doors()->attach($door);

        $this->actingAs(User::factory()->create())
            ->delete(route('cards.destroy', $card))
            ->assertRedirect(route('cards.index'));

        $this->assertDatabaseMissing('cards', ['id' => $card->id]);
        $this->assertDatabaseMissing('door_access', ['card_id' => $card->id]);
    }
}
