<?php

namespace App\Http\Requests;

use App\Actions\Responsibilities\GrantableResponsibilities;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Support\MorphMap;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

/**
 * A subtype inherits its ancestors' responsibilities, so moving a type is granting: whoever moves
 * it must be able to grant every responsibility its duties gain or lose.
 */
class DutyTypeRequest extends TypeAttributesRequest
{
    protected function typeClass(): string
    {
        return DutyType::class;
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $type = $this->route('type');

            if (! $type instanceof DutyType || ! $this->has('parent_id')) {
                return;
            }

            $newParentId = $this->filled('parent_id') ? (int) $this->input('parent_id') : null;

            if ($newParentId === $type->parent_id) {
                return;
            }

            $before = $this->inheritedGrants($type->parent_id);
            $after = $this->inheritedGrants($newParentId);
            $changed = $before->diffKeys($after)->merge($after->diffKeys($before));

            $ungrantable = $changed->map->role->unique('id')
                ->reject(fn (Role $role): bool => GrantableResponsibilities::allows($this->user(), $role))
                ->merge($this->rolesOutOfScope($type, $changed))
                ->unique('id');

            if ($ungrantable->isNotEmpty()) {
                $validator->errors()->add('parent_id', __('types.parent_changes_responsibilities', [
                    'responsibilities' => $ungrantable->map->displayTitle()->implode(', '),
                ]));
            }
        }];
    }

    /**
     * Keyed by responsibility and scope: the same responsibility for another padalinys is a different grant.
     *
     * @return Collection<string, ResponsibilityGrant>
     */
    private function inheritedGrants(?int $parentId): Collection
    {
        if ($parentId === null) {
            return collect();
        }

        return ResponsibilityGrant::query()
            ->where('grantee_type', MorphMap::alias(DutyType::class))
            ->whereIn('grantee_id', array_map(strval(...), DutyType::withAncestorIds([$parentId])))
            ->with('role')
            ->get()
            ->toBase()
            ->keyBy(fn (ResponsibilityGrant $grant): string => "{$grant->role_id}:{$grant->scope_type}:{$grant->scope_id}");
    }

    /**
     * Responsibilities the move would give or take for a scope the actor does not manage.
     *
     * @param  Collection<string, ResponsibilityGrant>  $changed
     * @return Collection<int, Role>
     */
    private function rolesOutOfScope(DutyType $type, Collection $changed): Collection
    {
        $scoped = $changed->whereNotNull('scope_type');

        if ($scoped->isEmpty()) {
            return collect();
        }

        $duties = Duty::query()->with('institution')
            ->whereHas('types', fn (Builder $types) => $types->whereKey(DutyType::withDescendantIds([$type->id])))
            ->get();

        return $scoped
            ->reject(fn (ResponsibilityGrant $grant): bool => $duties
                ->every(fn (Duty $duty): bool => GrantableResponsibilities::allowsInheritedScopes($this->user(), $duty, [$grant])))
            ->map->role->values();
    }
}
