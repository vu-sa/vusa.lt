<?php

use App\Models\Form;
use App\Models\FormField;
use App\Models\Tenant;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\ContentResolution\ResolutionContext;
use App\Settings\FormSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

test('form blocks resolve only live published non-special forms', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $open = Form::factory()->for($tenant)->published()->create(['path' => []]);
    $scheduled = Form::factory()->for($tenant)->unpublished()->create();
    $trashed = Form::factory()->for($tenant)->published()->create();
    $trashed->delete();
    $special = Form::factory()->for($tenant)->published()->create();
    $settings = app(FormSettings::class);
    $settings->student_rep_registration_form_id = $special->id;
    $settings->save();
    $closed = Form::factory()->for($tenant)->published()->create([
        'close_time' => now()->subMinute(),
        'name' => ['lt' => 'Anketa', 'en' => 'Survey'],
        'closed_message' => ['lt' => 'Ačiū', 'en' => 'Thank you'],
    ]);
    FormField::factory()->for($closed)->create();

    $context = new ResolutionContext($tenant, 'en', $tenant->subdomain());
    $resolver = app(ContentPartResolver::class);
    $resolve = fn (string $id) => $resolver->resolveOne('form', [], ['formId' => $id], $context);

    expect($resolve($open->id))->toMatchArray(['type' => 'form', 'status' => 'open'])
        ->and($resolve($open->id)['form']['id'])->toBe($open->id)
        ->and($resolve($closed->id))->toBe([
            'type' => 'form',
            'status' => 'closed',
            'form' => ['name' => 'Survey', 'closed_message' => 'Thank you'],
        ]);

    foreach ([$scheduled->id, $trashed->id, $special->id, (string) Str::ulid()] as $id) {
        expect($resolve($id))->toBe(['type' => 'form', 'status' => 'unavailable', 'form' => null]);
    }
});

test('changes to a form or field clear resolved content', function (string $change): void {
    $tenant = Tenant::query()->firstOrFail();
    $form = Form::factory()->for($tenant)->published()->create();
    $field = FormField::factory()->for($form)->create();
    if ($change === 'restore form') {
        $form->delete();
    }
    $cache = Cache::tags([ContentPartResolver::CACHE_TAG]);
    $cache->put('cached-form-block', 'stale');

    match ($change) {
        'save form' => $form->update(['name' => ['lt' => 'Pakeista']]),
        'delete form' => $form->delete(),
        'restore form' => $form->restore(),
        'save field' => $field->update(['label' => ['lt' => 'Pakeista']]),
        'delete field' => $field->delete(),
    };

    expect(Cache::tags([ContentPartResolver::CACHE_TAG])->get('cached-form-block'))->toBeNull();
})->with(['save form', 'delete form', 'restore form', 'save field', 'delete field']);
