<?php

namespace Database\Factories;

use App\Models\TreeOrnament;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TreeOrnament> */
class TreeOrnamentFactory extends Factory
{
    protected $model = TreeOrnament::class;

    public function definition(): array
    {
        return [
            'year' => now()->year,
            'user_id' => User::factory(),
            'kind' => 'bulb',
            'color' => '#c82032',
            'string_length' => 54,
            'x' => 0.5,
            'y' => 0.6,
            'greeting' => null,
            'greeting_hidden_at' => null,
            'hung_at' => now(),
        ];
    }
}
