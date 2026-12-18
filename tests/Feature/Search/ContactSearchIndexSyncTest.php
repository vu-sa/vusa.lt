<?php

use App\Actions\CollapseOverlappingDutiables;
use App\Actions\Media\AddImageMedia;
use App\Events\DutiableChanged;
use App\Listeners\SyncContactSearchIndexes;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\PublicInstitution;
use App\Models\User;
use App\Services\ContactSearchIndexSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;
use Typesense\Client;
use Typesense\Exceptions\ObjectNotFound;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    usesTypesense();
});

function indexedContactDocument(Duty|PublicInstitution|User $model): array
{
    $client = new Client(config('scout.typesense.client-settings'));

    return $client->collections[$model->searchableAs()]->documents[(string) $model->id]->retrieve();
}

test('assignment changes refresh names and contacts in the public institution index', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create();
    $user = User::factory()->create(['name' => 'Index Assignment Member']);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(),
        'end_date' => null,
    ]);

    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    expect(indexedContactDocument(PublicInstitution::findOrFail($institution->id))['current_user_names'])
        ->toContain('Index Assignment Member');

    // The end date is the last day in office, so yesterday's date has ended it.
    $assignment->update(['end_date' => now()->subDay()->toDateString()]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    $publicDocument = indexedContactDocument(PublicInstitution::findOrFail($institution->id));
    $dutyDocument = indexedContactDocument($duty);
    $userDocument = indexedContactDocument($user);

    expect($publicDocument['current_user_names'])->not->toContain('Index Assignment Member')
        ->and($publicDocument['contacts'])->toBeEmpty()
        ->and($dutyDocument['current_user_names'])->toBeEmpty()
        ->and($dutyDocument['previous_user_names'])->toContain('Index Assignment Member')
        ->and($userDocument['current_duty_names'])->toBeEmpty()
        ->and($userDocument['previous_duty_names'])->toContain($duty->getTranslation('name', 'lt'));

    $assignment->delete();
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    expect(indexedContactDocument($duty)['previous_user_names'])->toBeEmpty()
        ->and(indexedContactDocument($user)['previous_duty_names'])->toBeEmpty();
});

test('a collapsed assignment republishes its inherited photo only after commit', function (): void {
    Storage::fake('spatieMediaLibrary');
    Queue::fake([PerformConversionsJob::class]);
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create();
    $user = User::factory()->create();
    $survivor = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonths(2), 'end_date' => null,
        'additional_photo' => '/stale.jpg',
    ]);
    $loser = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(), 'end_date' => null,
    ]);
    $photo = app(AddImageMedia::class)->execute($loser, UploadedFile::fake()->image('merged.jpg'), 'photo', properties: ['focal_point' => '20% 40%']);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($survivor));
    $public = PublicInstitution::findOrFail($institution->id);
    $before = indexedContactDocument($public);

    DB::beginTransaction();
    CollapseOverlappingDutiables::foldInto($survivor, $loser);
    $loser->delete();
    expect(indexedContactDocument($public))->toBe($before);
    DB::commit();

    $document = indexedContactDocument($public);
    expect($document['contacts'])->toHaveCount(1)
        ->and($document['contacts'][0]['additional_photo'])->toContain('/'.$photo->id.'/')->not->toBe('/stale.jpg')
        ->and($document['contacts'][0]['additional_photo_focal_point'])->toBe('20% 40%');
});

test('editing a user or duty refreshes their copied search data', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create(['name' => ['lt' => 'Senas vaidmuo', 'en' => 'Old role']]);
    $user = User::factory()->create(['name' => 'Old Index Member']);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(),
        'end_date' => null,
    ]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    $user->update(['name' => 'New Index Member', 'profile_photo_path' => 'photos/new.jpg']);
    $duty->update(['name' => ['lt' => 'Naujas vaidmuo', 'en' => 'New role']]);

    $document = indexedContactDocument(PublicInstitution::findOrFail($institution->id));
    $dutyDocument = indexedContactDocument($duty);
    $userDocument = indexedContactDocument($user);

    expect($document['current_user_names'])->toContain('New Index Member')
        ->not->toContain('Old Index Member')
        ->and($document['contacts'][0]['profile_photo_path'])->toBe('photos/new.jpg')
        ->and($document['contacts'][0]['duty_name'])->toBe('Naujas vaidmuo')
        ->and($dutyDocument['current_user_names'])->toContain('New Index Member')
        ->and($userDocument['current_duty_names'])->toContain('Naujas vaidmuo');
});

test('changing only a user email refreshes the fallback address in the public institution index', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create(['email' => null]);
    $user = User::factory()->create(['email' => 'old-address@example.com']);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(),
        'end_date' => null,
        'additional_email' => null,
    ]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    $user->update(['email' => 'new-address@example.com']);

    $encoded = json_encode(indexedContactDocument(PublicInstitution::findOrFail($institution->id)));

    expect($encoded)->toContain('new-address@example.com')
        ->not->toContain('old-address@example.com');
});

test('moving a duty refreshes both institution documents', function (): void {
    $oldInstitution = Institution::factory()->create(['is_active' => true]);
    $newInstitution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($oldInstitution)->create();
    $user = User::factory()->create(['name' => 'Moved Index Member']);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(),
        'end_date' => null,
    ]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    $duty->update(['institution_id' => $newInstitution->id]);

    expect(indexedContactDocument(PublicInstitution::findOrFail($oldInstitution->id))['current_user_names'])
        ->not->toContain('Moved Index Member')
        ->and(indexedContactDocument(PublicInstitution::findOrFail($newInstitution->id))['current_user_names'])
        ->toContain('Moved Index Member');
});

test('deleting a user removes their name from related contact search documents', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create();
    $user = User::factory()->create(['name' => 'Deleted Index Member']);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(),
        'end_date' => null,
    ]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    $user->delete();

    expect(indexedContactDocument(PublicInstitution::findOrFail($institution->id))['current_user_names'])
        ->not->toContain('Deleted Index Member')
        ->and(indexedContactDocument($duty)['current_user_names'])->toBeEmpty();
});

test('future assignment is not exposed in public institution contacts or current user names', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create();
    $user = User::factory()->create(['name' => 'Future Index Member']);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->addMonth(),
        'end_date' => null,
    ]);

    expect($duty->fresh()->current_users)->toBeEmpty()
        ->and($user->fresh()->current_duties)->toBeEmpty();

    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    $publicDoc = indexedContactDocument(PublicInstitution::findOrFail($institution->id));

    expect($publicDoc['current_user_names'])->not->toContain('Future Index Member')
        ->and($publicDoc['contacts'])->toBeEmpty();
});

test('synchronizer unsearches an institution from public index when it is inactive', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $duty = Duty::factory()->for($institution)->create();
    $user = User::factory()->create(['name' => 'Active Member']);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(),
        'end_date' => null,
    ]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    expect(indexedContactDocument(PublicInstitution::findOrFail($institution->id))['current_user_names'])
        ->toContain('Active Member');

    $institution->update(['is_active' => false]);
    app(ContactSearchIndexSynchronizer::class)->refreshInstitution($duty);

    $client = new Client(config('scout.typesense.client-settings'));
    expect(fn () => $client->collections[(new PublicInstitution)->searchableAs()]->documents[(string) $institution->id]->retrieve())
        ->toThrow(ObjectNotFound::class);
});

test('saving an institution removes and restores its public search document with its active status', function (): void {
    $institution = Institution::factory()->create(['is_active' => true]);
    $publicInstitution = PublicInstitution::findOrFail($institution->id);

    expect(indexedContactDocument($publicInstitution)['id'])->toBe((string) $institution->id);

    $institution->update(['is_active' => false]);
    expect(fn () => indexedContactDocument($publicInstitution))->toThrow(ObjectNotFound::class);

    $institution->update(['is_active' => true]);
    expect(indexedContactDocument($publicInstitution)['id'])->toBe((string) $institution->id);
});

test('user search presentation stays aligned when pronouns, assignment overrides and duty translations change', function (): void {
    $duty = Duty::factory()->create(['name' => ['lt' => 'Koordinatorius', 'en' => 'Coordinator']]);
    $user = User::factory()->create(['pronouns' => ['lt' => 'jis/jo', 'en' => 'he/him'], 'show_pronouns' => true]);
    $assignment = Dutiable::factory()->forDuty($duty)->forUser($user)->create([
        'start_date' => now()->subMonth(), 'end_date' => null, 'use_original_duty_name' => false,
    ]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));

    $user->update(['pronouns' => ['lt' => 'ji/jos', 'en' => 'she/her']]);
    $assignment->update(['use_original_duty_name' => true]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));
    $duty->update(['name' => ['lt' => 'Kuratorius', 'en' => 'Mentor']]);

    $document = indexedContactDocument($user);

    expect($document['pronouns_lt'])->toBe('ji/jos')
        ->and($document['pronouns_en'])->toBe('she/her')
        ->and($document['current_duty_ids'])->toBe([(string) $duty->id])
        ->and($document['current_duty_names_lt'])->toBe(['Kuratorius'])
        ->and($document['current_duty_names_en'])->toBe(['Mentor'])
        ->and($document['current_duty_use_original_names'])->toBe([true]);

    $assignment->update(['end_date' => now()->subDay()]);
    app(SyncContactSearchIndexes::class)->handle(new DutiableChanged($assignment));
    $document = indexedContactDocument($user);

    expect($document['current_duty_names_lt'])->toBeEmpty()
        ->and($document['previous_duty_ids'])->toBe([(string) $duty->id])
        ->and($document['previous_duty_names_en'])->toBe(['Mentor'])
        ->and($document['previous_duty_use_original_names'])->toBe([true]);
});
