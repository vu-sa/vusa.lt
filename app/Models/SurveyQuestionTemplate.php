<?php

namespace App\Models;

use App\Enums\SurveyQuestionType;
use App\Models\Traits\HasTranslations;
use Database\Factories\SurveyQuestionTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int|null $tenant_id
 * @property array|string|null $category
 * @property string $title
 * @property SurveyQuestionType $type
 * @property string|null $question
 * @property string|null $help
 * @property array<array-key, mixed>|null $options
 * @property list<array{code: string, label: array{lt: string, en?: string|null}}>|null $rows
 * @property bool $has_other
 * @property float|null $number_min
 * @property float|null $number_max
 * @property bool $is_integer
 * @property bool $is_required
 * @property int $order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Tenant|null $tenant
 *
 * @method static SurveyQuestionTemplateFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['tenant_id', 'category', 'title', 'type', 'question', 'help', 'options', 'rows', 'has_other', 'number_min', 'number_max', 'is_integer', 'is_required', 'order', 'is_active'])]
class SurveyQuestionTemplate extends Model
{
    use HasFactory, HasTranslations, HasUlids, SoftDeletes;

    protected $attributes = ['has_other' => false, 'is_integer' => false, 'is_required' => false];

    /** @var array<int, string> */
    public $translatable = ['category', 'question', 'help'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'type' => SurveyQuestionType::class,
            'options' => 'array',
            'rows' => 'array',
            'has_other' => 'boolean',
            'number_min' => 'float',
            'number_max' => 'float',
            'is_integer' => 'boolean',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function availableTo(Builder $query, ?int $tenantId): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId));
    }
}
