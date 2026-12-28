<?php

namespace App\Actions\Trash;

use App\Models\Calendar;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
use App\Support\TrashCollections;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * What else in the trash belongs to the records being restored, as a tree to choose from.
 *
 * @phpstan-type RelatedNode array{collection: string, id: string, name: string, context: string|null, deleted_at: string|null, start_date: string|null, end_date: string|null, gives_access: bool, ticked: bool, required: bool, children: list<array<string, mixed>>}
 */
final class ResolveRelatedTrash
{
    /** Collections that can have something to offer; `useRestoreWithRelated.ts` lists the same. */
    public const array COLLECTIONS = ['calendar', 'duties', 'dutyTypes', 'institutions', 'institutionTypes', 'meetings', 'news', 'pages', 'users'];

    public const int LIMIT = 100;

    /** @var array<string, true> */
    private array $rootKeys = [];

    /** @var array<string, true> */
    private array $offered = [];

    /** @var array<string, true> */
    private array $omitted = [];

    private function __construct(private readonly User $actor) {}

    /**
     * Records the actor may not restore are left out.
     *
     * @param  Collection<int, Model>  $roots
     * @return array{items: list<RelatedNode>, omitted: int}
     */
    public static function execute(Collection $roots, User $actor): array
    {
        $resolver = new self($actor);

        foreach ($roots as $root) {
            $resolver->rootKeys[self::key($root)] = true;
        }

        $items = [];
        foreach ($roots as $root) {
            foreach ($resolver->relatedTo($root) as $node) {
                // Two roots may share a record, e.g. the holder of two duties.
                $items[$node['collection'].':'.$node['id']] ??= $node;
            }
        }

        return ['items' => array_values($items), 'omitted' => count($resolver->omitted)];
    }

    /**
     * Whether a choice from the tree holds together: each record is offered under something that
     * comes back, and brings what it cannot live without.
     *
     * @param  list<RelatedNode>  $items
     * @param  list<string>  $chosen  `collection:id`
     */
    public static function accepts(array $items, array $chosen): bool
    {
        $reached = [];

        return self::walk($items, array_fill_keys($chosen, true), $reached) && count($reached) === count(array_unique($chosen));
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, true>  $chosen
     * @param  array<string, true>  $reached
     */
    private static function walk(array $items, array $chosen, array &$reached): bool
    {
        foreach ($items as $item) {
            $key = $item['collection'].':'.$item['id'];

            if (! isset($chosen[$key])) {
                if ($item['required']) {
                    return false;
                }

                continue;
            }

            $reached[$key] = true;

            if (! self::walk($item['children'], $chosen, $reached)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<RelatedNode> */
    private function relatedTo(Model $root): array
    {
        return match (true) {
            $root instanceof Institution => [
                ...$this->dutiesOf($root),
                ...$this->meetingsOf($root),
                ...$this->types($root->types()->onlyTrashed()->get()),
            ],
            $root instanceof Duty => [
                ...$this->institutionOf($root),
                ...$this->peopleOf($root),
                ...$this->types($root->types()->onlyTrashed()->get()),
            ],
            $root instanceof User => $this->dutiesHeldBy($root),
            $root instanceof Meeting => [...$this->institutionsOf($root), ...$this->calendarEventOf($root)],
            $root instanceof Calendar => $this->meetingOf($root),
            $root instanceof News, $root instanceof Page => $this->otherLanguageOf($root),
            $root instanceof DutyType => $this->dutiesOfType($root),
            $root instanceof InstitutionType => $this->institutionsOfType($root),
            default => [],
        };
    }

    /** @return list<RelatedNode> */
    private function dutiesOf(Institution $institution): array
    {
        $nodes = [];
        foreach ($institution->duties()->onlyTrashed()->orderBy('order')->get() as $duty) {
            $nodes[] = $this->dutyNode($duty, $institution, ticked: true, withRelated: true);
        }

        return $this->present($nodes);
    }

    /** @return list<RelatedNode> */
    private function dutiesHeldBy(User $user): array
    {
        $nodes = [];
        foreach ($user->duties()->onlyTrashed()->get()->unique('id') as $duty) {
            $nodes[] = $this->dutyNode($duty, null, ticked: false, withRelated: false);
        }

        return $this->present($nodes);
    }

    /** @return list<RelatedNode> */
    private function dutiesOfType(DutyType $type): array
    {
        $nodes = [];
        foreach ($type->duties()->onlyTrashed()->get() as $duty) {
            $nodes[] = $this->dutyNode($duty, null, ticked: false, withRelated: false);
        }

        return $this->present($nodes);
    }

    /** @return RelatedNode|null */
    private function dutyNode(Duty $duty, ?Institution $parent, bool $ticked, bool $withRelated): ?array
    {
        $institution = $parent ?? $duty->institution()->withTrashed()->with('tenant')->first();
        $children = [];

        if ($institution !== null && $institution->trashed() && $parent === null && ! $this->isRoot($institution)) {
            $children = $this->present([$this->node($institution, ticked: true, required: true)]);

            // Without its institution the duty would come back belonging to nobody.
            if ($children === []) {
                return null;
            }
        }

        $allowed = $this->allows((clone $duty)->setRelation('institution', $institution === null ? null : self::alive($institution)));
        $context = $parent === null && $institution !== null ? (string) $institution->name : null;
        $node = $this->node($duty, ticked: $ticked, context: $context, allowed: $allowed, children: $children);

        if ($node !== null && $withRelated) {
            $node['children'] = [...$children, ...$this->peopleOf($duty), ...$this->types($duty->types()->onlyTrashed()->get())];
        }

        return $node;
    }

    /** @return list<RelatedNode> */
    private function institutionOf(Duty $duty): array
    {
        $institution = $duty->institution()->onlyTrashed()->first();

        return $institution === null ? [] : $this->present([$this->node($institution, ticked: true, required: true)]);
    }

    /** @return list<RelatedNode> */
    private function institutionsOfType(InstitutionType $type): array
    {
        $nodes = [];
        foreach ($type->institutions()->onlyTrashed()->get() as $institution) {
            $nodes[] = $this->node($institution, ticked: false);
        }

        return $this->present($nodes);
    }

    /** @return list<RelatedNode> */
    private function institutionsOf(Meeting $meeting): array
    {
        $required = $meeting->institutions()->doesntExist();
        $nodes = [];
        foreach ($meeting->institutions()->withTrashed()->whereNotNull('institutions.deleted_at')->get() as $institution) {
            $nodes[] = $this->node($institution, ticked: true, required: $required);
        }

        return $this->present($nodes);
    }

    /** @return list<RelatedNode> */
    private function peopleOf(Duty $duty): array
    {
        $terms = $duty->dutiables()
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->whereIn('dutiable_id', User::onlyTrashed()->select('id'))
            ->orderByDesc('start_date')
            ->get()
            ->groupBy('dutiable_id');

        if ($terms->isEmpty()) {
            return [];
        }

        $people = User::onlyTrashed()->whereKey($terms->keys())->orderBy('name')->get();
        $tenants = $this->tenantsEverServed($people);
        $nodes = [];

        foreach ($people as $person) {
            /** @var Collection<int, Dutiable> $held */
            $held = $terms->get($person->id);
            $running = $held->first(fn (Dutiable $term): bool => $term->end_date === null || $term->end_date->gte(today()));

            $nodes[] = $this->node(
                $person,
                ticked: false,
                term: $running ?? $held->first(),
                givesAccess: $running !== null,
                allowed: $this->allows((clone $person)->setRelation('tenants', $tenants[$person->id] ?? new Collection)),
            );
        }

        return $this->present($nodes);
    }

    /**
     * Deleted duties and institutions count too, so a person who also served another padalinys
     * stays out of reach of this one.
     *
     * @param  Collection<int, User>  $people
     * @return array<string, Collection<int, Tenant>>
     */
    private function tenantsEverServed(Collection $people): array
    {
        $rows = Dutiable::query()->toBase()
            ->join('duties', 'duties.id', '=', 'dutiables.duty_id')
            ->join('institutions', 'institutions.id', '=', 'duties.institution_id')
            ->where('dutiables.dutiable_type', MorphMap::alias(User::class))
            ->whereIn('dutiables.dutiable_id', $people->modelKeys())
            ->distinct()
            ->get(['dutiables.dutiable_id as user_id', 'institutions.tenant_id']);
        $tenants = Tenant::query()->whereKey($rows->pluck('tenant_id')->unique())->get()->keyBy('id');

        $served = [];
        foreach ($rows as $row) {
            $tenant = $tenants->get($row->tenant_id);
            if ($tenant !== null) {
                ($served[$row->user_id] ??= new Collection)->push($tenant);
            }
        }

        return $served;
    }

    /** @return list<RelatedNode> */
    private function meetingsOf(Institution $institution): array
    {
        $nodes = [];
        foreach ($institution->meetings()->onlyTrashed()->with('institutions.tenant')->orderByDesc('start_time')->get() as $meeting) {
            $bodies = $meeting->institutions->push(self::alive($institution));
            $nodes[] = $this->meetingNode($meeting, $bodies, $this->calendarEventOf($meeting));
        }

        return $this->present($nodes);
    }

    /** @return list<RelatedNode> */
    private function meetingOf(Calendar $event): array
    {
        $meeting = $event->meeting()->onlyTrashed()->first();

        if ($meeting === null) {
            return [];
        }

        $institutions = $this->institutionsOf($meeting);
        $live = $meeting->institutions()->with('tenant')->get();

        if ($live->isEmpty() && $institutions === []) {
            return [];
        }

        $bodies = $live->isNotEmpty() ? $live : $meeting->institutions()->withTrashed()->whereNotNull('institutions.deleted_at')->with('tenant')->get();

        return $this->present([$this->meetingNode($meeting, $bodies, $institutions)]);
    }

    /**
     * @param  Collection<int, Institution>  $bodies  the institutions that are live once the meeting is back
     * @param  list<RelatedNode>  $children
     * @return RelatedNode|null
     */
    private function meetingNode(Meeting $meeting, Collection $bodies, array $children): ?array
    {
        $judged = (clone $meeting)
            ->setRelation('institutions', $bodies)
            ->setRelation('tenants', new Collection($bodies->pluck('tenant')->filter()->unique('id')->values()->all()));

        return $this->node($meeting, ticked: false, allowed: $this->allows($judged), children: $children);
    }

    /** @return list<RelatedNode> */
    private function calendarEventOf(Meeting $meeting): array
    {
        $event = $meeting->calendarEvent()->onlyTrashed()->first();

        return $event === null ? [] : $this->present([$this->node($event, ticked: true)]);
    }

    /** @return list<RelatedNode> */
    private function otherLanguageOf(News|Page $record): array
    {
        // Deleting one version clears the other's pointer, so only one side may still remember the pair.
        $other = $record::onlyTrashed()
            ->where(fn (Builder $query) => $query->whereKey($record->other_lang_id)->orWhere('other_lang_id', $record->getKey()))
            ->whereKeyNot($record->getKey())
            ->first();

        return $other === null ? [] : $this->present([$this->node($other, ticked: true, context: mb_strtoupper((string) $other->lang))]);
    }

    /**
     * @param  Collection<int, DutyType>|Collection<int, InstitutionType>  $types
     * @return list<RelatedNode>
     */
    private function types(Collection $types): array
    {
        $nodes = [];
        foreach ($types as $type) {
            $nodes[] = $this->node($type, ticked: false, givesAccess: $type instanceof DutyType);
        }

        return $this->present($nodes);
    }

    /**
     * @param  list<RelatedNode>  $children
     * @return RelatedNode|null null when it is already coming back, out of reach or over the limit
     */
    private function node(
        Model $record,
        bool $ticked,
        bool $required = false,
        ?string $context = null,
        ?Dutiable $term = null,
        bool $givesAccess = false,
        ?bool $allowed = null,
        array $children = [],
    ): ?array {
        $key = self::key($record);

        if ($this->isRoot($record) || ! ($allowed ?? $this->allows($record))) {
            return null;
        }

        if (! $required && ! isset($this->offered[$key]) && count($this->offered) >= self::LIMIT) {
            $this->omitted[$key] = true;

            return null;
        }

        $this->offered[$key] = true;
        $deletedAt = $record->getAttribute('deleted_at');

        return [
            'collection' => self::collection($record),
            'id' => (string) $record->getKey(),
            'name' => (string) ($record->getAttribute('name') ?? $record->getAttribute('title')),
            'context' => $context,
            'deleted_at' => $deletedAt instanceof CarbonInterface ? $deletedAt->toIso8601String() : null,
            'start_date' => $term?->start_date?->toDateString(),
            'end_date' => $term?->end_date?->toDateString(),
            'gives_access' => $givesAccess,
            'ticked' => $ticked,
            'required' => $required,
            'children' => $children,
        ];
    }

    /**
     * @param  list<RelatedNode|null>  $nodes
     * @return list<RelatedNode>
     */
    private function present(array $nodes): array
    {
        return array_values(array_filter($nodes));
    }

    private function allows(Model $record): bool
    {
        return $this->actor->can('restore', $record);
    }

    private function isRoot(Model $record): bool
    {
        return isset($this->rootKeys[self::key($record)]);
    }

    /** The institution as it will be once restored: a duty and a meeting take their padalinys only from a live one. */
    private static function alive(Institution $institution): Institution
    {
        $alive = clone $institution->loadMissing('tenant');
        $alive->setAttribute('deleted_at', null);

        return $alive;
    }

    private static function collection(Model $record): string
    {
        return (string) array_search($record::class, TrashCollections::MODELS, true);
    }

    private static function key(Model $record): string
    {
        return self::collection($record).':'.$record->getKey();
    }
}
