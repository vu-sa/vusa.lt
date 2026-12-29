<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Institutions\MergeInstitutions;
use App\Enums\StudyLanguage;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\MergeCandidatesRequest;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\StudyProgram;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class MergeCandidateApiController extends ApiController
{
    public function index(MergeCandidatesRequest $request): JsonResponse
    {
        $type = (string) $request->validated('type');
        $sourceIds = collect($request->validated('source_ids'))->map(fn (mixed $id): string => (string) $id)->values();
        $searchQuery = (string) $request->validated('query');
        $actor = $this->requireAuth($request);
        if ($type === 'institutions') {
            return $this->institutionCandidates($actor, $sourceIds, $searchQuery, $request->validated('target_id'));
        }

        $modelClass = $this->modelClass($type);

        /** @var Collection<int, Model> $sources */
        $sources = $modelClass::query()->when($type === 'reservations', fn (Builder $query) => $query
            ->with(['users', 'resources', 'bookingItems', ...Reservation::TENANT_RELATIONS]))
            ->whereIn('id', $sourceIds)->get();

        if ($sources->count() !== $sourceIds->count()) {
            throw ValidationException::withMessages(['source_ids' => __('validation.exists', ['attribute' => 'source ids'])]);
        }

        if ($sources->contains(fn (Model $source): bool => ! $actor->can('delete', $source)
            || ($type === 'reservations' && ! $actor->can('view', $source)))) {
            return $this->jsonForbidden();
        }

        $candidates = $this->candidateQuery($type, $searchQuery)
            ->whereNotIn('id', $sourceIds)
            ->limit(100)
            ->get()
            ->filter(fn (Model $candidate): bool => $actor->can('update', $candidate)
                && ($type !== 'reservations' || $actor->can('view', $candidate)))
            ->take(20)
            ->map(fn (Model $candidate): array => $this->candidate($type, $candidate))
            ->values();

        return $this->jsonSuccess($candidates);
    }

    /** @param Collection<int, string> $sourceIds */
    private function institutionCandidates(User $actor, Collection $sourceIds, string $query, ?string $targetId): JsonResponse
    {
        $sources = Institution::query()->with('types')->whereKey($sourceIds->all())->get();
        if ($sources->count() !== $sourceIds->count()) {
            throw ValidationException::withMessages(['source_ids' => __('validation.exists', ['attribute' => 'source ids'])]);
        }
        if (! $sources->every(fn (Institution $source): bool => MergeInstitutions::mayMergeSource($actor, $source))) {
            return $this->jsonForbidden();
        }

        $tenantIds = $sources->pluck('tenant_id')->filter()->unique()->values();
        if ($tenantIds->count() > 1) {
            return $this->jsonSuccess([]);
        }
        $candidates = Institution::query()->notArchived()->with(['tenant:id,shortname', 'types'])
            ->when($tenantIds->isNotEmpty(), fn (Builder $builder) => $builder
                ->where(fn (Builder $tenant) => $tenant->whereNull('tenant_id')->orWhere('tenant_id', $tenantIds->first())))
            ->whereNotIn('id', $sourceIds)
            ->when($targetId !== null, fn (Builder $builder) => $builder->whereKey($targetId), fn (Builder $builder) => $builder
                ->where(fn (Builder $names) => $names
                    ->whereLike('name', "%{$query}%", false)
                    ->orWhereLike('short_name', "%{$query}%", false)
                    ->orWhereLike('alias', "%{$query}%", false)))
            ->orderBy('id')->limit(100)->get()
            ->filter(fn (Institution $candidate): bool => $actor->can('update', $candidate))
            ->take(20)
            ->map(fn (Institution $candidate): array => [
                'id' => $candidate->id,
                'label' => $candidate->name ?: $candidate->alias ?: $candidate->id,
                'context' => (string) $candidate->tenant?->shortname,
                'warnings' => $sources->flatMap(fn (Institution $source): array => MergeInstitutions::warnings($candidate, $source))
                    ->unique()->values()->all(),
            ])->values();

        return $this->jsonSuccess($candidates);
    }

    /** @return class-string<Model> */
    private function modelClass(string $type): string
    {
        return match ($type) {
            'users' => User::class,
            'reservations' => Reservation::class,
            'duties' => Duty::class,
            'study-programs' => StudyProgram::class,
            'tags' => Tag::class,
            default => throw new \InvalidArgumentException("Unknown merge candidate type: {$type}"),
        };
    }

    /** @return Builder<Duty>|Builder<Reservation>|Builder<StudyProgram>|Builder<Tag>|Builder<User> */
    private function candidateQuery(string $type, string $query): Builder
    {
        return match ($type) {
            'users' => User::query()->where(fn (Builder $builder) => $builder
                ->whereLike('name', "%{$query}%", false)
                ->orWhereLike('email', "%{$query}%", false))->orderBy('name'),
            'reservations' => Reservation::query()->with(['users', 'resources.media', ...Reservation::TENANT_RELATIONS])
                ->whereLike('name', "%{$query}%", false)->orderBy('name')->orderBy('id'),
            'duties' => Duty::query()->with('institution:id,name')->whereLike('name', "%{$query}%", false)->orderBy('name'),
            'study-programs' => StudyProgram::query()->with('tenant:id,shortname')->whereLike('name', "%{$query}%", false)->orderBy('name'),
            'tags' => Tag::query()->where(fn (Builder $builder) => $builder
                ->whereLike('name', "%{$query}%", false)
                ->orWhereLike('alias', "%{$query}%", false))->orderBy('alias'),
            default => throw new \InvalidArgumentException("Unknown merge candidate type: {$type}"),
        };
    }

    /** @return array{id: string|int, label: string, context: string|null, photos?: list<string>, languages?: list<StudyLanguage>|null} */
    private function candidate(string $type, Model $candidate): array
    {
        return match ($type) {
            'users' => [
                'id' => $candidate->getKey(),
                'label' => $candidate instanceof User ? $candidate->name : '',
                'context' => $candidate instanceof User ? $candidate->email : null,
            ],
            'reservations' => $this->reservationCandidate($candidate),
            'duties' => [
                'id' => $candidate->getKey(),
                'label' => $candidate instanceof Duty ? $this->localized($candidate->name) : '',
                'context' => $candidate instanceof Duty ? $candidate->institution?->name : null,
            ],
            'study-programs' => [
                'id' => $candidate->getKey(),
                'label' => $candidate instanceof StudyProgram ? $candidate->name : '',
                'context' => $candidate instanceof StudyProgram ? $candidate->tenant->shortname : null,
                'languages' => $candidate instanceof StudyProgram ? $candidate->languages?->values()->all() : null,
            ],
            'tags' => [
                'id' => $candidate->getKey(),
                'label' => $candidate instanceof Tag ? $this->localized($candidate->name) : '',
                'context' => $candidate instanceof Tag ? $candidate->alias : null,
            ],
            default => throw new \InvalidArgumentException("Unknown merge candidate type: {$type}"),
        };
    }

    /** @return array{id: string|int, label: string, context: string|null, photos: list<string>} */
    private function reservationCandidate(Model $candidate): array
    {
        if (! $candidate instanceof Reservation) {
            return ['id' => $candidate->getKey(), 'label' => '', 'context' => null, 'photos' => []];
        }

        return [
            'id' => $candidate->getKey(),
            'label' => $candidate->name,
            'context' => $candidate->start_time->format('Y-m-d').' – '.$candidate->end_time->format('Y-m-d'),
            'photos' => $candidate->resources->map(fn (Resource $resource): ?string => $resource->imageData('images')['thumb'] ?? null)->filter()->values()->all(),
        ];
    }

    private function localized(mixed $value): string
    {
        if (is_array($value)) {
            return (string) ($value[app()->getLocale()] ?? $value['lt'] ?? $value['en'] ?? '');
        }

        return (string) $value;
    }
}
