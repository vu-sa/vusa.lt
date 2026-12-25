<?php

use App\Casts\DateOnly;
use App\Casts\StudyLanguages;
use App\Enums\DegreeEnum;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;

return [
    /*
     * Custom casts model:typer cannot infer; without a mapping they are typed as `unknown`,
     * and a cast with arguments (`AsEnumCollection::of()`) crashes the command.
     * DateOnly serialises to a `Y-m-d` string.
     */
    'custom_mappings' => [
        DateOnly::class => 'string',
        StudyLanguages::class => 'string[]',
        AsEnumCollection::of(DegreeEnum::class) => 'string[]',
    ],
];
