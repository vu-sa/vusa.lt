<?php

use App\Models\Duty;
use App\Models\DutyType;
use App\Models\MailingList;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\StudyProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

function setLegacyDutyType(string $name, int|string|null $id): void
{
    DB::table('settings')->updateOrInsert(['group' => 'duty_types', 'name' => $name], [
        'payload' => json_encode($id, JSON_THROW_ON_ERROR),
        'locked' => false,
    ]);
}

test('the curator cutover preserves terms and consolidates legacy type references', function (): void {
    $oldTimestamp = '2024-01-02 03:04:05';
    $mentor = DutyType::factory()->create(['updated_at' => $oldTimestamp]);
    $curator = DutyType::factory()->create(['parent_id' => $mentor->id]);
    $subtype = DutyType::factory()->create(['parent_id' => $mentor->id, 'updated_at' => $oldTimestamp]);
    setLegacyDutyType('mentor_type_id', (string) $mentor->id);
    setLegacyDutyType('curator_type_id', $curator->id);
    setLegacyDutyType('coordinator_type_id', $mentor->id);

    $mentorDuty = Duty::factory()->create();
    $dualDuty = Duty::factory()->create();
    $trashedDuty = Duty::factory()->create();
    $curatorDuty = Duty::factory()->create();
    $curatorDuty->types()->attach($curator);
    foreach ([$mentorDuty, $dualDuty, $trashedDuty] as $duty) {
        $duty->types()->attach($mentor);
    }
    $dualDuty->types()->attach($curator);

    $regular = Dutiable::factory()->forDuty($mentorDuty)->active()->create(['updated_at' => $oldTimestamp]);
    $past = Dutiable::factory()->forDuty($mentorDuty)->ended()->create();
    $dual = Dutiable::factory()->forDuty($dualDuty)->active()->create();
    $trashed = Dutiable::factory()->forDuty($trashedDuty)->active()->create();
    $explicit = Dutiable::factory()->forDuty($mentorDuty)->active()->create(['languages' => ['lt']]);
    $unchanged = Dutiable::factory()->forDuty($curatorDuty)->active()->create();
    DB::table('duties')->where('id', $trashedDuty->id)->update(['deleted_at' => now()]);

    $sharedRole = Role::factory()->create();
    $movedRole = Role::factory()->create();
    foreach ([[$sharedRole, $mentor], [$sharedRole, $curator], [$movedRole, $mentor]] as [$role, $type]) {
        DB::table('role_can_attach_duty_types')->insert([
            'role_id' => $role->id, 'duty_type_id' => $type->id, 'updated_at' => $oldTimestamp,
        ]);
        DB::table('responsibility_grants')->insert([
            'id' => (string) Str::ulid(), 'role_id' => $role->id, 'grantee_type' => 'duty_type',
            'grantee_id' => (string) $type->id, 'updated_at' => $oldTimestamp,
        ]);
    }

    $audienceId = (string) Str::ulid();
    DB::table('learning_audiences')->insert([
        'id' => $audienceId, 'audienceable_type' => 'learning_step', 'audienceable_id' => (string) Str::ulid(),
        'type' => 'duty_type', 'source_id' => (string) $mentor->id, 'importance' => 'recommended',
        'updated_at' => $oldTimestamp,
    ]);

    $list = MailingList::factory()->create();
    $filterSourceId = (string) Str::ulid();
    $mentorSourceId = (string) Str::ulid();
    foreach ([
        [$filterSourceId, 'institution', $mentorDuty->institution_id, ['duty_type_ids' => [(string) $mentor->id, $curator->id]]],
        [$mentorSourceId, 'duty_type', (string) $mentor->id, null],
        [(string) Str::ulid(), 'duty_type', (string) $curator->id, null],
    ] as [$id, $type, $sourceId, $filters]) {
        DB::table('mailing_list_sources')->insert([
            'id' => $id, 'mailing_list_id' => $list->id, 'type' => $type, 'source_id' => $sourceId,
            'filters' => $filters === null ? null : json_encode($filters, JSON_THROW_ON_ERROR),
            'updated_at' => $oldTimestamp,
        ]);
    }

    $migration = require database_path('migrations/2026_12_22_000200_merge_mentor_duty_type.php');
    $migration->up();

    foreach ([$regular, $past, $dual, $trashed] as $term) {
        expect($term->fresh()->toArray()['languages'])->toBe(['en']);
    }
    expect($explicit->fresh()->toArray()['languages'])->toBe(['lt'])
        ->and($unchanged->fresh()->getRawOriginal('languages'))->toBeNull()
        ->and($regular->fresh()->getRawOriginal('updated_at'))->toBe($oldTimestamp)
        ->and($dualDuty->types()->pluck('id')->all())->toBe([$curator->id])
        ->and($mentor->fresh()->trashed())->toBeTrue()
        ->and($mentor->fresh()->getRawOriginal('updated_at'))->toBe($oldTimestamp)
        ->and($curator->fresh()->parent_id)->toBeNull()
        ->and($subtype->fresh()->parent_id)->toBe($curator->id)
        ->and($subtype->fresh()->getRawOriginal('updated_at'))->toBe($oldTimestamp);

    expect(DB::table('role_can_attach_duty_types')->whereIn('role_id', [$sharedRole->id, $movedRole->id])->pluck('duty_type_id')->all())
        ->toBe([$curator->id, $curator->id]);
    expect(DB::table('responsibility_grants')->whereIn('role_id', [$sharedRole->id, $movedRole->id])->pluck('grantee_id')->all())
        ->toBe([(string) $curator->id, (string) $curator->id]);
    $this->assertDatabaseHas('responsibility_grants', ['role_id' => $movedRole->id, 'updated_at' => $oldTimestamp]);
    $this->assertDatabaseHas('settings', ['group' => 'duty_types', 'name' => 'coordinator_type_id', 'payload' => (string) $curator->id]);
    $this->assertDatabaseHas('model_has_roles', ['model_type' => 'duty', 'model_id' => $curatorDuty->id, 'role_id' => $movedRole->id]);

    $filters = DB::table('mailing_list_sources')->where('id', $filterSourceId)->first();
    expect(json_decode($filters->filters, true))->toBe(['duty_type_ids' => [$curator->id]])
        ->and($filters->updated_at)->toBe($oldTimestamp);
    $this->assertDatabaseMissing('mailing_list_sources', ['id' => $mentorSourceId]);
    $this->assertDatabaseHas('learning_audiences', [
        'id' => $audienceId, 'source_id' => (string) $curator->id, 'updated_at' => $oldTimestamp,
    ]);
});

test('programme names are backfilled even when the type merge is skipped', function (): void {
    $mentor = DutyType::factory()->create();
    setLegacyDutyType('mentor_type_id', $mentor->id);
    DB::table('settings')->where('group', 'duty_types')->where('name', 'curator_type_id')->delete();
    $duty = Duty::factory()->create();
    $duty->types()->attach($mentor);
    $term = Dutiable::factory()->forDuty($duty)->create();
    $oldTimestamp = '2024-01-02 03:04:05';

    $programmes = collect([
        'Filologija (ANGLŲ K.) ir kultūra' => ['en'],
        'Informatika EN' => ['en'],
        'Matematika (LIETUVIŲ K.)' => ['lt'],
        'Fizika' => null,
    ])->mapWithKeys(fn (?array $language, string $name): array => [
        $name => [
            StudyProgram::factory()->create(['name' => ['lt' => $name], 'updated_at' => $oldTimestamp]),
            $language,
        ],
    ]);

    $migration = require database_path('migrations/2026_12_22_000200_merge_mentor_duty_type.php');
    $migration->up();

    foreach ($programmes as $name => [$programme, $language]) {
        $programme->refresh();
        expect($programme->getTranslation('name', 'lt'))->toBe($name)
            ->and($programme->toArray()['languages'])->toBe($language)
            ->and($programme->getRawOriginal('updated_at'))->toBe($oldTimestamp);
    }
    expect($mentor->fresh()->trashed())->toBeFalse()
        ->and($term->fresh()->getRawOriginal('languages'))->toBeNull()
        ->and($duty->types()->pluck('id')->all())->toBe([$mentor->id]);
});
