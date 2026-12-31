<?php

namespace App\Services;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Enums\SystemDutyType;
use App\Enums\TenantType;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class ContactPresentationService
{
    private const array ENGLISH_ONLY = [StudyLanguage::English->value];

    /**
     * One card per person, in duty order. `contacts_grouping` orders a duty's holders and, for
     * `tenant`, labels each card with the represented tenant — it never splits the page. People who
     * only mentor in English close the list.
     *
     * @param  Collection<int, Duty>  $duties  with `current_users` loaded
     * @return list<array<string, mixed>>
     */
    public function contactsFor(Institution $institution, Collection $duties, bool $preferCuratorLeadPhoto = false): array
    {
        $contacts = $this->buildContacts($institution, $duties, false, $preferCuratorLeadPhoto)['contacts'];
        [$englishMentors, $others] = collect($contacts)->partition(
            fn (array $contact): bool => array_all($contact['duties'], fn (array $duty): bool => $duty['languages'] === self::ENGLISH_ONLY),
        );

        return [...$others->values()->all(), ...$englishMentors->values()->all()];
    }

    /**
     * @param  Collection<int, Duty>  $duties
     * @return array{contacts: list<array<string, mixed>>, sections: list<array{key: string, kind: 'program'|'level'|'other', name: string|null, degree: string|null, people: list<array{contact_id: string, languages: list<string>, note?: string|null}>}>|null}
     */
    public function curatorContactsFor(Institution $institution, Collection $duties): array
    {
        return $this->buildContacts($institution, $duties, true);
    }

    /**
     * @param  Collection<int, Duty>  $duties
     * @return array{contacts: list<array<string, mixed>>, sections: list<array{key: string, kind: 'program'|'level'|'other', name: string|null, degree: string|null, people: list<array{contact_id: string, languages: list<string>, note?: string|null}>}>|null}
     */
    private function buildContacts(Institution $institution, Collection $duties, bool $includeSections, bool $preferCuratorLeadPhoto = false): array
    {
        $institution->loadMissing('tenant');
        new EloquentCollection($duties->all())->loadMissing('types');
        $curatorIds = collect(app(SystemDutyTypes::class)->curatorIds());
        $duties->each(fn (Duty $duty) => $duty->setRelation('institution', $institution));

        new EloquentCollection($duties->flatMap(fn (Duty $duty) => $duty->current_users->pluck('pivot'))->all())
            ->load(['tenant:id,shortname', 'studyPrograms:id,name,degree,languages,deleted_at', 'photoMedia', ...($preferCuratorLeadPhoto ? ['curatorLeadPhotoMedia'] : [])]);

        new EloquentCollection($duties->flatMap(fn (Duty $duty) => $duty->current_users)->all())->load('profilePhotoMedia');

        $contacts = [];
        $memberships = [];
        $curatorLeadPhotoChosen = [];

        foreach ($this->orderDuties($institution, $duties, $curatorIds) as $duty) {
            $isCurator = $duty->types->pluck('id')->intersect($curatorIds)->isNotEmpty();
            foreach ($this->orderHolders($duty) as $user) {
                $contacts[$user->id] ??= $this->contact($user);

                $curatorLeadPhoto = $preferCuratorLeadPhoto ? $user->pivot->imageData('curator_lead_photo') : null;
                $entry = $this->dutyEntry($duty, $user->pivot, $isCurator, $curatorLeadPhoto);
                if ($includeSections) {
                    $memberships[$user->id][] = [
                        'study_programs' => $entry['pivot']['study_programs'],
                        'study_degrees' => $entry['pivot']['study_degrees'],
                        'languages' => $entry['languages'] ?? $user->pivot->effectiveLanguages(),
                        'study_program_note' => $entry['pivot']['study_program_note'],
                    ];
                }

                $entries = &$contacts[$user->id]['duties'];
                $entries[$duty->id] = isset($entries[$duty->id])
                    ? $this->mergeDutyEntries($entries[$duty->id], $entry)
                    : $entry;
                if ($curatorLeadPhoto !== null && ! isset($curatorLeadPhotoChosen[$user->id][$duty->id])) {
                    foreach (['photo_media', 'additional_photo', 'additional_photo_focal_point'] as $field) {
                        $entries[$duty->id]['pivot'][$field] = $entry['pivot'][$field];
                    }
                    $curatorLeadPhotoChosen[$user->id][$duty->id] = true;
                }
                unset($entries);
            }
        }

        $dutiesById = $duties->keyBy('id');
        $contacts = array_map(fn (array $contact): array => [
            ...$contact,
            'duties' => array_map(
                fn (array $entry): array => $this->inMentoringLanguage($entry, $dutiesById[$entry['id']]),
                array_values($contact['duties']),
            ),
        ], $contacts);

        return [
            'contacts' => array_values($contacts),
            'sections' => $includeSections ? self::curatorSections($memberships, app()->getLocale()) : null,
        ];
    }

    /**
     * An English-only mentor's duty keeps its English name on the Lithuanian page too. Needs the
     * merged languages, so it runs once all of a person's terms are in.
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function inMentoringLanguage(array $entry, Duty $duty): array
    {
        $english = $entry['languages'] === self::ENGLISH_ONLY ? $duty->getTranslation('name', 'en', false) : null;

        return filled($english) ? [...$entry, 'name' => $english, 'name_locale' => 'en'] : $entry;
    }

    /**
     * @param  array<string, mixed>  $previous
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function mergeDutyEntries(array $previous, array $entry): array
    {
        $previous['pivot']['study_programs'] = collect([
            ...$previous['pivot']['study_programs'], ...$entry['pivot']['study_programs'],
        ])->unique('id')->values()->all();
        $previous['pivot']['study_degrees'] = array_values(array_unique([
            ...$previous['pivot']['study_degrees'], ...$entry['pivot']['study_degrees'],
        ]));
        $notes = array_values(array_unique(array_filter([
            $previous['pivot']['study_program_note'] ?? null,
            $entry['pivot']['study_program_note'] ?? null,
        ], filled(...))));
        $previous['pivot']['study_program_note'] = $notes === [] ? null : implode(', ', $notes);
        if ($previous['languages'] !== null) {
            $previous['languages'] = StudyLanguage::ordered([...$previous['languages'], ...$entry['languages']]);
        }

        return $previous;
    }

    /**
     * @param  array<string, list<array{study_programs: list<array{id: string, name: string, degree: string}>, study_degrees: list<string>, languages: list<string>, study_program_note?: string|null}>>  $memberships
     * @return list<array{key: string, kind: 'program'|'level'|'other', name: string|null, degree: string|null, people: list<array{contact_id: string, languages: list<string>, note?: string|null}>}>|null
     */
    public static function curatorSections(array $memberships, string $locale): ?array
    {
        $sections = [];
        $other = [];
        $unassignedPeople = 0;

        foreach ($memberships as $contactId => $terms) {
            if (! self::collectPersonSections($sections, $other, $contactId, $terms)) {
                $unassignedPeople++;
            }
        }

        if ($sections === [] || $unassignedPeople * 2 > count($memberships)) {
            return null;
        }

        $sorted = self::sortCuratorSections($sections, $locale);
        if ($other !== []) {
            $sorted[] = ['key' => 'other', 'kind' => 'other', 'name' => null, 'degree' => null, 'people' => $other];
        }

        return array_map(fn (array $section): array => [...$section, 'people' => array_values($section['people'])], $sorted);
    }

    /**
     * @param  array<string, array{key: string, kind: 'program'|'level', name: string|null, degree: string, people: array<string, array{contact_id: string, languages: list<string>, note?: string|null}>}>  $sections
     * @param  array<string, array{contact_id: string, languages: list<string>, note?: string|null}>  $other
     * @param  list<array{study_programs: list<array{id: string, name: string, degree: string}>, study_degrees: list<string>, languages: list<string>, study_program_note?: string|null}>  $terms
     */
    private static function collectPersonSections(array &$sections, array &$other, string $contactId, array $terms): bool
    {
        $assigned = false;
        $covered = [];
        $loose = [];
        $looseNotes = [];

        foreach ($terms as $term) {
            $note = trim((string) ($term['study_program_note'] ?? '')) ?: null;
            if ($term['study_programs'] === [] && $term['study_degrees'] === []) {
                $loose = [...$loose, ...$term['languages']];
                if ($note !== null) {
                    $looseNotes[] = $note;
                }

                continue;
            }
            $covered = [...$covered, ...$term['languages']];
            foreach ($term['study_programs'] as $program) {
                self::addSectionPerson($sections, 'program:'.$program['id'], 'program', $program['name'], $program['degree'], $contactId, $term['languages'], $note);
                $assigned = true;
            }
            foreach ($term['study_degrees'] as $degree) {
                self::addSectionPerson($sections, 'level:'.$degree, 'level', null, $degree, $contactId, $term['languages'], $note);
                $assigned = true;
            }
        }

        // Otherwise the language filter would find this person on the page but in no section.
        $uncovered = array_diff($loose, $covered);
        if (! $assigned || $uncovered !== []) {
            $person = ['contact_id' => $contactId, 'languages' => StudyLanguage::ordered($uncovered)];
            $uniqueLooseNotes = array_values(array_unique($looseNotes));
            if ($uniqueLooseNotes !== []) {
                $person['note'] = implode(', ', $uniqueLooseNotes);
            }
            $other[$contactId] = $person;
        }

        return $assigned;
    }

    /**
     * @param  array<string, array{key: string, kind: 'program'|'level', name: string|null, degree: string, people: array<string, array{contact_id: string, languages: list<string>, note?: string|null}>}>  $sections
     * @return list<array{key: string, kind: 'program'|'level', name: string|null, degree: string, people: array<string, array{contact_id: string, languages: list<string>, note?: string|null}>}>
     */
    private static function sortCuratorSections(array $sections, string $locale): array
    {
        $degrees = array_flip(array_map(fn (DegreeEnum $degree): string => $degree->value, [
            DegreeEnum::BA, DegreeEnum::INTEGRATED_STUDIES, DegreeEnum::MA,
            DegreeEnum::PROFESSIONAL_PEDAGOGY, DegreeEnum::PHD, DegreeEnum::MINOR_STUDIES, DegreeEnum::OTHER,
        ]));
        $collator = new \Collator($locale);
        $collator->setStrength(\Collator::SECONDARY);
        $collator->setAttribute(\Collator::NUMERIC_COLLATION, \Collator::ON);
        $list = array_values($sections);
        usort($list, fn (array $a, array $b): int => [
            $degrees[$a['degree']] ?? count($degrees), $a['kind'] !== 'level',
        ] <=> [
            $degrees[$b['degree']] ?? count($degrees), $b['kind'] !== 'level',
        ] ?: ($collator->compare($a['name'] ?? '', $b['name'] ?? '') ?: strcmp($a['key'], $b['key'])));

        return $list;
    }

    /**
     * @param  array<string, array{key: string, kind: 'program'|'level', name: string|null, degree: string, people: array<string, array{contact_id: string, languages: list<string>, note?: string|null}>}>  $sections
     * @param  'program'|'level'  $kind
     * @param  list<string>  $languages
     */
    private static function addSectionPerson(array &$sections, string $key, string $kind, ?string $name, string $degree, string $contactId, array $languages, ?string $note = null): void
    {
        $sections[$key] ??= ['key' => $key, 'kind' => $kind, 'name' => $name, 'degree' => $degree, 'people' => []];
        $existing = $sections[$key]['people'][$contactId] ?? null;
        $person = [
            'contact_id' => $contactId,
            'languages' => StudyLanguage::ordered([...($existing['languages'] ?? []), ...$languages]),
        ];
        $notes = array_values(array_unique(array_filter([
            ...($existing !== null && isset($existing['note']) ? explode(', ', $existing['note']) : []),
            $note,
        ], filled(...))));
        if ($notes !== []) {
            $person['note'] = implode(', ', $notes);
        }
        $sections[$key]['people'][$contactId] = $person;
    }

    /**
     * On a padalinys, leaders come first, then integration and other coordinators, then curators, then everyone else.
     *
     * @param  Collection<int, Duty>  $duties
     * @param  Collection<int, int>  $curatorIds
     * @return Collection<int, Duty>
     */
    private function orderDuties(Institution $institution, Collection $duties, Collection $curatorIds): Collection
    {
        if ($institution->tenant?->type !== TenantType::Padalinys) {
            return $duties->sortBy('order')->values();
        }

        $systemTypes = app(SystemDutyTypes::class);
        $coordinatorRoot = $systemTypes->type(SystemDutyType::Coordinator);
        $coordinatorIds = collect($systemTypes->idsWithDescendants(SystemDutyType::Coordinator));

        $integrationIds = $systemTypes->idsWithDescendants(SystemDutyType::IntegrationCoordinator);

        $rank = function (Duty $duty) use ($coordinatorRoot, $coordinatorIds, $integrationIds, $curatorIds): int {
            $typeIds = $duty->types->pluck('id');

            return match (true) {
                $typeIds->intersect($coordinatorIds)->diff([$coordinatorRoot?->id, ...$integrationIds])->isNotEmpty() => 0,
                $typeIds->intersect($integrationIds)->isNotEmpty() => 1,
                $typeIds->intersect($coordinatorIds)->isNotEmpty() => 2,
                $typeIds->intersect($curatorIds)->isNotEmpty() => 3,
                default => 4,
            };
        };

        return $duties->sortBy([
            fn (Duty $a, Duty $b) => $rank($a) <=> $rank($b),
            fn (Duty $a, Duty $b) => $a->order <=> $b->order,
        ])->values();
    }

    /**
     * @return Collection<int, User>
     */
    private function orderHolders(Duty $duty): Collection
    {
        if (in_array($duty->contacts_grouping, [null, 'none'], true)) {
            return $duty->current_users;
        }

        return $this->sortHolders($duty, $duty->current_users);
    }

    /**
     * Holders by their `contacts_grouping` group (ungrouped last), then by name; an ungrouped
     * duty sorts by name alone. Shared with the admin duty record so both list people alike.
     *
     * @param  Collection<int, User>  $holders  with pivots
     * @return Collection<int, User>
     */
    public function sortHolders(Duty $duty, Collection $holders): Collection
    {
        new EloquentCollection($holders->pluck('pivot')->filter()->all())
            ->loadMissing(['tenant:id,shortname', 'studyPrograms:id,name,degree,languages,deleted_at']);

        $fallback = $this->fallbackGroupName();
        $grouping = $duty->contacts_grouping ?? 'none';

        return $holders->sortBy([
            fn (User $a, User $b) => $this->groupSortKey($a, $grouping, $duty, $fallback) <=> $this->groupSortKey($b, $grouping, $duty, $fallback),
            fn (User $a, User $b) => strnatcasecmp((string) $a->name, (string) $b->name),
        ])->values();
    }

    /**
     * @return array{0: bool, 1: string}
     */
    private function groupSortKey(User $user, string $grouping, Duty $duty, string $fallback): array
    {
        $key = $this->getGroupKey($user->pivot, $grouping, $duty);

        return [$key === $fallback, mb_strtolower($key)];
    }

    /**
     * @return array<string, mixed>
     */
    private function contact(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'facebook_url' => $user->facebook_url,
            'duties' => [],
            'profile_photo_path' => $user->profile_photo_path,
            'profile_photo_media' => $user->imageData('profile_photo'),
            'profile_photo_focal_point' => $user->profile_photo_focal_point,
            'pronouns' => $user->pronouns,
            'duty_pronouns' => $user->getTranslations('pronouns'),
            'show_pronouns' => $user->show_pronouns,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dutyEntry(Duty $duty, Dutiable $dutiable, bool $isCurator, ?array $curatorLeadPhoto): array
    {
        return [
            'id' => $duty->id,
            'name' => $duty->name,
            'name_locale' => null,
            'description' => $duty->description,
            'email' => $duty->email,
            'languages' => $isCurator ? $dutiable->effectiveLanguages() : null,
            'contact_tenant' => $duty->contacts_grouping === 'tenant' ? $this->tenantLabel($dutiable, $duty) : null,
            'pivot' => [
                'use_original_duty_name' => (bool) $dutiable->use_original_duty_name,
                'additional_email' => $dutiable->additional_email,
                'additional_photo' => $curatorLeadPhoto['thumb'] ?? $dutiable->additional_photo,
                'photo_media' => $curatorLeadPhoto ?? $dutiable->imageData('photo'),
                'additional_photo_focal_point' => $curatorLeadPhoto !== null ? $curatorLeadPhoto['focal_point'] : $dutiable->additional_photo_focal_point,
                'description' => $dutiable->description,
                'study_programs' => self::liveProgrammes($dutiable),
                'study_degrees' => $dutiable->studyDegreeValues(),
                'study_program_note' => $dutiable->study_program_note,
            ],
        ];
    }

    private function tenantLabel(Dutiable $dutiable, Duty $duty): ?string
    {
        $label = $this->getGroupKey($dutiable, 'tenant', $duty);

        return $label === $this->fallbackGroupName() ? null : $label;
    }

    /**
     * Get the group key based on grouping type.
     */
    public function getGroupKey(Dutiable $dutiable, string $groupingType, ?Duty $duty = null): string
    {
        return match ($groupingType) {
            'study_program' => $this->programmeGroupKey($dutiable),
            // The padalinys the member represents: the cross-tenant assignment
            // (dutiables.tenant_id), or the duty's own tenant when null.
            'tenant' => $dutiable->tenant?->shortname // @phpstan-ignore nullsafe.neverNull
                ?? $duty?->loadMissing('institution.tenant')->institution?->tenant?->shortname // @phpstan-ignore nullsafe.neverNull
                ?? $this->fallbackGroupName(),
            default => $this->fallbackGroupName(),
        };
    }

    /** @return list<array{id: string, name: string, degree: string}> */
    private static function liveProgrammes(Dutiable $dutiable): array
    {
        $programmes = [];
        foreach ($dutiable->studyPrograms as $program) {
            if (! $program->trashed()) {
                $programmes[] = ['id' => $program->id, 'name' => (string) $program->name, 'degree' => $program->degree];
            }
        }

        return $programmes;
    }

    private function programmeGroupKey(Dutiable $dutiable): string
    {
        $programme = $dutiable->studyPrograms->first(fn (StudyProgram $program): bool => ! $program->trashed());
        $degree = $dutiable->studyDegreeValues()[0] ?? null;

        return $programme->name ?? ($degree === null ? $this->fallbackGroupName() : __("study_levels.level.$degree"));
    }

    /**
     * Name of the group for contacts that cannot be grouped (translated).
     */
    private function fallbackGroupName(): string
    {
        return __('Kita');
    }
}
