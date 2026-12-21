<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Door;
use App\Models\RemoteUnlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_active_and_total_card_counts(): void
    {
        Card::factory()->create(['is_active' => true]);
        Card::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Aktif: 1')
            ->assertSee('Total: 2');
    }

    public function test_mobile_navigation_gets_one_column_per_link_from_an_inline_style(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        preg_match('/<nav aria-label="Navigasi mobile".*?<\/nav>/s', $html, $nav);

        $this->assertSame(5, substr_count($nav[0], 'aria-hidden="true"'));
        $this->assertStringContainsString('grid-template-columns: repeat(5, minmax(0, 1fr))', $nav[0]);
        $this->assertStringNotContainsString('grid-cols-5', $nav[0]);
    }

    public function test_offers_an_open_button_only_for_doors_that_can_be_opened(): void
    {
        $online = Door::factory()->create(['name' => 'Ruang Dosen']);
        Door::factory()->create(['name' => 'Ruang Rapat']);
        Door::factory()->create(['name' => 'Gudang', 'is_active' => false]);
        $this->postJson("/api/v1/doors/{$online->slug}/heartbeat")->assertOk();

        $html = $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('ESP32 offline. Tombol aktif lagi saat perangkat terhubung.')
            ->assertSeeText('Pintu nonaktif. Aktifkan lewat halaman Pintu.')
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<button[^>]*aria-label="Buka pintu Ruang Dosen"[^>]*\sdisabled/s', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Buka pintu Ruang Rapat"[^>]*\sdisabled/s', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Buka pintu Gudang"[^>]*\sdisabled/s', $html);
    }

    public function test_shows_an_empty_state_with_a_link_to_add_a_door_when_there_are_none(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Belum ada pintu.')
            ->assertSee(route('doors.create'))
            ->assertDontSee('confirm-open-dialog');
    }

    public function test_shows_the_last_command_sent_from_the_dashboard(): void
    {
        $user = User::factory()->create(['name' => 'Faris']);
        $door = Door::factory()->create();
        RemoteUnlock::factory()->delivered()->for($door)->for($user)->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('oleh Faris, terkirim ke ESP32.');
    }

    public function test_tells_that_no_command_has_been_sent_yet(): void
    {
        Door::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Belum ada perintah buka dari dashboard.');
    }
}
