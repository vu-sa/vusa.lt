<?php

namespace Database\Factories;

use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AgendaItemHandoff> */
class AgendaItemHandoffFactory extends Factory
{
    public function definition(): array
    {
        return [
            'origin_item_id' => AgendaItem::factory()->for(Meeting::factory()),
            'institution_id' => Institution::factory(),
        ];
    }
}
