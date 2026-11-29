<?php

namespace Database\Factories;

use App\Models\Card;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uid' => strtoupper(substr(sha1(fake()->unique()->uuid()), 0, 8)),
            'holder_name' => fake()->name(),
            'is_active' => true,
        ];
    }
}
