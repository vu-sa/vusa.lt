<?php

use App\Actions\MergeDuties;
use App\Actions\MergeUsers;
use App\Actions\ResolveMailingListMembers;
use App\Enums\MailingListAddressMode;
use App\Enums\MailingListSourceType;
use App\Jobs\SyncManagedMailingLists;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\MailingList;
use App\Models\MailingListExclusion;
use App\Models\MailingListMember;
use App\Models\MailingListSource;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

pest()->use(RefreshDatabase::class);

test('merging users preserves mailing list identities and authorship', function (): void {
    $kept = User::factory()->create();
    $sourceUser = User::factory()->create();
    $list = MailingList::factory()->for(Tenant::main())->create();
    $member = MailingListMember::factory()->for($list)->create(['user_id' => $sourceUser->id]);
    $source = MailingListSource::factory()->for($list)->create(['created_by' => $sourceUser->id]);
    $exclusion = MailingListExclusion::factory()->for($list)->create(['created_by' => $sourceUser->id, 'user_id' => $sourceUser->id]);

    MergeUsers::execute($kept, collect([$sourceUser]), $kept->email);

    $this->assertModelMissing($sourceUser);
    expect($member->fresh()->user_id)->toBe($kept->id)
        ->and($source->fresh()->created_by)->toBe($kept->id)
        ->and($exclusion->fresh()->created_by)->toBe($kept->id)
        ->and($exclusion->fresh()->user_id)->toBe($kept->id);
});

test('merging duties repoints duty mailing list sources, preserves recipients and queues sync after commit', function (): void {
    config([
        'services.mailman.enabled' => true,
        'services.mailman.api_url' => 'https://konf.test/3.1',
        'services.mailman.username' => 'app',
    ]);

    $tenant = Tenant::main();
    $institution = Institution::factory()->for($tenant)->create();
    $kept = Duty::factory()->for($institution)->create(['email' => null]);
    $sourceDuty = Duty::factory()->for($institution)->create(['email' => null]);
    $holderA = User::factory()->create(['email' => 'holder-a@stud.vu.lt']);
    $holderB = User::factory()->create(['email' => 'holder-b@stud.vu.lt']);
    Dutiable::factory()->forDuty($sourceDuty)->forUser($holderA)->active()->create(['additional_email' => null]);
    Dutiable::factory()->forDuty($sourceDuty)->forUser($holderB)->active()->create(['additional_email' => null]);

    $list = MailingList::factory()->managed()->for($tenant)->create();
    foreach (range(1, 8) as $i) {
        $list->sources()->create(['type' => MailingListSourceType::Email, 'email' => "other-{$i}@vusa.lt"]);
    }
    $dutySource = $list->sources()->create([
        'type' => MailingListSourceType::Duty,
        'source_id' => $sourceDuty->id,
        'address_mode' => MailingListAddressMode::Holder,
        'filters' => ['authorized_tenant_ids' => [$tenant->id]],
    ]);

    $beforeEmails = ResolveMailingListMembers::execute($list)->pluck('email')->all();
    expect($beforeEmails)->toContain('holder-a@stud.vu.lt', 'holder-b@stud.vu.lt')
        ->and($beforeEmails)->toHaveCount(10);

    Queue::fake([SyncManagedMailingLists::class]);

    MergeDuties::execute($kept, collect([$sourceDuty]));

    $afterEmails = ResolveMailingListMembers::execute($list)->pluck('email')->all();

    expect($dutySource->fresh())
        ->not->toBeNull()
        ->source_id->toBe($kept->id)
        ->address_mode->toBe(MailingListAddressMode::Holder)
        ->filters->toBe(['authorized_tenant_ids' => [$tenant->id]])
        ->and($afterEmails)->toBe($beforeEmails);

    Queue::assertPushed(SyncManagedMailingLists::class, fn (SyncManagedMailingLists $job) => $job->mailingListId === null && $job->afterCommit);
});

test('merging duties drops exact duplicate duty sources while keeping distinct modes, filters and expiry', function (): void {
    $tenant = Tenant::main();
    $institution = Institution::factory()->for($tenant)->create();
    $kept = Duty::factory()->for($institution)->create(['email' => 'kept@vusa.lt']);
    $sourceDuty = Duty::factory()->for($institution)->create(['email' => 'source@vusa.lt']);
    $list = MailingList::factory()->managed()->for($tenant)->create();

    $keptHolder = $list->sources()->create([
        'type' => MailingListSourceType::Duty,
        'source_id' => $kept->id,
        'address_mode' => MailingListAddressMode::Holder,
        'filters' => ['authorized_tenant_ids' => [$tenant->id]],
    ]);
    $duplicateSource = $list->sources()->create([
        'type' => MailingListSourceType::Duty,
        'source_id' => $sourceDuty->id,
        'address_mode' => MailingListAddressMode::Holder,
        'filters' => ['authorized_tenant_ids' => [$tenant->id]],
    ]);
    $differentMode = $list->sources()->create([
        'type' => MailingListSourceType::Duty,
        'source_id' => $sourceDuty->id,
        'address_mode' => MailingListAddressMode::DutyMailbox,
        'filters' => ['authorized_tenant_ids' => [$tenant->id]],
    ]);
    $differentFilter = $list->sources()->create([
        'type' => MailingListSourceType::Duty,
        'source_id' => $sourceDuty->id,
        'address_mode' => MailingListAddressMode::Holder,
        'filters' => ['authorized_tenant_ids' => null],
    ]);
    $differentExpiry = $list->sources()->create([
        'type' => MailingListSourceType::Duty,
        'source_id' => $sourceDuty->id,
        'address_mode' => MailingListAddressMode::Holder,
        'filters' => ['authorized_tenant_ids' => [$tenant->id]],
        'expires_on' => today()->addMonth(),
    ]);

    MergeDuties::execute($kept, collect([$sourceDuty]));

    expect($keptHolder->fresh())->not->toBeNull()
        ->and($duplicateSource->fresh())->toBeNull()
        ->and($differentMode->fresh())->source_id->toBe($kept->id)
        ->and($differentMode->fresh())->address_mode->toBe(MailingListAddressMode::DutyMailbox)
        ->and($differentFilter->fresh())->source_id->toBe($kept->id)
        ->and($differentFilter->fresh())->filters->toBe(['authorized_tenant_ids' => null])
        ->and($differentExpiry->fresh())->source_id->toBe($kept->id)
        ->and($differentExpiry->fresh()->expires_on?->toDateString())->toBe(today()->addMonth()->toDateString());
});
