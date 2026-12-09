<?php

use App\Rules\FullPersonName;
use Illuminate\Support\Facades\Validator;

test('a full person name has at least two words with at least two letters per word', function (string $name, bool $valid): void {
    $validator = Validator::make(['name' => $name], ['name' => [new FullPersonName]]);

    expect($validator->passes())->toBe($valid);

    if (! $valid) {
        expect($validator->errors()->first('name'))->toBe(__('agenda_templates.validation.full_person_name'));
    }
})->with([
    'Lithuanian letters and a hyphen' => ['Žydrūnė Šimkūnaitė-Ąžuolienė', true],
    'apostrophe' => ['Anne O’Neill', true],
    'only one word' => ['Jonaitis', false],
    'initial with punctuation' => ['J. Jonaitis', false],
    'bare initial' => ['J Jonaitis', false],
    'digit' => ['Jonas Jonaitis2', false],
    'trailing hyphen' => ['Jonas Jonaitis-', false],
]);
