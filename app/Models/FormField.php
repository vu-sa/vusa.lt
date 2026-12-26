<?php

namespace App\Models;

use App\Enums\FormOptionSource;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Services\ContentResolution\ContentPartResolver;
use Database\Factories\FormFieldFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $form_id
 * @property array|string $label
 * @property array|string|null $description
 * @property string $type
 * @property string|null $subtype
 * @property array<array-key, mixed>|null $options
 * @property bool $is_required
 * @property int $order
 * @property array|string|null $default_value
 * @property array|string|null $placeholder
 * @property bool $use_model_options
 * @property FormOptionSource|null $option_source
 * @property string|null $options_model
 * @property string|null $options_model_field
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, FieldResponse> $fieldResponses
 * @property-read Form|null $form
 * @property-read array $translatable_columns_from
 * @property-read mixed $translations
 *
 * @method static \Database\Factories\FormFieldFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FormField newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FormField newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FormField query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FormField whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FormField whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FormField whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FormField whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|FormField whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'label',
    'description',
    'type',
    'subtype',
    'options',
    'is_required',
    'default_value',
    'placeholder',
    'order',
    'use_model_options',
    'option_source',
    'options_model',
    'options_model_field',
])]
class FormField extends Model
{
    /** @use HasFactory<FormFieldFactory> */
    use HasFactory, HasTranslations, LogsModelActivity;

    public $translatable = [
        'label',
        'description',
        'default_value',
        'placeholder',
    ];

    #[\Override]
    protected static function booted(): void
    {
        static::saved(ContentPartResolver::flushAfterCommit(...));
        static::deleted(ContentPartResolver::flushAfterCommit(...));
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable)
            // Adding or moving one row renumbers the rest, which would bury the real change.
            ->dontLogIfAttributesChangedOnly([...config('activitylog.default_except_attributes', []), 'order']);
    }

    /**
     * `description` is authored through MultiLocaleTiptapFormItem (the `full`
     * preset) in FormFieldForm.vue and rendered with `v-html` next to the input
     * on the public form (Features/Registrations/RegistrationForm.vue).
     */
    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'use_model_options' => 'boolean',
            'option_source' => FormOptionSource::class,
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function fieldResponses(): HasMany
    {
        return $this->hasMany(FieldResponse::class);
    }

    public function resolvedOptionSource(): ?FormOptionSource
    {
        if (! $this->use_model_options) {
            return null;
        }

        if ($this->option_source !== null) {
            return $this->option_source;
        }

        return match ($this->options_model) {
            Tenant::class => FormOptionSource::Tenant,
            Institution::class => FormOptionSource::Institution,
            default => null,
        };
    }
}
