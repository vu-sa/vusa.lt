<?php

namespace Database\Factories;

use App\Models\Duty;
use App\Models\ResponsibilityExemption;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ResponsibilityExemption> */
class ResponsibilityExemptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'duty_id' => Duty::factory(),
            'role_id' => Role::factory(),
        ];
    }
}
