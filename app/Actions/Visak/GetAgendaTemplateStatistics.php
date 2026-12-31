<?php

namespace App\Actions\Visak;

use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Models\AgendaItemHandoff;
use App\Models\Institution;
use App\Models\Pivots\AgendaItem;
use App\Models\User;
use App\Services\AgendaItemPresenter;
use App\Services\Meetings\PendingAgendaItems;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Templated items may be private, so each viewer gets only those they may open, uncached. The title can name a person.
 *
 * @phpstan-type TemplateRecord array{title: string, url: string, date: string, institution: string, tenant_id: int|null, values: array<string, string|null>, decision: string|null, student_vote: string|null, passed: 'waiting'|'listed'|null}
 * @phpstan-type TemplateDimension array{key: string, label: string, options: list<array{value: string, label: string}>}
 * @phpstan-type TemplateStatistics array{key: string, label: string, dimensions: list<TemplateDimension>, items: list<TemplateRecord>, plain: int|null}
 */
class GetAgendaTemplateStatistics
{
    /**
     * @param  Collection<int, Institution>  $institutions
     * @return list<TemplateStatistics>
     */
    public static function execute(User $actor, Collection $institutions, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $institutions->load('types');
        $result = [];

        foreach (AgendaItemTemplate::cases() as $template) {
            $offering = $institutions->filter(fn (Institution $institution): bool => in_array($template, $institution->agendaTemplates(), true));
            if ($offering->isEmpty() || $from->gt($to)) {
                continue;
            }

            $items = fn (): Builder => self::votingItems($offering->modelKeys(), $from, $to);
            $schema = $template->definition()->schema();
            $groupable = $template->definition()->statisticsFields();
            $dimensions = [];
            foreach ($schema['fields'] as $field) {
                if (in_array($field['key'], $groupable, true)) {
                    $dimensions[] = [
                        'key' => $field['key'],
                        'label' => $field['label'],
                        'options' => array_map(fn (array $option): array => ['value' => $option['value'], 'label' => $option['label']], $field['options']),
                    ];
                }
            }

            $result[] = [
                'key' => $template->value,
                'label' => $template->label(),
                'dimensions' => $dimensions,
                'items' => self::records($actor, $items()->where('template', $template)->with(PendingAgendaItems::ITEM_RELATIONS)->get(), $offering, $groupable),
                'plain' => $template->definition()->countsPlainItems() ? $items()->whereNull('template')->count() : null,
            ];
        }

        return $result;
    }

    /**
     * @param  list<string>  $institutionIds
     * @return Builder<AgendaItem>
     */
    private static function votingItems(array $institutionIds, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        $timezone = config('app.timezone');

        return AgendaItem::query()
            ->where('type', AgendaItemType::Voting)
            ->whereHas('meeting', fn (Builder $meeting) => $meeting
                ->where('start_time', '>=', $from->startOfDay()->setTimezone($timezone))
                ->where('start_time', '<', $to->startOfDay()->addDay()->setTimezone($timezone))
                ->whereHas('institutions', fn (Builder $query) => $query->whereKey($institutionIds)));
    }

    /**
     * @param  Collection<int, AgendaItem>  $items
     * @param  Collection<int, Institution>  $offering
     * @param  list<string>  $groupable
     * @return list<TemplateRecord>
     */
    private static function records(User $actor, Collection $items, Collection $offering, array $groupable): array
    {
        $pending = app(PendingAgendaItems::class);
        $pending->preloadViewAccess($actor, $items);
        $readable = $items->filter(fn (AgendaItem $item): bool => AgendaItemPresenter::canRead($item, $actor));
        $passed = self::passedOn($pending, $readable->modelKeys());
        $records = [];

        foreach ($readable->sortBy([fn (AgendaItem $a, AgendaItem $b): int => [$a->meeting?->start_time, $a->id] <=> [$b->meeting?->start_time, $b->id]]) as $item) {
            $institution = $item->meeting?->institutions->first(fn (Institution $candidate): bool => $offering->contains('id', $candidate->id));
            if ($item->meeting === null || $institution === null) {
                continue;
            }

            $values = [];
            foreach ($groupable as $field) {
                $values[$field] = $item->template_data[$field] ?? null;
            }

            $decision = $item->sharedOutcomeValue('decision');
            $studentVote = $item->sharedOutcomeValue('student_vote');
            $records[] = [
                'title' => (string) $item->title,
                'url' => route('agendaItems.show', $item->id),
                'date' => $item->meeting->start_time->copy()->setTimezone('Europe/Vilnius')->toDateString(),
                'institution' => (string) $institution->name,
                'tenant_id' => $institution->tenant_id,
                'values' => $values,
                'decision' => is_string($decision) ? $decision : null,
                'student_vote' => is_string($studentVote) ? $studentVote : null,
                'passed' => $passed[$item->id] ?? null,
            ];
        }

        return $records;
    }

    /**
     * @param  list<string>  $itemIds
     * @return array<string, 'waiting'|'listed'>
     */
    private static function passedOn(PendingAgendaItems $pending, array $itemIds): array
    {
        $passed = [];
        foreach ($pending->waiting($pending->receiverIds(), $itemIds) as $entry) {
            $passed[$entry['item']->id] = 'waiting';
        }

        $listed = AgendaItemHandoff::query()->whereIn('origin_item_id', $itemIds)->whereHas('agendaItem.meeting')->pluck('origin_item_id');
        foreach ($listed as $id) {
            $passed[$id] = 'listed';
        }

        return $passed;
    }
}
