<?php

namespace Database\Factories;

use App\Models\Training;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Training> */
class TrainingFactory extends Factory
{
    protected $model = Training::class;

    public function definition(): array
    {
        return [
            'title' => ['lt' => 'Rudens atstovų mokymai', 'en' => 'Autumn training for representatives'],
            'description' => ['lt' => '<p>Mokymų medžiaga.</p>', 'en' => '<p>Training material.</p>'],
            'date' => today()->subMonth(),
            'links' => [],
        ];
    }
}
