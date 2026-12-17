<?php

namespace Database\Factories;

use App\Enums\CalendarHeroStyleEnum;
use App\Models\Calendar;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class CalendarFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Calendar::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'title' => ['lt' => fake()->sentence, 'en' => fake()->sentence],
            'permalink' => ['lt' => 'event-'.Str::uuid(), 'en' => 'event-'.Str::uuid()],
            'description' => ['lt' => fake()->paragraph, 'en' => fake()->paragraph],
            'location' => ['lt' => fake()->city, 'en' => fake()->city],
            'organizer' => ['lt' => fake()->name, 'en' => fake()->name],
            'date' => fn () => fake()->dateTimeBetween('-1 years', '+1 years'),
            'end_date' => function (array $attributes) {
                if ($attributes['date'] === null) {
                    return null;
                }

                $start = Carbon::parse($attributes['date']);

                return fake()->dateTimeBetween($start->copy()->addHour(), $start->copy()->addDays(3));
            },
            'cto_url' => ['lt' => fake()->url, 'en' => fake()->url],
            'is_international' => fake()->boolean,
            'is_draft' => fake()->boolean,
            'is_all_day' => fake()->boolean,
            'hero_style' => fake()->randomElement(CalendarHeroStyleEnum::cases()),
            'tenant_id' => Tenant::factory(),
            'is_remote' => false,
        ];
    }

    /**
     * A remote event: no address.
     */
    public function remote(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_remote' => true,
        ]);
    }
}
