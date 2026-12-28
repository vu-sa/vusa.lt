<?php

namespace App\Models;

use App\Casts\StudyLanguages;
use App\Contracts\GuardsForceDelete;
use App\Contracts\KeepsHistory;
use App\Models\Pivots\Dutiable;
use App\Models\Traits\GuardsForceDeleteWhenReferenced;
use App\Models\Traits\HasArchive;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\LogsRelationshipChanges;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property array|string $name
 * @property string $degree
 * @property int $tenant_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property \Illuminate\Support\Collection|null $languages
 * @property string|null $state_code
 * @property Carbon|null $archived_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, Dutiable> $dutiables
 * @property-read string|null $force_delete_blocked_reason
 * @property-read bool $is_archived
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, Institution> $institutions
 * @property-read Tenant $tenant
 * @property-read mixed $translations
 *
 * @method static Builder<static>|StudyProgram archived()
 * @method static \Database\Factories\StudyProgramFactory factory($count = null, $state = [])
 * @method static Builder<static>|StudyProgram newModelQuery()
 * @method static Builder<static>|StudyProgram newQuery()
 * @method static Builder<static>|StudyProgram notArchived()
 * @method static Builder<static>|StudyProgram onlyTrashed()
 * @method static Builder<static>|StudyProgram query()
 * @method static Builder<static>|StudyProgram whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|StudyProgram whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|StudyProgram whereLocale(string $column, string $locale)
 * @method static Builder<static>|StudyProgram whereLocales(string $column, array $locales)
 * @method static Builder<static>|StudyProgram whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|StudyProgram withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|StudyProgram withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'name',
    'degree',
    'languages',
    'tenant_id',
    'state_code',
])]
class StudyProgram extends Model implements GuardsForceDelete, KeepsHistory
{
    use GuardsForceDeleteWhenReferenced, HasArchive, HasFactory, HasTranslations, HasUlids, LogsModelActivity, LogsRelationshipChanges, SoftDeletes;

    public $translatable = ['name'];

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable);
    }

    protected function casts(): array
    {
        return ['languages' => StudyLanguages::class, 'state_code' => 'string'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsToMany<Dutiable, $this> */
    public function dutiables(): BelongsToMany
    {
        return $this->belongsToMany(Dutiable::class, 'dutiable_study_program', 'study_program_id', 'dutiable_id');
    }

    /**
     * Committees that look after the programme.
     *
     * @return BelongsToMany<Institution, $this>
     */
    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class);
    }

    /** @return array<string, int> */
    public function historyCounts(): array
    {
        return ['entities.dutiable.model' => $this->dutiables()->count()];
    }

    /**
     * Keep programmes referenced by a service record.
     */
    public function forceDeleteBlockedReason(): ?string
    {
        return $this->forceDeleteReasonFor([
            'trash.blockers.membership_history' => $this->countedRelation('dutiables'),
        ]);
    }
}
