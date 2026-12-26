<?php

namespace App\Models;

use App\Contracts\Commentable;
use App\Contracts\GuardsForceDelete;
use App\Enums\FormOptionSource;
use App\Models\Traits\GuardsForceDeleteWhenReferenced;
use App\Models\Traits\HasComments;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Services\ContentResolution\ContentPartResolver;
use Database\Factories\FormFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property array|string $name
 * @property array|string|null $description
 * @property int $tenant_id
 * @property array|string|null $path URL path for visible forms
 * @property Carbon|null $publish_time
 * @property Carbon|null $close_time
 * @property array|string|null $closed_message
 * @property bool $is_anonymous
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, Comment> $comments
 * @property-read Collection<int, FormField> $formFields
 * @property-read string|null $force_delete_blocked_reason
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, Registration> $registrations
 * @property-read Collection<int, Comment> $rootComments
 * @property-read Tenant $tenant
 * @property-read mixed $translations
 *
 * @method static \Database\Factories\FormFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Form withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'name',
    'description',
    'path',
    'publish_time',
    'close_time',
    'closed_message',
    'is_anonymous',
])]
class Form extends Model implements Commentable, GuardsForceDelete
{
    /** @use HasFactory<FormFactory> */
    use GuardsForceDeleteWhenReferenced, HasComments, HasFactory, HasTranslations, HasUlids, LogsModelActivity, SoftDeletes;

    protected $attributes = ['is_anonymous' => false];

    public $translatable = [
        'name',
        'description',
        'path',
        'closed_message',
    ];

    #[\Override]
    protected static function booted(): void
    {
        static::saved(ContentPartResolver::flushAfterCommit(...));
        static::deleted(ContentPartResolver::flushAfterCommit(...));
    }

    public function isClosed(): bool
    {
        return $this->close_time?->lte(now()) ?? false;
    }

    public function isPublished(): bool
    {
        return ! $this->trashed() && ! $this->publish_time?->isFuture();
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable);
    }

    /**
     * `description` is Tiptap `full` preset HTML (FormForm.vue), rendered with
     * `v-html` on the public registration page (Pages/Public/RegistrationPage.vue).
     */
    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'publish_time' => 'datetime',
            'close_time' => 'datetime',
            'is_anonymous' => 'boolean',
        ];
    }

    /**
     * @return HasMany<FormField, $this>
     */
    public function formFields(): HasMany
    {
        return $this->hasMany(FormField::class);
    }

    public function optionSourceField(FormOptionSource $source): ?FormField
    {
        return $this->loadMissing('formFields')->formFields
            ->sortBy(['order', 'id'])
            ->first(fn (FormField $field): bool => in_array($field->type, ['enum', 'select'], true)
                && $field->resolvedOptionSource() === $source);
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * `registrations.form_id` cascades, so permanent deletion would silently destroy
     * every submitted registration along with the form.
     */
    public function forceDeleteBlockedReason(): ?string
    {
        return $this->forceDeleteReasonFor([
            'trash.blockers.registrations' => $this->countedRelation('registrations'),
        ]);
    }
}
