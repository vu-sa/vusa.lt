<?php

namespace App\Services;

use App\Actions\GetInstitutionMembers;
use App\Actions\Meetings\GetAgendaHandoffRecipients;
use App\Actions\ResolveAgendaCompletionAudience;
use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\MeetingType;
use App\Enums\TenantType;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Models\Vote;
use App\Services\Meetings\MeetingPresenter;
use App\Services\Meetings\PendingAgendaItems;
use App\Support\AgendaTemplates\AgendaTemplateDefinition;
use App\Tasks\Handlers\AgendaCompletionTaskHandler;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-import-type AgendaTemplateSchema from AgendaTemplateDefinition
 *
 * @phpstan-type Person array{id: string, name: string, profile_photo_path: string|null}
 * @phpstan-type ConfirmationPayload array{ready: bool, confirmed_at: string|null, confirmed_by: string|null, passes_to: list<array{institution: string, members: list<Person>, recipients: list<Person>, already_notified: bool}>, if_adopted: list<array{institution: string, members: list<Person>}>, completes_agenda: array{recipients: list<Person>, followers: int}|null}
 */
class AgendaItemPresenter
{
    /** @return array{id: string, order: int, is_private: true, is_redacted: true, title: string} */
    public static function redacted(AgendaItem $item): array
    {
        return [
            'id' => $item->id,
            'order' => $item->order,
            'is_private' => true,
            'is_redacted' => true,
            'title' => self::publicTitle($item),
        ];
    }

    public static function publicTitle(AgendaItem $item, ?string $locale = null): string
    {
        $title = $locale === null ? $item->public_title : $item->getTranslation('public_title', $locale, false);

        return trim((string) $title) ?: __('meetings.privacy.hidden_title', locale: $locale);
    }

    /** @return array{id: string, order: int, is_private: true, is_redacted: true, title: string}|array{id: string, order: int, brought_by_students: bool, type: AgendaItemType|null, start_time: string|null, end_time: string|null, title: string|null, is_private: bool, votes: list<array{id: string, title: string|null, is_main: bool, is_consensus: bool, student_vote: string|null, decision: string|null, student_benefit: string|null, order: int}>, comments_count: int, has_notes: bool, description: string|null, student_position: string|null, position_progress: array{written: int, total: int}|null, confirmed: bool, template: AgendaItemTemplate|null, template_complete: bool} */
    public static function forMeetingList(AgendaItem $item, ?User $user): array
    {
        if ($item->is_private && ! self::canRead($item, $user)) {
            return self::redacted($item);
        }

        $votes = [];
        foreach ($item->votes as $vote) {
            $votes[] = [
                'id' => (string) $vote->id,
                'title' => $vote->title,
                'is_main' => $vote->is_main,
                'is_consensus' => $vote->is_consensus,
                'student_vote' => $vote->student_vote,
                'decision' => $vote->decision,
                'student_benefit' => $vote->student_benefit,
                'order' => $vote->order,
            ];
        }

        $definition = $item->template?->definition();
        $replaced = $definition?->replacesStandardFields() ?? [];

        return [
            'id' => $item->id,
            'order' => $item->order,
            'title' => $item->getRawOriginal('title') === null ? null : (string) $item->title,
            'is_private' => (bool) $item->is_private,
            'type' => $item->type,
            'start_time' => $item->start_time,
            'end_time' => $item->end_time,
            'brought_by_students' => (bool) $item->brought_by_students,
            'votes' => $votes,
            'comments_count' => (int) $item->getAttribute('comments_count'),
            'has_notes' => (bool) $item->getAttribute('has_notes'),
            'description' => in_array('description', $replaced, true) ? null : self::anyTranslation($item, 'description'),
            'student_position' => in_array('student_position', $replaced, true) ? null : self::anyTranslation($item, 'student_position'),
            // A template's texts can be about a person, so the list only counts them.
            'position_progress' => $definition !== null && in_array('student_position', $replaced, true)
                ? $definition->groupProgress('student_position', $item->template_data ?? [])
                : null,
            'confirmed' => $item->confirmed_at !== null,
            'template' => $item->template,
            'template_complete' => $definition?->isFilled($item->template_data ?? []) ?? true,
        ];
    }

    private static function anyTranslation(AgendaItem $item, string $field): ?string
    {
        $translations = $item->getTranslations($field);

        foreach ([app()->getLocale(), 'lt', 'en'] as $locale) {
            $text = trim((string) ($translations[$locale] ?? ''));

            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }

    /** @return ConfirmationPayload|null */
    public static function confirmation(AgendaItem $item, MeetingCompletionService $completion, User $viewer): ?array
    {
        $pending = app(PendingAgendaItems::class);
        if ($item->template?->definition()->requiresConfirmation() !== true && ! $pending->passesWithoutTemplate($item)) {
            return null;
        }

        $ready = $completion->itemIsFilled($item, $item->meeting?->requiresStudentPerspective() ?? true);
        $open = $item->confirmed_at === null;

        $item->loadMissing('confirmedBy:id,name');

        return [
            'ready' => $ready,
            'confirmed_at' => $item->confirmed_at?->toISOString(),
            'confirmed_by' => $item->confirmedBy?->name,
            'passes_to' => $ready && $open ? array_map(fn (array $entry): array => [
                'institution' => (string) $entry['receiver']->name,
                'members' => self::members([$entry['receiver']]),
                'recipients' => self::people(GetAgendaHandoffRecipients::execute($entry['receiver'])->reject(fn (User $user): bool => $user->is($viewer))),
                'already_notified' => $entry['handoff']?->notified_at !== null,
            ], $pending->entriesOnceConfirmed($item)) : [],
            'if_adopted' => $open ? array_map(fn (Institution $receiver): array => [
                'institution' => (string) $receiver->name,
                'members' => self::members([$receiver]),
            ], $pending->receiversIfAdopted($item)) : [],
            'completes_agenda' => $ready && $open ? self::completionAudience($item, $completion, $viewer) : null,
        ];
    }

    /** @return array{recipients: list<Person>, followers: int}|null */
    private static function completionAudience(AgendaItem $item, MeetingCompletionService $completion, User $viewer): ?array
    {
        $meeting = $item->meeting;
        $othersMissing = $meeting === null || array_any(
            $completion->missingActions($meeting),
            fn (array $action): bool => ($action['agenda_item_id'] ?? null) !== $item->id,
        );
        $task = $othersMissing ? null : app(AgendaCompletionTaskHandler::class)->findExistingTask($meeting);
        if ($meeting === null || $task === null) {
            return null;
        }

        ['carriers' => $carriers, 'overseers' => $overseers, 'followers' => $followers] = ResolveAgendaCompletionAudience::execute($meeting, $task, $viewer);

        return ['recipients' => self::people($carriers->concat($overseers)), 'followers' => $followers->count()];
    }

    /**
     * Who holds a duty there today: names only, since the bodies on an item's way see each other even when not public.
     *
     * @param  iterable<Institution>  $institutions
     * @return list<Person>
     */
    public static function members(iterable $institutions): array
    {
        $members = collect();
        foreach ($institutions as $institution) {
            $members = $members->concat(GetInstitutionMembers::execute($institution));
        }

        return self::people($members);
    }

    /**
     * @param  Collection<int, User>  $users
     * @return list<Person>
     */
    private static function people(Collection $users): array
    {
        return $users->unique('id')->sortBy('name')
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'profile_photo_path' => $user->profile_photo_path])
            ->values()->all();
    }

    public static function canRead(AgendaItem $item, ?User $user): bool
    {
        return $user !== null && Gate::forUser($user)->allows('view', $item);
    }

    /** @return array{id: string, order: int, is_private: true, is_redacted: true, title: string}|array{id: string, meeting_id: string, created_at: string, updated_at: string, order: int, brought_by_students: bool, type: AgendaItemType|null, start_time: string|null, end_time: string|null, title: string|null, description: string|null, student_position: string|null, is_private: bool, public_title: string|null, template: AgendaItemTemplate|null, template_data: array<string, string|null>|null, template_schema: AgendaTemplateSchema|null, votes: list<array{id: string, agenda_item_id: string, is_main: bool, is_consensus: bool, student_vote: string|null, decision: string|null, student_benefit: string|null, order: int, created_at: string|null, updated_at: string|null, title: string|null, note: string|null}>, comments_count: int, has_notes: bool, tenants: list<array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null}>|null, meeting: array<string, mixed>|null} */
    public static function forUser(AgendaItem $item, ?User $user): array
    {
        return $item->is_private && ! self::canRead($item, $user)
            ? self::redacted($item)
            : self::full($item);
    }

    /** @return array{id: string, meeting_id: string, created_at: string, updated_at: string, order: int, brought_by_students: bool, type: AgendaItemType|null, start_time: string|null, end_time: string|null, title: string|null, description: string|null, student_position: string|null, is_private: bool, public_title: string|null, template: AgendaItemTemplate|null, template_data: array<string, string|null>|null, template_schema: AgendaTemplateSchema|null, votes: list<array{id: string, agenda_item_id: string, is_main: bool, is_consensus: bool, student_vote: string|null, decision: string|null, student_benefit: string|null, order: int, created_at: string|null, updated_at: string|null, title: string|null, note: string|null}>, comments_count: int, has_notes: bool, tenants: list<array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null}>|null, meeting: array<string, mixed>|null} */
    public static function full(AgendaItem $item): array
    {
        $attributes = $item->attributesToArray();
        $votes = [];
        foreach ($item->relationLoaded('votes') ? $item->votes : [] as $vote) {
            $votes[] = self::internalVote($vote);
        }

        $payload = [
            'id' => $attributes['id'],
            'meeting_id' => $attributes['meeting_id'],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'order' => $attributes['order'],
            'brought_by_students' => $attributes['brought_by_students'],
            'type' => $item->type,
            'start_time' => $attributes['start_time'],
            'end_time' => $attributes['end_time'],
            'title' => $attributes['title'] === null ? null : (string) $item->title,
            'description' => $attributes['description'] === null ? null : (string) $item->description,
            'student_position' => $attributes['student_position'] === null ? null : (string) $item->student_position,
            'is_private' => $attributes['is_private'],
            'public_title' => $attributes['public_title'] === null ? null : (string) $item->public_title,
            'template' => $item->template,
            'template_data' => $item->template_data,
            'template_schema' => $item->template?->definition()->schema(),
            'votes' => $votes,
            'comments_count' => (int) $item->getAttribute('comments_count'),
            'has_notes' => (bool) $item->getAttribute('has_notes'),
        ];

        $tenants = null;
        if ($item->relationLoaded('tenants')) {
            $tenants = [];
            foreach ($item->tenants as $tenant) {
                $tenants[] = MeetingPresenter::tenant($tenant);
            }
        }
        $payload['tenants'] = $tenants;
        $payload['meeting'] = $item->relationLoaded('meeting') ? $item->meeting?->toArray() : null;

        return $payload;
    }

    /** @return array{id: string, meeting_id: string, created_at: string, updated_at: string, order: int, brought_by_students: bool, type: AgendaItemType|null, start_time: string|null, end_time: string|null, title: array{lt: string, en: string}, description: array{lt: string, en: string}, student_position: array{lt: string, en: string}, public_title: array{lt: string, en: string}, is_private: bool, template: AgendaItemTemplate|null, template_data: array<string, string|null>|null, template_schema: AgendaTemplateSchema|null, votes: list<array{id: string, agenda_item_id: string, is_main: bool, is_consensus: bool, student_vote: string|null, decision: string|null, student_benefit: string|null, order: int, created_at: string|null, updated_at: string|null, title: array{lt: string, en: string}, note: array{lt: string, en: string}}>, meeting: array<string, mixed>|null} */
    public static function editable(AgendaItem $item, bool $includeTemplateData = true): array
    {
        $attributes = $item->attributesToArray();
        $votes = [];
        foreach ($item->votes as $vote) {
            $row = self::internalVote($vote);
            $row['title'] = self::translations($vote->getTranslations('title'));
            $row['note'] = self::translations($vote->getTranslations('note'));
            $votes[] = $row;
        }

        return [
            'id' => $item->id,
            'meeting_id' => $item->meeting_id,
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'order' => $item->order,
            'brought_by_students' => (bool) $item->brought_by_students,
            'type' => $item->type,
            'start_time' => $item->start_time,
            'end_time' => $item->end_time,
            'title' => self::translations($item->getTranslations('title')),
            'description' => self::translations($item->getTranslations('description')),
            'student_position' => self::translations($item->getTranslations('student_position')),
            'public_title' => self::translations($item->getTranslations('public_title')),
            'is_private' => (bool) $item->is_private,
            'template' => $item->template,
            'template_data' => $includeTemplateData ? $item->template_data : null,
            'template_schema' => $item->template?->definition()->schema(),
            'votes' => $votes,
            'meeting' => $item->meeting?->toArray(),
        ];
    }

    /**
     * @param  array<string, string>  $translations
     * @return array{lt: string, en: string}
     */
    private static function translations(array $translations): array
    {
        return ['lt' => $translations['lt'] ?? '', 'en' => $translations['en'] ?? ''];
    }

    /** @return array{id: string, agenda_item_id: string, is_main: bool, is_consensus: bool, student_vote: string|null, decision: string|null, student_benefit: string|null, order: int, created_at: string|null, updated_at: string|null, title: string|null, note: string|null} */
    private static function internalVote(Vote $vote): array
    {
        $attributes = $vote->attributesToArray();

        return [
            'id' => $attributes['id'],
            'agenda_item_id' => $attributes['agenda_item_id'],
            'is_main' => $attributes['is_main'],
            'is_consensus' => $attributes['is_consensus'],
            'student_vote' => $attributes['student_vote'],
            'decision' => $attributes['decision'],
            'student_benefit' => $attributes['student_benefit'],
            'order' => $attributes['order'],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'title' => $attributes['title'] === null ? null : (string) $vote->title,
            'note' => $attributes['note'] === null ? null : (string) $vote->note,
        ];
    }

    /** @return array<string, mixed> */
    public static function publicItem(AgendaItem $item): array
    {
        if ($item->is_private) {
            return self::redacted($item);
        }

        $public = Arr::only($item->toInternalArray(), [
            'id', 'meeting_id', 'order', 'title', 'type', 'description', 'student_position',
            'brought_by_students', 'start_time', 'end_time', 'main_vote', 'votes', 'is_private',
        ]);

        if (isset($public['votes'])) {
            $public['votes'] = array_map(self::publicVote(...), $public['votes']);
        }
        if (isset($public['main_vote'])) {
            $public['main_vote'] = self::publicVote($public['main_vote']);
        }

        return Arr::except($public, $item->template?->definition()->replacesStandardFields() ?? []);
    }

    /**
     * A vote's note is the recorder's own, so it never leaves Mano VU SA.
     *
     * @param  array<string, mixed>  $vote
     * @return array<string, mixed>
     */
    private static function publicVote(array $vote): array
    {
        return Arr::only($vote, ['id', 'title', 'is_main', 'is_consensus', 'student_vote', 'decision', 'student_benefit', 'order']);
    }

    /** @return array<string, mixed> */
    public static function publicMeeting(Meeting $meeting): array
    {
        return [
            ...Arr::only($meeting->toArray(), ['id', 'title', 'description', 'type', 'start_time', 'end_time', 'requires_student_perspective']),
            'outcome_summary' => Arr::only($meeting->outcomeSummary(), ['vote_alignment_status', 'outcome_positive', 'outcome_negative', 'outcome_neutral']),
            'agenda_items' => $meeting->agendaItems->map(fn (AgendaItem $item): array => self::publicItem($item))->all(),
        ];
    }

    /**
     * A body's meetings as list rows by academic year (from 1 September), in the order given. Only counts leave the
     * server: the questions themselves are on each meeting's page.
     *
     * @param  Collection<int, Meeting>  $meetings  with agendaItems.votes and institutions.types loaded
     * @return list<array{year: string, meetings: list<array{id: string, type: MeetingType|null, start_time: string, questions: int, agreed: int, decided: int}>}>
     */
    public static function publicMeetingYears(Collection $meetings): array
    {
        $years = [];

        foreach ($meetings as $meeting) {
            $start = $meeting->start_time;
            $firstYear = $start->month >= 9 ? $start->year : $start->year - 1;
            $year = $firstYear.'-'.($firstYear + 1);

            $years[$year] ??= ['year' => $year, 'meetings' => []];
            $years[$year]['meetings'][] = self::publicMeetingRow($meeting);
        }

        return array_values($years);
    }

    /**
     * @return array{id: string, type: MeetingType|null, start_time: string, questions: int, agreed: int, decided: int}
     */
    private static function publicMeetingRow(Meeting $meeting): array
    {
        $outcome = $meeting->outcomeSummary();

        return [
            'id' => (string) $meeting->id,
            'type' => $meeting->type,
            'start_time' => $meeting->start_time->toIso8601String(),
            'questions' => $meeting->agendaItems->count(),
            'agreed' => $outcome['outcome_aligned'],
            // A body without a student position can still have mixed votes; they say nothing about students.
            'decided' => $meeting->requiresStudentPerspective()
                ? $outcome['outcome_aligned'] + $outcome['outcome_misaligned'] + $outcome['outcome_mixed']
                : 0,
        ];
    }
}
