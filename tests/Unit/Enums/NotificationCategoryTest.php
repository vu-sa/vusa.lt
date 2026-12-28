<?php

use App\Enums\NotificationCategory;

/** Emails and the app draw the same category, so PHP may not drift from the frontend's families. */
test('a category has the colour family of its record type', function (NotificationCategory $category): void {
    $source = file_get_contents(dirname(__DIR__, 3).'/resources/js/Constants/entityTypes.ts');
    preg_match("/\[ModelEnum\.{$category->modelEnumKey()}\]: entry\((?:(?!entry\().)*?FAMILY\.(\w+)/s", $source, $type);
    preg_match("/^  {$type[1]}: (\d),$/m", $source, $family);

    expect($category->color())->toBe("cat-{$family[1]}")
        ->and($category->colorHex())->not->toBe(NotificationCategory::System->colorHex());
})->with(array_filter(NotificationCategory::cases(), fn (NotificationCategory $category): bool => $category !== NotificationCategory::System));
