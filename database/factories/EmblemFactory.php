<?php

namespace Database\Factories;

use App\Models\Emblem;
use Database\Factories\Concerns\HasTranslatableFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Emblem> */
class EmblemFactory extends Factory
{
    use HasTranslatableFactory;

    protected $model = Emblem::class;

    public function definition(): array
    {
        return [
            'alias' => Str::lower((string) Str::ulid()),
            'name' => $this->translatable(),
            'description' => $this->translatable(),
            'hung_line' => null,
        ];
    }
}
