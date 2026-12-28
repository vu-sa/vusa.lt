<?php

namespace App\Models;

use App\Models\Pivots\AgendaItem;
use App\Services\ActivityRootResolver;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Extends Spatie's Activity model to add the "root subject" roll-up: every
 * activity also points at the top of its model tree (e.g. a Vote's root is
 * its Meeting), so a single indexed query can return a whole tree's history.
 *
 * See App\Support\ActivityRoots for which models roll up to which parent.
 *
 * Registered as config('activitylog.activity_model') so Spatie's LogsActivity
 * trait creates instances of this class instead of the vendor default.
 *
 * @property int $id
 * @property string|null $log_name
 * @property string $description
 * @property string|null $subject_type
 * @property string|null $event
 * @property string|null $subject_id
 * @property string|null $root_subject_type
 * @property string|null $root_subject_id
 * @property string|null $causer_type
 * @property string|null $causer_id
 * @property Collection<array-key, mixed>|null $attribute_changes
 * @property Collection<array-key, mixed>|null $properties
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Model|null $causer
 * @property-read Model|null $rootSubject
 * @property-read Model|null $subject
 *
 * @method static Builder<static>|Activity beneath(\Illuminate\Database\Eloquent\Model $record)
 * @method static Builder<static>|Activity causedBy(\Illuminate\Database\Eloquent\Model $causer)
 * @method static Builder<static>|Activity forEvent(\Spatie\Activitylog\Enums\ActivityEvent|string $event)
 * @method static Builder<static>|Activity forRoot(string $type, string $id)
 * @method static Builder<static>|Activity forSubject(\Illuminate\Database\Eloquent\Model $subject)
 * @method static Builder<static>|Activity inLog(\BackedEnum|array|string ...$logNames)
 * @method static Builder<static>|Activity newModelQuery()
 * @method static Builder<static>|Activity newQuery()
 * @method static Builder<static>|Activity query()
 *
 * @mixin \Eloquent
 */
class Activity extends \Spatie\Activitylog\Models\Activity
{
    /**
     * @return MorphTo<Model, $this>
     */
    public function rootSubject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<Activity>  $query
     * @param  string  $type  a morph alias, as stored in root_subject_type
     */
    public function scopeForRoot(Builder $query, string $type, string $id): Builder
    {
        return $query->where('root_subject_type', $type)->where('root_subject_id', $id);
    }

    /**
     * Changes to whatever belongs to the record, without the record's own.
     *
     * @param  Builder<Activity>  $query
     */
    #[Scope]
    protected function beneath(Builder $query, Model $record): Builder
    {
        return $query->whereNotMorphedTo('subject', $record)->where(function (Builder $query) use ($record): void {
            $query->forRoot($record->getMorphClass(), (string) $record->getKey());

            // These have a history of their own, though what is under them is rooted further up.
            $beneath = match (true) {
                $record instanceof AgendaItem => [$record->votes(), $record->note()],
                $record instanceof Duty, $record instanceof User => [$record->dutiables()],
                default => [],
            };

            foreach ($beneath as $children) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('subject_type', $children->getRelated()->getMorphClass())
                    ->whereIn('subject_id', $children->pluck($children->getRelated()->getQualifiedKeyName())));
            }
        });
    }

    /**
     * The class behind `subject_type`.
     *
     * The column stores a morph alias, so anything that wants to reflect on the subject's
     * model (translatable fields, relations, casts) has to resolve it first. Null when the
     * alias has no class — historic rows outlive the models they pointed at.
     *
     * @return class-string|null
     */
    public function subjectClass(): ?string
    {
        return $this->subject_type === null ? null : MorphMap::classFor($this->subject_type);
    }

    #[\Override]
    protected static function booted(): void
    {
        parent::booted();

        // Backstop for activities created outside the normal LogsActivity event
        // path (seeders, direct Activity::create(), tests) -- the primary
        // stamping point is the beforeLogging callback registered in
        // ActivityLogServiceProvider, which also covers manual activity() calls
        // and buffered logging (config('activitylog.buffer.enabled')), neither
        // of which fires this Eloquent event.
        static::creating(function (self $activity): void {
            if ($activity->root_subject_type === null && $activity->subject) {
                app(ActivityRootResolver::class)->stamp($activity);
            }
        });
    }
}
