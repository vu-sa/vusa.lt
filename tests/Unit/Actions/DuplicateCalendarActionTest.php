<?php

use App\Actions\DuplicateCalendarAction;
use App\Actions\Media\AddImageMedia;
use App\Models\Calendar;
use App\Models\Meeting;
use App\Models\Tag;
use App\Support\Media\ImageConversions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

pest()->use(RefreshDatabase::class);

describe('DuplicateCalendarAction', function (): void {
    test('duplicates calendar with basic properties and localized copy suffixes', function (): void {
        $originalCalendar = Calendar::factory()->create([
            'title' => ['lt' => 'Originalus renginys', 'en' => 'Original event'],
            'description' => ['lt' => 'Aprašymas', 'en' => 'Description'],
            'is_draft' => false,
        ]);

        $duplicatedCalendar = DuplicateCalendarAction::execute($originalCalendar);

        expect($duplicatedCalendar)->toBeInstanceOf(Calendar::class)
            ->and($duplicatedCalendar->id)->not()->toBe($originalCalendar->id)
            ->and($duplicatedCalendar->getTranslation('title', 'lt'))->toBe('Originalus renginys (kopija)')
            ->and($duplicatedCalendar->getTranslation('title', 'en'))->toBe('Original event (copy)')
            ->and($duplicatedCalendar->description)->toBe($originalCalendar->description)
            ->and($duplicatedCalendar->is_draft)->toBeTrue()
            ->and($duplicatedCalendar->exists)->toBeTrue();
    });

    test('handles null title gracefully', function (): void {
        $originalCalendar = Calendar::factory()->create([
            'title' => null,
            'is_draft' => false,
        ]);

        $duplicatedCalendar = DuplicateCalendarAction::execute($originalCalendar);

        expect($duplicatedCalendar->title)->toContain('(kopija)')
            ->and($duplicatedCalendar->is_draft)->toBeTrue();
    });

    test('handles empty title gracefully', function (): void {
        $originalCalendar = Calendar::factory()->create([
            'title' => '',
            'is_draft' => false,
        ]);

        $duplicatedCalendar = DuplicateCalendarAction::execute($originalCalendar);

        expect($duplicatedCalendar->title)->toContain('(kopija)')
            ->and($duplicatedCalendar->is_draft)->toBeTrue();
    });

    test('preserves all non-modified attributes', function (): void {
        $originalCalendar = Calendar::factory()->create([
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
            'description' => ['lt' => 'Test aprašymas', 'en' => 'Test description'],
            'date' => now()->addDays(5),
            'end_date' => now()->addDays(5)->addHours(2),
            'location' => ['lt' => 'Test lokacija', 'en' => 'Test location'],
            'organizer' => ['lt' => 'Test organizatorius', 'en' => 'Test organizer'],
            'cto_url' => ['lt' => 'https://example.lt', 'en' => 'https://example.com'],
            'is_international' => true,
            'is_all_day' => false,
            'is_draft' => false,
        ]);

        $duplicatedCalendar = DuplicateCalendarAction::execute($originalCalendar);

        expect($duplicatedCalendar->description)->toBe($originalCalendar->description)
            ->and($duplicatedCalendar->date->format('Y-m-d H:i'))->toBe($originalCalendar->date->format('Y-m-d H:i'))
            ->and($duplicatedCalendar->end_date->format('Y-m-d H:i'))->toBe($originalCalendar->end_date->format('Y-m-d H:i'))
            ->and($duplicatedCalendar->location)->toBe($originalCalendar->location)
            ->and($duplicatedCalendar->organizer)->toBe($originalCalendar->organizer)
            ->and($duplicatedCalendar->cto_url)->toBe($originalCalendar->cto_url)
            ->and($duplicatedCalendar->is_international)->toBe($originalCalendar->is_international)
            ->and($duplicatedCalendar->is_all_day)->toBe($originalCalendar->is_all_day)
            ->and($duplicatedCalendar->is_draft)->toBeTrue();
    });

    test('copies media files onto the duplicated calendar', function (): void {
        Storage::fake('spatieMediaLibrary');

        $originalCalendar = Calendar::factory()->create([
            'title' => ['lt' => 'Test renginys', 'en' => 'Test event'],
        ]);
        $originalMedia = app(AddImageMedia::class)->execute($originalCalendar, UploadedFile::fake()->image('event.png'), 'images');

        $duplicatedCalendar = DuplicateCalendarAction::execute($originalCalendar);
        $copiedMedia = $duplicatedCalendar->getFirstMedia('images');

        expect($copiedMedia)->not->toBeNull()
            ->and($copiedMedia->id)->not->toBe($originalMedia->id)
            ->and($copiedMedia->file_name)->toBe($originalMedia->file_name);
    });

    test('refreshes a copied event once after all its images are available', function (): void {
        Storage::fake('spatieMediaLibrary');
        config(['media-library.queue_conversions_by_default' => false]);
        $event = Calendar::factory()->create();
        $adder = app(AddImageMedia::class);
        $adder->execute($event, UploadedFile::fake()->image('main.png'), 'main_image');
        $adder->execute($event, UploadedFile::fake()->image('first.png'), 'images');
        $adder->execute($event, UploadedFile::fake()->image('second.png'), 'images');

        config(['media-library.queue_conversions_by_default' => true]);
        Queue::fake([PerformConversionsJob::class]);

        $imageCountsAtRefresh = [];
        Calendar::saving(function (Calendar $calendar) use (&$imageCountsAtRefresh): void {
            if ($calendar->exists) {
                $imageCountsAtRefresh[] = $calendar->media()->get()->filter(ImageConversions::areComplete(...))->count();
            }
        });

        $copy = DuplicateCalendarAction::execute($event);

        expect($imageCountsAtRefresh)->toBe([3])
            ->and($copy->getMedia('images'))->toHaveCount(2)
            ->and($copy->getMedia('main_image'))->toHaveCount(1);
        Queue::assertNothingPushed();
    });

    test('continues the permalink series in both languages', function (): void {
        $original = Calendar::factory()->create([
            'permalink' => ['lt' => 'renginys', 'en' => 'event'],
            'date' => '2026-03-10',
            'end_date' => null,
        ]);

        $copy = DuplicateCalendarAction::execute($original);
        $copyOfCopy = DuplicateCalendarAction::execute($copy);

        expect($copy->getTranslations('permalink'))->toBe(['lt' => 'renginys-2', 'en' => 'event-2'])
            ->and($copyOfCopy->getTranslations('permalink'))->toBe(['lt' => 'renginys-3', 'en' => 'event-3'])
            ->and($original->fresh()->getTranslation('permalink', 'lt'))->toBe('renginys');
    });

    test('keeps a trailing number that is part of the name', function (): void {
        $original = Calendar::factory()->create([
            'permalink' => ['lt' => 'konferencija-2026', 'en' => 'conference-2026'],
            'date' => '2026-03-10',
            'end_date' => null,
        ]);

        expect(DuplicateCalendarAction::execute($original)->getTranslations('permalink'))
            ->toBe(['lt' => 'konferencija-2026-2', 'en' => 'conference-2026-2']);
    });

    test('skips permalinks held by trashed events and retired addresses', function (): void {
        $original = Calendar::factory()->create([
            'permalink' => ['lt' => 'renginys', 'en' => 'event'],
            'date' => '2026-03-10',
            'end_date' => null,
        ]);
        Calendar::factory()->create(['permalink' => ['lt' => 'renginys-2', 'en' => ''], 'date' => '2026-05-10', 'end_date' => null])->delete();
        Calendar::factory()->create(['permalink' => ['lt' => 'renginys-3', 'en' => ''], 'date' => '2026-05-10', 'end_date' => null])
            ->update(['permalink' => ['lt' => 'kitas', 'en' => '']]);

        expect(DuplicateCalendarAction::execute($original)->getTranslations('permalink'))
            ->toBe(['lt' => 'renginys-4', 'en' => 'event-2']);
    });

    test('builds a missing permalink from the title, and leaves an untranslated language without one', function (): void {
        $original = Calendar::factory()->create([
            'title' => ['lt' => 'Tarybos posėdis'],
            'permalink' => null,
            'date' => '2026-03-10',
            'end_date' => null,
        ]);

        $copy = DuplicateCalendarAction::execute($original);

        expect($copy->getTranslation('permalink', 'lt', false))->toBe('tarybos-posedis')
            ->and($copy->publicUrl('en'))->toBeNull();
    });

    test('does not announce the original meeting a second time', function (): void {
        $original = Calendar::factory()->for(Meeting::factory())->create();

        $copy = DuplicateCalendarAction::execute($original);

        expect($copy->fresh()->meeting_id)->toBeNull()
            ->and($original->fresh()->meeting_id)->not->toBeNull();
    });

    test('copies the tags', function (): void {
        $tag = Tag::factory()->create();
        $original = Calendar::factory()->create();
        $original->tags()->attach($tag);

        expect(DuplicateCalendarAction::execute($original)->tags->modelKeys())->toBe([$tag->id]);
    });
});
