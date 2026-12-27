<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasArchive
{
    public function initializeHasArchive(): void
    {
        $this->mergeCasts(['archived_at' => 'datetime']);
        $this->append(['is_active', 'is_archived']);
    }

    /** A partial select cannot tell the state, so it does not claim one. */
    #[\Override]
    protected function getArrayableAppends()
    {
        $appends = parent::getArrayableAppends();

        return array_key_exists('archived_at', $this->attributes)
            ? $appends
            : array_diff_key($appends, ['is_active' => true, 'is_archived' => true]);
    }

    /** Fetches a column a partial select left out: a missing archived_at must never read as "not archived". */
    protected function loadMissingColumn(string $column): void
    {
        if ($this->exists && ! array_key_exists($column, $this->attributes)) {
            $this->attributes[$column] = $this->newQueryWithoutScopes()->whereKey($this->getKey())->toBase()->value($column);
            $this->syncOriginalAttribute($column);
        }
    }

    public function isArchived(): bool
    {
        $this->loadMissingColumn('archived_at');

        return $this->archived_at !== null;
    }

    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull($this->qualifyColumn('archived_at'));
    }

    public function scopeNotArchived(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('archived_at'));
    }

    /** The state for payloads, which must not query for each row. */
    protected function serializedArchiveState(): bool
    {
        return $this->isArchived();
    }

    // Transitional(archive): remove when the admin client no longer reads is_active.
    protected function isActive(): Attribute
    {
        return Attribute::get(fn (): bool => ! $this->serializedArchiveState());
    }

    public function getIsArchivedAttribute(): bool
    {
        return $this->serializedArchiveState();
    }
}
