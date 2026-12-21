<?php

namespace Database\Factories;

use App\Models\Door;
use App\Models\RemoteUnlock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RemoteUnlock>
 */
class RemoteUnlockFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'door_id' => Door::factory(),
            'user_id' => User::factory(),
            'requested_at' => now(),
            'delivered_at' => null,
        ];
    }

    public function delivered(): static
    {
        return $this->state(fn (): array => ['delivered_at' => now()]);
    }
}
