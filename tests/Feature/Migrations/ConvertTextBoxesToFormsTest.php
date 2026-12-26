<?php

use App\Models\Content;
use App\Models\ContentPart;
use App\Models\Form;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\ContentResolution\ResolutionContext;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

// Transitional(text-box): remove when no text-box parts remain and production has run this migration.
function textBoxConversionMigration(): Migration
{
    return require database_path('migrations/2026_12_26_150002_convert_text_boxes_to_forms.php');
}

function insertLegacyTextBox(int $contentId, array $options = []): int
{
    return DB::table('content_parts')->insertGetId([
        'content_id' => $contentId,
        'type' => 'text-box',
        'json_content' => '{}',
        'options' => json_encode($options, JSON_THROW_ON_ERROR),
        'order' => 7,
        'created_at' => '2024-12-01 10:00:00',
        'updated_at' => '2024-12-02 12:00:00',
    ]);
}

function insertLegacyTextBoxAnswer(int $boxId, string $text, ?string $userId = null): void
{
    DB::table('text_box_submissions')->insert([
        'id' => strtolower((string) Str::ulid()),
        'content_part_id' => $boxId,
        'text' => $text,
        'user_id' => $userId,
        'ip_address' => '192.0.2.1',
        'created_at' => '2024-12-03 14:00:00',
        'updated_at' => '2024-12-04 16:00:00',
    ]);
}

function formIdForConvertedBox(int $boxId): string
{
    $options = DB::table('content_parts')->where('id', $boxId)->value('options');

    return json_decode($options, true, flags: JSON_THROW_ON_ERROR)['formId'];
}

test('converts a one-way language pair in place and preserves every answer and its dates', function (): void {
    $tenant = Tenant::factory()->create();
    $lt = Page::factory()->for($tenant)->create(['lang' => 'lt']);
    $en = Page::factory()->for($tenant)->create(['lang' => 'en', 'other_lang_id' => $lt->id]);
    $ltBox = insertLegacyTextBox($lt->content_id, [
        'title' => ['lt' => 'Tvarumas', 'en' => 'Outdated question'],
        'placeholder' => ['lt' => 'Tavo idėja'],
        'width' => 'content',
        'verticalSpacing' => 'compact',
        'presentation' => 'plain',
    ]);
    $enBox = insertLegacyTextBox($en->content_id, [
        'title' => ['lt' => 'Sustainability', 'en' => ''],
        'placeholder' => ['lt' => 'Your idea'],
    ]);
    $user = User::factory()->create();
    $longAnswer = str_repeat('ž', 5500);
    insertLegacyTextBoxAnswer($ltBox, $longAnswer, $user->id);
    insertLegacyTextBoxAnswer($enBox, 'A guest answer');
    $formCount = DB::table('forms')->count();
    $registrationCount = DB::table('registrations')->count();
    $responseCount = DB::table('field_responses')->count();

    textBoxConversionMigration()->up();

    $formId = formIdForConvertedBox($ltBox);
    expect(Str::isUlid($formId))->toBeTrue()
        ->and($formId)->toBe(strtolower($formId))
        ->and(formIdForConvertedBox($enBox))->toBe($formId);

    foreach ([[$ltBox, $lt, ['width' => 'content', 'verticalSpacing' => 'compact', 'presentation' => 'plain']], [$enBox, $en, []]] as [$boxId, $page, $layout]) {
        $part = DB::table('content_parts')->find($boxId);
        expect($part->type)->toBe('form')
            ->and((int) $part->content_id)->toBe($page->content_id)
            ->and((int) $part->order)->toBe(7)
            ->and($part->json_content)->toBe('{}')
            ->and(json_decode($part->options, true, flags: JSON_THROW_ON_ERROR))->toBe(['formId' => $formId] + $layout)
            ->and($part->created_at)->toBe('2024-12-01 10:00:00')
            ->and($part->updated_at)->toBe('2024-12-02 12:00:00');
    }

    $form = Form::findOrFail($formId);
    $field = $form->formFields->sole();
    expect($form->getTranslations('name'))->toBe(['lt' => 'Tvarumas', 'en' => 'Sustainability'])
        ->and($form->tenant_id)->toBe($tenant->id)
        ->and($form->getRawOriginal('path'))->toBeNull()
        ->and($form->publish_time)->toBeNull()
        ->and($form->close_time)->toBeNull()
        ->and($form->is_anonymous)->toBeFalse()
        ->and($field->getTranslations('label'))->toBe($form->getTranslations('name'))
        ->and($field->getTranslations('placeholder'))->toBe(['lt' => 'Tavo idėja', 'en' => 'Your idea'])
        ->and($field->type)->toBe('string')
        ->and($field->subtype)->toBe('textarea')
        ->and($field->is_required)->toBeTrue()
        ->and($field->order)->toBe(1);

    $answers = DB::table('registrations')
        ->join('field_responses', 'field_responses.registration_id', '=', 'registrations.id')
        ->where('registrations.form_id', $formId)
        ->get(['registrations.*', 'field_responses.response', 'field_responses.form_field_id',
            'field_responses.created_at AS answered_at', 'field_responses.updated_at AS answer_updated_at']);
    expect($answers)->toHaveCount(2);
    foreach ($answers as $answer) {
        expect(json_decode($answer->response, true, flags: JSON_THROW_ON_ERROR))->toBe([
            'value' => $answer->user_id === null ? 'A guest answer' : $longAnswer,
        ])->and((int) $answer->form_field_id)->toBe($field->id)
            ->and($answer->created_at)->toBe('2024-12-03 14:00:00')
            ->and($answer->updated_at)->toBe('2024-12-04 16:00:00')
            ->and($answer->answered_at)->toBe($answer->created_at)
            ->and($answer->answer_updated_at)->toBe($answer->updated_at);
    }
    expect($answers->pluck('user_id')->all())->toEqualCanonicalizing([$user->id, null])
        ->and(DB::table('text_box_submissions')->count())->toBe(2);

    $resolved = app(ContentPartResolver::class)->resolveAll(
        [ContentPart::findOrFail($enBox)],
        new ResolutionContext($tenant, 'en', $tenant->alias),
    );
    expect($resolved[$enBox]['status'])->toBe('open')
        ->and($resolved[$enBox]['form']['name'])->toBe('Sustainability')
        ->and($resolved[$enBox]['form']['form_fields'][0]['placeholder'])->toBe('Your idea');

    textBoxConversionMigration()->up();
    expect(DB::table('forms')->count())->toBe($formCount + 1)
        ->and(DB::table('registrations')->count())->toBe($registrationCount + 2)
        ->and(DB::table('field_responses')->count())->toBe($responseCount + 2);
});

test('converts standalone and trashed owners and keeps multiple boxes separate', function (): void {
    $tenant = Tenant::factory()->create();
    $page = Page::factory()->for($tenant)->create(['title' => 'Fallback title']);
    $news = News::factory()->for($tenant)->create();
    $trashedNews = News::factory()->for($tenant)->create(['deleted_at' => now()]);
    $trashed = Page::factory()->for($tenant)->create(['deleted_at' => now()]);
    $multi = Page::factory()->for($tenant)->create(['lang' => 'lt']);
    $multiTranslation = Page::factory()->for($tenant)->create(['lang' => 'en', 'other_lang_id' => $multi->id]);
    $homepage = Content::factory()->create();
    DB::table('tenant_homepage_contents')->insert([
        'tenant_id' => $tenant->id,
        'locale' => 'lt',
        'content_id' => $homepage->id,
    ]);
    $pageBox = insertLegacyTextBox($page->content_id, ['title' => ['lt' => '  ', 'en' => '']]);
    $homeBox = insertLegacyTextBox($homepage->id);
    $boxes = [
        $pageBox, $homeBox, insertLegacyTextBox($news->content_id), insertLegacyTextBox($trashedNews->content_id),
        insertLegacyTextBox($trashed->content_id), insertLegacyTextBox($multi->content_id),
        insertLegacyTextBox($multi->content_id), insertLegacyTextBox($multiTranslation->content_id),
    ];

    textBoxConversionMigration()->up();

    $formIds = array_map(formIdForConvertedBox(...), $boxes);
    expect(array_unique($formIds))->toHaveCount(count($boxes))
        ->and(Form::query()->whereKey($formIds)->pluck('tenant_id')->unique()->all())->toBe([$tenant->id])
        ->and(Form::findOrFail(formIdForConvertedBox($pageBox))->getTranslation('name', 'lt'))->toBe('Fallback title')
        ->and(Form::findOrFail(formIdForConvertedBox($homeBox))->getTranslation('name', 'lt'))->toBe($tenant->fullname);
});

test('applies closure and keeps a closed box separate from its open translation', function (): void {
    $this->travelTo(now()->startOfSecond());
    $tenant = Tenant::factory()->create();
    $lt = News::factory()->for($tenant)->create(['lang' => 'lt']);
    $en = News::factory()->for($tenant)->create(['lang' => 'en', 'other_lang_id' => $lt->id]);
    $closed = insertLegacyTextBox($lt->content_id, [
        'title' => ['lt' => 'Klausimas', 'en' => 'Question'],
        'isClosed' => true,
        'closedMessage' => ['lt' => 'Ačiū', 'en' => 'Thank you'],
    ]);
    $open = insertLegacyTextBox($en->content_id);

    textBoxConversionMigration()->up();

    $form = Form::findOrFail(formIdForConvertedBox($closed));
    expect($form->close_time->equalTo(now()))->toBeTrue()
        ->and($form->getTranslations('closed_message'))->toBe(['lt' => 'Ačiū', 'en' => 'Thank you'])
        ->and(formIdForConvertedBox($open))->not->toBe($form->id)
        ->and(Form::findOrFail(formIdForConvertedBox($open))->close_time)->toBeNull();

    $resolved = app(ContentPartResolver::class)->resolveAll(
        [ContentPart::findOrFail($closed)],
        new ResolutionContext($tenant, 'lt', $tenant->alias),
    );
    expect($resolved[$closed])->toBe([
        'type' => 'form',
        'status' => 'closed',
        'form' => ['name' => 'Klausimas', 'closed_message' => 'Ačiū'],
    ]);
});

test('refuses to migrate an ownerless box with answers', function (): void {
    $content = Content::factory()->create();
    $box = insertLegacyTextBox($content->id);
    insertLegacyTextBoxAnswer($box, 'An answer without a content owner');
    $formCount = DB::table('forms')->count();

    expect(fn () => textBoxConversionMigration()->up())->toThrow(RuntimeException::class, 'has no owner');

    expect(DB::table('forms')->count())->toBe($formCount)
        ->and(DB::table('content_parts')->find($box)->type)->toBe('text-box')
        ->and(DB::table('text_box_submissions')->where('content_part_id', $box)->count())->toBe(1);
});

test('rolls back converted blocks and answers if the overall count differs', function (): void {
    $page = Page::factory()->create();
    $box = insertLegacyTextBox($page->content_id);
    insertLegacyTextBoxAnswer($box, 'An answer to convert');
    $otherBlock = $page->content->parts()->where('type', '!=', 'text-box')->firstOrFail();
    insertLegacyTextBoxAnswer($otherBlock->id, 'A legacy answer on a block whose type changed');
    $counts = fn () => array_map(fn (string $table) => DB::table($table)->count(), ['forms', 'form_fields', 'registrations', 'field_responses']);
    $before = $counts();

    expect(fn () => textBoxConversionMigration()->up())->toThrow(RuntimeException::class, 'Expected 2 text box answers');

    expect($counts())->toBe($before)
        ->and(DB::table('content_parts')->find($box)->type)->toBe('text-box')
        ->and(DB::table('text_box_submissions')->count())->toBe(2);
});

test('does nothing on a database without legacy boxes', function (): void {
    $counts = fn () => array_map(fn (string $table) => DB::table($table)->count(), ['content_parts', 'forms', 'form_fields', 'registrations', 'field_responses']);
    $before = $counts();

    textBoxConversionMigration()->up();

    expect($counts())->toBe($before);
});
