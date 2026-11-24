<?php

namespace Database\Factories;

use App\Models\TreeOrnament;
use App\Models\TreeOrnamentHeart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TreeOrnamentHeart> */
class TreeOrnamentHeartFactory extends Factory
{
    protected $model = TreeOrnamentHeart::class;

    public function definition(): array
    {
        return [
            'tree_ornament_id' => TreeOrnament::factory(),
            'user_id' => User::factory(),
        ];
    }
}
