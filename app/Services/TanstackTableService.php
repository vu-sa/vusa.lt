<?php

namespace App\Services;

use App\Contracts\Archivable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TanstackTableService
{
    /** @var array<string, array<string, int>> */
    private array $columns = [];

    /**
     * Apply sorting to a query builder from Tanstack Table sorting format
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The query builder to apply sorting to
     * @param  array  $sorting  Tanstack Table format sorting array: [{"id":"name","desc":true}]
     * @return Builder<TModel>
     */
    public function applySorting(Builder $query, array $sorting): Builder
    {
        if (empty($sorting)) {
            return $query;
        }

        // Track added joins to avoid duplicates
        $addedJoins = [];

        foreach ($sorting as $sort) {
            if (isset($sort['id']) && isset($sort['desc'])) {
                // Check if it's a direct column or a relationship column
                if (str_contains($sort['id'], '.')) {
                    // Handle relationship sort with proper join
                    [$relation, $column] = explode('.', $sort['id'], 2);
                    $model = $query->getModel();

                    $relationObj = $this->resolveRelation($model, $relation);

                    if ($relationObj instanceof Relation && $this->hasColumn($relationObj->getRelated()->getTable(), $column)) {
                        $relatedTable = $relationObj->getRelated()->getTable();

                        // Handle different relationship types
                        if ($relationObj instanceof BelongsTo) {
                            $foreignKey = $relationObj->getForeignKeyName();
                            $ownerKey = $relationObj->getOwnerKeyName();

                            // Generate a unique join name to avoid conflicts
                            $joinName = "{$relatedTable}_sort";

                            // Only add join if not already added
                            if (! in_array($joinName, $addedJoins)) {
                                // Without an explicit select, the joined table's `id` would overwrite the model's.
                                if ($query->getQuery()->columns === null) {
                                    $query->select("{$model->getTable()}.*");
                                }

                                $query->leftJoin(
                                    "{$relatedTable} as {$joinName}",
                                    "{$model->getTable()}.{$foreignKey}",
                                    '=',
                                    "{$joinName}.{$ownerKey}"
                                );
                                $addedJoins[] = $joinName;
                            }
                        } else {
                            // A has-many join would repeat parent rows, so only BelongsTo relations sort.
                            continue;
                        }

                        // Apply sorting
                        $query->orderBy("{$joinName}.{$column}", $sort['desc'] ? 'desc' : 'asc');
                    }
                } else {
                    $column = $this->resolveDirectSortColumn($query, (string) $sort['id']);

                    if ($column !== null) {
                        $query->orderBy($column, $sort['desc'] ? 'desc' : 'asc');
                    }
                }
            }
        }

        return $query;
    }

    /**
     * Apply filtering to a query builder from Tanstack Table filter format
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The query builder to apply filters to
     * @param  array  $filters  Tanstack Table format filters object: {"type.id":[1,2],"status":["active"]}
     * @return Builder<TModel>
     */
    public function applyFiltering(Builder $query, array $filters): Builder
    {
        foreach ($filters as $key => $value) {
            // Skip empty filters
            if ($value === null || (is_array($value) && empty($value))) {
                continue;
            }

            $this->applyFilter($query, $key, $value);
        }

        return $query;
    }

    /**
     * Apply global search to a query builder
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The query builder to apply search to
     * @param  string|null  $searchText  The text to search for
     * @param  array  $searchableColumns  The columns to search in
     * @return Builder<TModel>
     */
    public function applyGlobalSearch(Builder $query, ?string $searchText, array $searchableColumns = []): Builder
    {
        if (empty($searchText) || empty($searchableColumns)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($searchText, $searchableColumns): void {
            foreach ($searchableColumns as $column) {
                if (Str::contains($column, '.')) {
                    // Handle relationship columns
                    $parts = explode('.', $column, 2);
                    $relation = $parts[0];
                    $relatedColumn = $parts[1];

                    $q->orWhereHas($relation, function (Builder $subQ) use ($relatedColumn, $searchText): void {
                        $this->applyColumnSearch($subQ, $relatedColumn, $searchText);
                    });
                } else {
                    // Handle direct columns
                    $this->applyColumnSearch($q, $column, $searchText, 'or');
                }
            }
        });
    }

    /**
     * Apply search to a specific column, handling JSON columns for translatable fields
     */
    protected function applyColumnSearch(Builder $query, string $column, string $searchText, string $boolean = 'and'): void
    {
        $model = $query->getModel();

        if (method_exists($model, 'isTranslatableAttribute') && $model->isTranslatableAttribute($column)) {
            $query->where(function (Builder $q) use ($column, $searchText): void {
                $q->whereTranslationLike($column, $searchText);
            }, null, null, $boolean);
        } else {
            $query->whereLike($column, "%{$searchText}%", false, $boolean);
        }
    }

    /**
     * Apply tenant-based access restrictions to a query
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The query builder
     * @param  string  $tenantRelation  The relationship name pointing to the tenant
     * @param  string  $permission  The permission to check
     * @param  ModelAuthorizer  $authorizer  The authorizer service
     * @return Builder<TModel>
     */
    public function applyTenantRestrictions(
        Builder $query,
        string $tenantRelation,
        string $permission,
        ModelAuthorizer $authorizer
    ): Builder {
        $user = User::find(Auth::id());
        $scope = $authorizer->scope($user, $permission);

        if ($scope->isAllScope || $user->isSuperAdmin()) {
            return $query;
        }

        return $query->whereHas($tenantRelation, function (Builder $q) use ($tenantRelation, $scope): void {
            $columnName = $tenantRelation === 'tenants' ? 'tenants.id' : 'id';
            $q->whereIn($columnName, $scope->tenantIds());
        });
    }

    /**
     * Determine whether the query's model is soft-deletable.
     *
     * Uses class_uses_recursive because models may pick the trait up from a
     * parent class or a composing trait, which plain class_uses would miss.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The query builder
     */
    public function isSoftDeletable(Builder $query): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($query->getModel()), true);
    }

    /**
     * Restrict the query to soft-deleted records only.
     *
     * When $showDeleted is false the query is returned untouched, so the model's
     * SoftDeletingScope keeps hiding trashed rows as usual.
     *
     * Note: withTrashed()/onlyTrashed() are registered by SoftDeletingScope as
     * Builder *macros*, not real methods, so they must never be probed with
     * method_exists() — that check always fails and silently disables the filter.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The query builder
     * @param  bool  $showDeleted  Whether to show only soft-deleted records
     * @return Builder<TModel>
     */
    public function applySoftDeleteFilter(Builder $query, bool $showDeleted = false): Builder
    {
        if (! $showDeleted || ! $this->isSoftDeletable($query)) {
            return $query;
        }

        return $query->onlyTrashed(); // @phpstan-ignore method.notFound
    }

    /**
     * Count the soft-deleted records matching an already-filtered query.
     *
     * The query is cloned so tenant/permission scoping is preserved while the
     * caller's builder stays untouched. Returns 0 for models without soft deletes.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The scoped query builder
     */
    public function getTrashedCount(Builder $query): int
    {
        if (! $this->isSoftDeletable($query)) {
            return 0;
        }

        return (clone $query)->onlyTrashed()->toBase()->getCountForPagination(); // @phpstan-ignore method.notFound
    }

    /**
     * Apply permission-based filtering using the ModelAuthorizer
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query  The query builder
     * @param  string  $tenantRelation  The relation name that connects to the tenant
     * @param  string  $permission  The permission string to check
     * @param  ModelAuthorizer  $authorizer  The authorizer service
     * @param  (\Closure(Builder<TModel>): void)|null  $orInclude  Escape hatch for rows that
     *                                                             are unreachable through the tenant relation and would
     *                                                             otherwise be invisible to everyone (see UserController::index)
     * @return Builder<TModel>
     */
    public function applyPermissionFiltering(
        Builder $query,
        string $tenantRelation,
        string $permission,
        ModelAuthorizer $authorizer,
        ?\Closure $orInclude = null
    ): Builder {
        $user = auth()->user();

        if ($user?->isSuperAdmin()) {
            return $query;
        }

        $scope = $authorizer->scope($user, $permission);

        if ($scope->isAllScope) {
            return $query;
        }

        // This runs *after* search, filters and the soft-delete toggle, so the tenant
        // constraint and the escape hatch have to be ORed inside a single nested
        // group. A top-level orWhere would let escape-hatch rows past every filter.
        return $query->where(function (Builder $outer) use ($tenantRelation, $scope, $orInclude): void {
            $outer->whereHas($tenantRelation, function (Builder $q) use ($tenantRelation, $scope): void {
                $columnName = $tenantRelation === 'tenants' ? 'tenants.id' : 'id';
                $q->whereIn($columnName, $scope->tenantIds());
            });

            if ($orInclude) {
                $orInclude($outer);
            }
        });
    }

    /**
     * Apply a specific filter to the query
     */
    protected function applyFilter(Builder $query, string $key, mixed $value): void
    {
        $modelTable = $query->getModel()->getTable();

        // Handle relationship filters (e.g., 'tenant.id')
        if (Str::contains($key, '.')) {
            $parts = explode('.', $key, 2);
            $relation = $parts[0];
            $column = $parts[1];

            $relationObj = $this->resolveRelation($query->getModel(), $relation);

            // Both the relation and the column come from the request, so the
            // column must exist on the related table before it may be used.
            if (! $relationObj instanceof Relation || ! $this->hasColumn($relationObj->getRelated()->getTable(), $column)) {
                return;
            }

            $query->whereHas($relation, function (Builder $q) use ($column, $value): void {
                if (is_array($value)) {
                    $q->whereIn($column, $value);
                } elseif (is_string($value)) {
                    // Handle string values (text search) - case-insensitive
                    $q->whereLike($column, "%{$value}%");
                } else {
                    $q->where($column, $value);
                }
            });

            return;
        }

        // Transitional(archive): remove is_active when the admin client filters by is_archived.
        if ($query->getModel() instanceof Archivable && in_array($key, ['is_active', 'is_archived'], true)) {
            $values = array_unique(array_map(
                fn ($item) => filter_var($item, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
                (array) $value,
            ), SORT_REGULAR);

            if (count($values) === 1 && $values[0] !== null) {
                $query->scopes($values[0] === ($key === 'is_archived') ? 'archived' : 'notArchived');
            }

            return;
        }

        // Handle direct column filters
        if ($this->hasColumn($modelTable, $key)) {
            if (is_array($value)) {
                // Handle array values (multi-select)
                $query->whereIn($key, $value);
            } elseif (is_string($value)) {
                // Handle string values (text search) - case-insensitive
                $query->whereLike($key, "%{$value}%");
            } elseif ($value instanceof \DateTimeInterface) {
                // Handle date values
                $query->whereDate($key, $value);
            } elseif (is_bool($value)) {
                // Handle boolean values
                $query->where($key, $value);
            } else {
                // Default equality check
                $query->where($key, $value);
            }
        }
    }

    /**
     * Map a frontend sort column ID to a database column
     */
    protected function mapSortColumn($model, string $key): ?string
    {
        $modelTable = $model->getTable();

        // Allow sorting by actual table columns
        if ($this->hasColumn($modelTable, $key)) {
            return $key;
        }

        // Handle relationship sorts (e.g., tenant.name)
        if (Str::contains($key, '.')) {
            $parts = explode('.', $key, 2);
            $relation = $parts[0];
            $column = $parts[1];

            $relationObj = $this->resolveRelation($model, $relation);

            if ($relationObj instanceof Relation) {
                $relatedTable = $relationObj->getRelated()->getTable();

                if ($this->hasColumn($relatedTable, $column)) {
                    return "{$relatedTable}.{$column}";
                }
            }
        }

        return null;
    }

    /**
     * A request-supplied sort id resolves only to a column of the model's table (qualified, as
     * relation sorts add joins; translatable ones by the current locale) or an alias the query
     * selects, such as a `withCount` result.
     *
     * @param  Builder<covariant Model>  $query
     */
    protected function resolveDirectSortColumn(Builder $query, string $id): ?string
    {
        $model = $query->getModel();
        $table = $model->getTable();

        if ($this->hasColumn($table, $id)) {
            $isTranslatable = method_exists($model, 'isTranslatableAttribute') && $model->isTranslatableAttribute($id);

            return $isTranslatable ? "{$table}.{$id}->".app()->getLocale() : "{$table}.{$id}";
        }

        $grammar = $query->getQuery()->getGrammar();

        foreach ($query->getQuery()->columns ?? [] as $selected) {
            $expression = $selected instanceof Expression ? (string) $selected->getValue($grammar) : (string) $selected;

            if (preg_match('/\s+as\s+[`"]?'.preg_quote($id, '/').'[`"]?$/i', $expression) === 1) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Resolve a request-supplied relation name to an Eloquent relation. Only public instance
     * methods declaring a Relation return type are invoked, so a request key cannot run any
     * other model method (`delete()`, a query helper, a future side-effecting method).
     */
    protected function resolveRelation(Model $model, string $relation): ?Relation
    {
        if (! method_exists($model, $relation)) {
            return null;
        }

        $method = new \ReflectionMethod($model, $relation);
        $returnType = $method->getReturnType();

        if (! $method->isPublic()
            || $method->isStatic()
            || $method->getNumberOfRequiredParameters() > 0
            || ! $returnType instanceof \ReflectionNamedType
            || $returnType->isBuiltin()
            || ! is_a($returnType->getName(), Relation::class, true)
        ) {
            return null;
        }

        try {
            $result = $model->{$relation}();
        } catch (\Throwable) {
            return null;
        }

        return $result instanceof Relation ? $result : null;
    }

    /**
     * Column listings are memoized per table: sort and filter keys check columns repeatedly, and
     * each Schema::hasColumn() call is a separate information_schema query.
     */
    protected function hasColumn(string $table, string $column): bool
    {
        $this->columns[$table] ??= array_flip(Schema::getColumnListing($table));

        return isset($this->columns[$table][$column]);
    }
}
