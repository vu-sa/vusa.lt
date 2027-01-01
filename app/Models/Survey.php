<?php

namespace App\Models;

use App\Actions\Surveys\GetSurveyApprovers;
use App\Contracts\Approvable;
use App\Enums\ApprovalDecision;
use App\Enums\SurveyStatus;
use App\Jobs\PublishSurveyToLimeSurveyJob;
use App\Models\Traits\HasApprovals;
use App\Models\Traits\HasTasks;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Support\Surveys\SurveyOutline;
use Database\Factories\SurveyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property string|null $survey_template_version_id
 * @property int $tenant_id
 * @property string|null $created_by_id
 * @property string|null $submitted_by_id
 * @property array<string, string>|string|null $name
 * @property array<string, string>|string|null $description
 * @property array<string, string>|string|null $welcome_text
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_anonymous
 * @property bool $is_listed
 * @property SurveyStatus $status
 * @property int $submission
 * @property int $content_revision
 * @property int|null $limesurvey_survey_id
 * @property string|null $limesurvey_url
 * @property string|null $sync_status
 * @property string|null $sync_error_message
 * @property array<array-key, mixed>|null $response_stats
 * @property Carbon|null $stats_synced_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read EloquentCollection<int, Activity> $activitiesAsSubject
 * @property-read EloquentCollection<int, Approval> $approvals
 * @property-read User|null $createdBy
 * @property-read EloquentCollection<int, SurveyQuestion> $questions
 * @property-read EloquentCollection<int, SurveySection> $sections
 * @property-read User|null $submittedBy
 * @property-read EloquentCollection<int, Task> $tasks
 * @property-read SurveyTemplateVersion|null $templateVersion
 * @property-read Tenant|null $tenant
 *
 * @method static SurveyFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Survey newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Survey newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Survey onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Survey query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Survey withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Survey withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'tenant_id', 'name', 'description', 'welcome_text',
    'starts_at', 'ends_at', 'is_anonymous', 'is_listed',
])]
class Survey extends Model implements Approvable
{
    use HasApprovals, HasFactory, HasTasks, HasTranslations, HasUlids, LogsModelActivity, SoftDeletes;

    protected $attributes = ['status' => SurveyStatus::Draft->value, 'submission' => 0, 'content_revision' => 0];

    /** @var array<int, string> */
    public $translatable = ['name', 'description', 'welcome_text'];

    #[\Override]
    protected function casts(): array
    {
        return [
            'status' => SurveyStatus::class,
            'submission' => 'integer',
            'content_revision' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_anonymous' => 'boolean',
            'is_listed' => 'boolean',
            'response_stats' => 'array',
            'stats_synced_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SurveyTemplateVersion, $this> */
    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(SurveyTemplateVersion::class, 'survey_template_version_id');
    }

    /** @return HasMany<SurveySection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(SurveySection::class)->orderBy('order')->orderBy('id');
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return EloquentCollection<int, Tenant> */
    public function owningTenants(): EloquentCollection
    {
        $tenant = $this->loadMissing('tenant')->tenant;

        return new EloquentCollection($tenant === null ? [] : [$tenant]);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SurveyQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('order');
    }

    public function isPublished(): bool
    {
        return in_array($this->status, [SurveyStatus::Active, SurveyStatus::Closed], true);
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function canResync(): bool
    {
        return $this->status === SurveyStatus::Approved || $this->isPublished();
    }

    public function isDeletable(): bool
    {
        return $this->isEditable() && $this->limesurvey_survey_id === null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()
            ->logOnly(['status', 'submitted_by_id', 'limesurvey_url'])
            ->useAttributeRawValues($this->translatable);
    }

    /** The questions as text, so the history shows what changed in the list that is saved as a whole. */
    public function questionOutline(): string
    {
        return SurveyOutline::render($this->sections()->with(['templateVersion.template', 'questions.templateVersion.template'])->get());
    }

    public function onApprovalComplete(ApprovalDecision $decision, int $step): void
    {
        match ($decision) {
            ApprovalDecision::Approved => $this->handleApproved(),
            ApprovalDecision::Rejected => $this->forceFill(['status' => SurveyStatus::Rejected])->save(),
            ApprovalDecision::Cancelled => $this->forceFill(['status' => SurveyStatus::Draft])->save(),
        };
    }

    private function handleApproved(): void
    {
        $this->forceFill([
            'status' => SurveyStatus::Approved,
            'sync_status' => 'pending',
            'sync_error_message' => null,
        ])->save();

        PublishSurveyToLimeSurveyJob::dispatch($this)->afterCommit();
    }

    /** @return Collection<int, User> */
    public function getApproversForStep(int $step): Collection
    {
        return $step === 1 ? app(GetSurveyApprovers::class)->execute($this) : collect();
    }

    public function getApprovalDisplayName(): string
    {
        return (string) $this->name;
    }

    public function getApprovalUrl(): string
    {
        return route('surveys.show', $this->id);
    }

    public function isDecisionAllowed(ApprovalDecision $decision): bool
    {
        return $this->status === SurveyStatus::PendingApproval;
    }

    /** Super admins decide on any survey, their own included, but are never asked: see getApproversForStep(). */
    public function canBeApprovedBy(User $user, ?int $step = null, ?ApprovalDecision $decision = null): bool
    {
        return $this->status === SurveyStatus::PendingApproval
            && ($user->isSuperAdmin() || $this->getApproversForStep($step ?? 1)->contains('id', $user->id));
    }
}
