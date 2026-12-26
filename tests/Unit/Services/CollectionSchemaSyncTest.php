<?php

use App\Services\Typesense\CollectionSchemaSync;

test('compares server-populated schemas without changing a newly created collection', function (): void {
    $configured = ['fields' => [
        ['name' => 'id', 'type' => 'string'],
        ['name' => 'count', 'type' => 'int32'],
        ['name' => 'flags', 'type' => 'bool[]'],
        ['name' => 'cached_count', 'type' => 'int32', 'index' => false, 'optional' => true],
        ['name' => 'contacts', 'type' => 'object[]', 'optional' => true],
    ]];
    $live = ['default_sorting_field' => '', 'fields' => [
        ['name' => 'count', 'type' => 'int32', 'sort' => true, 'facet' => false, 'index' => true],
        ['name' => 'flags', 'type' => 'bool[]', 'sort' => false, 'locale' => '', 'stem' => false],
        ['name' => 'cached_count', 'type' => 'int32', 'index' => false, 'optional' => true, 'sort' => false, 'store' => true],
        ['name' => 'contacts', 'type' => 'object[]', 'optional' => true],
        ['name' => 'contacts.address', 'type' => 'string[]', 'optional' => true],
    ]];

    expect((new CollectionSchemaSync)->plan($configured, $live)->isUnchanged())->toBeTrue();
});

test('detects an attribute reset alongside added and removed fields', function (): void {
    $configured = ['fields' => [
        ['name' => 'title', 'type' => 'string'],
        ['name' => 'body', 'type' => 'string'],
    ]];
    $live = ['fields' => [
        ['name' => 'title', 'type' => 'string', 'facet' => true, 'sort' => true, 'locale' => 'lt'],
        ['name' => 'old', 'type' => 'string'],
    ]];

    $plan = (new CollectionSchemaSync)->plan($configured, $live);

    expect($plan->changed)->toBe(['title' => ['name' => 'title', 'type' => 'string']])
        ->and(array_keys($plan->added))->toBe(['body'])
        ->and(array_keys($plan->removed))->toBe(['old']);
});

test('recreates when an attribute on the default sorting field changes', function (): void {
    $configured = ['default_sorting_field' => 'count', 'fields' => [['name' => 'count', 'type' => 'int32', 'facet' => true]]];
    $live = ['default_sorting_field' => 'count', 'fields' => [['name' => 'count', 'type' => 'int32']]];

    expect((new CollectionSchemaSync)->plan($configured, $live)->recreateReason)
        ->toBe('default sorting field count cannot be dropped');
});
