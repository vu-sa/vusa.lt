<?php

namespace Database\Factories;

use App\Models\SeasonUnlock;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SeasonUnlock> */
class SeasonUnlockFactory extends Factory
{
    protected $model = SeasonUnlock::class;

    public function definition(): array
    {
        return [
            'year' => 2026,
            'user_id' => User::factory(),
            'tier' => SeasonUnlock::PERSONAL,
            'tenant_id' => null,
            'unlocked_at' => now(),
        ];
    }
}
