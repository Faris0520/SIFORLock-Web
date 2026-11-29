<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Faris',
            'email' => 'faris@siforlock.test',
        ]);

        User::factory()->create([
            'name' => 'Dosen',
            'email' => 'dosen@siforlock.test',
        ]);
    }
}
