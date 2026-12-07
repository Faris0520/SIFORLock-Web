<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_default_users_without_factories(): void
    {
        $this->seed(DatabaseSeeder::class);

        $faris = User::query()->where('email', 'faris@siforlock.test')->first();
        $dosen = User::query()->where('email', 'dosen@siforlock.test')->first();

        $this->assertNotNull($faris);
        $this->assertSame('Faris', $faris->name);
        $this->assertNotNull($faris->email_verified_at);
        $this->assertTrue(Hash::check('password', $faris->password));

        $this->assertNotNull($dosen);
        $this->assertSame('Dosen', $dosen->name);
        $this->assertNotNull($dosen->email_verified_at);
        $this->assertTrue(Hash::check('password', $dosen->password));
    }

    public function test_database_seeder_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 2);
    }
}
