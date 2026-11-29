<?php

namespace Database\Factories;

use App\Models\Door;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Door>
 */
class DoorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Ruang '.fake()->unique()->numerify('##'),
            'slug' => 'pintu-'.fake()->unique()->numerify('###'),
            'location' => 'Lantai 1',
            'unlock_seconds' => 5,
            'is_active' => true,
            'last_sync_at' => null,
        ];
    }
}
