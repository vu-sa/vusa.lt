<?php

namespace Database\Factories;

use App\Models\AdventDoor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AdventDoor> */
class AdventDoorFactory extends Factory
{
    protected $model = AdventDoor::class;

    public function definition(): array
    {
        return [
            'year' => 2026,
            'user_id' => User::factory(),
            'day' => fake()->numberBetween(1, 24),
            'opened_at' => now(),
        ];
    }
}
