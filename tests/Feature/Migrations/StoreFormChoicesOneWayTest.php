<?php

use App\Enums\FormOptionSource;
use App\Models\FormField;
use App\Models\Institution;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

pest()->use(RefreshDatabase::class);

test('converts plain-text choices and old model sources, then drops the old columns', function (): void {
    $migration = require database_path('migrations/2026_12_28_100000_store_form_choices_one_way.php');
    $migration->down();

    $current = [['value' => 1, 'label' => ['lt' => 'Pirmas', 'en' => 'First']]];
    $fields = FormField::factory()->count(5)->create(['type' => 'enum', 'use_model_options' => true]);
    $store = fn (int $index, array $values) => DB::table('form_fields')->where('id', $fields[$index]->id)
        ->update([...$values, 'updated_at' => '2025-01-02 03:04:05']);
    $store(0, ['options' => json_encode(['Mėlyna', 0, null])]);
    $store(1, ['options' => json_encode([['value' => 'a', 'label' => 'Viena'], ['value' => 'b'], ['value' => 'c', 'label' => ['lt' => 'Trys']], ['value' => 4, 'label' => ['lt' => 4, 'en' => 4]]])]);
    $store(2, ['options' => json_encode($current)]);
    $store(3, ['options_model' => Tenant::class]);
    $store(4, ['options_model' => Tenant::class, 'option_source' => 'institution']);
    $institution = FormField::factory()->create(['type' => 'enum', 'use_model_options' => true]);
    DB::table('form_fields')->where('id', $institution->id)->update(['options_model' => Institution::class]);

    $migration->up();

    $same = fn (string|int|null $text): array => ['lt' => $text, 'en' => $text];
    expect($fields[0]->refresh()->options)->toBe([
        ['value' => 'Mėlyna', 'label' => $same('Mėlyna')], ['value' => 0, 'label' => $same('0')], ['value' => null, 'label' => $same(null)],
    ])->and($fields[1]->refresh()->options)->toBe([
        ['value' => 'a', 'label' => $same('Viena')], ['value' => 'b', 'label' => $same('b')], ['value' => 'c', 'label' => ['lt' => 'Trys', 'en' => null]], ['value' => 4, 'label' => $same('4')],
    ])->and($fields[2]->refresh()->options)->toBe($current)
        ->and($fields[3]->refresh()->option_source)->toBe(FormOptionSource::Tenant)
        ->and($fields[4]->refresh()->option_source)->toBe(FormOptionSource::Institution)
        ->and($institution->refresh()->option_source)->toBe(FormOptionSource::Institution)
        ->and($fields->pluck('updated_at')->map->toDateTimeString()->unique()->all())->toBe(['2025-01-02 03:04:05'])
        ->and(Schema::hasColumns('form_fields', ['options_model']))->toBeFalse()
        ->and(Schema::hasColumns('form_fields', ['options_model_field']))->toBeFalse();
});
