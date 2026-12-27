<?php

namespace App\Policies;

use App\Enums\CRUDEnum;
use App\Models\User;
use App\Policies\Traits\HasCommonChecks;
use App\Services\ModelAuthorizer;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Base policy class for most models in the application.
 *
 * This class provides common authorization checks for tenant-based models,
 * supporting the hierarchical permission structure of the application.
 */
class ModelPolicy
{
    use HasCommonChecks;

    /**
     * The resource segment of this policy's permissions. Derived from the class name
     * (`QuickLinkPolicy` → `quickLinks`); set it only when the two differ.
     */
    protected ?string $pluralModelName = null;

    public function __construct(public ModelAuthorizer $authorizer)
    {
        $this->pluralModelName ??= Str::plural(Str::camel(Str::beforeLast(class_basename(static::class), 'Policy')));
    }

    /**
     * The resource segment of this policy's permissions, e.g. `news` in `news.update.padalinys`.
     */
    public function resourceName(): ?string
    {
        return $this->pluralModelName ?: null;
    }

    /**
     * Standard view method that most models will use.
     * Override in child classes when needed.
     *
     * @param  User  $user  The user performing the action
     * @param  Model  $model  The model being accessed
     * @return bool Whether access is permitted
     */
    public function view(User $user, Model $model): bool
    {
        return $this->commonChecker($user, $model, CRUDEnum::READ->label());
    }

    /**
     * Standard update method that most models will use.
     * Override in child classes when needed.
     *
     * @param  User  $user  The user performing the action
     * @param  Model  $model  The model being updated
     * @return bool Whether update is permitted
     */
    public function update(User $user, Model $model): bool
    {
        return $this->commonChecker($user, $model, CRUDEnum::UPDATE->label());
    }

    /**
     * Standard delete method that most models will use.
     * Override in child classes when needed.
     *
     * @param  User  $user  The user performing the action
     * @param  Model  $model  The model being deleted
     * @return bool Whether deletion is permitted
     */
    public function delete(User $user, Model $model): Response|bool
    {
        return $this->commonChecker($user, $model, CRUDEnum::DELETE->label());
    }

    /**
     * Standard forceDelete method for soft-deletable models.
     *
     * Permanent deletion is gated by its own `{resource}.forceDelete.{scope}` permission,
     * which is seeded only for soft-deletable models and never at the "own" scope.
     *
     * @param  User  $user  The user performing the action
     * @param  Model  $model  The model being force-deleted
     * @return bool Whether force deletion is permitted
     */
    public function forceDelete(User $user, Model $model): bool
    {
        return $this->commonChecker($user, $model, CRUDEnum::FORCE_DELETE->label());
    }

    public function archive(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    public function unarchive(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }
}
