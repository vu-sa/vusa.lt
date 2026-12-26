<?php

namespace Database\Factories;

use App\Models\DailyListMetric;
use App\Services\ListMetricService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyListMetric>
 */
class DailyListMetricFactory extends Factory
{
    protected $model = DailyListMetric::class;

    public function definition(): array
    {
        return [
            'date' => $this->faker->unique()->date(),
            'list' => $this->faker->randomElement(ListMetricService::LISTS),
            'view' => $this->faker->randomElement(ListMetricService::VIEWS),
            'opens' => $this->faker->numberBetween(1, 50),
        ];
    }
}
