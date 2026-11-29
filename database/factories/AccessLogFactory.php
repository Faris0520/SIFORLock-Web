<?php

namespace Database\Factories;

use App\Models\AccessLog;
use App\Models\Door;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessLog>
 */
class AccessLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'door_id' => Door::factory(),
            'card_uid' => strtoupper(substr(sha1(fake()->unique()->uuid()), 0, 8)),
            'granted' => true,
            'reason' => 'ok',
            'accessed_at' => now(),
        ];
    }
}
