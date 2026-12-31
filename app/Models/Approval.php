<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use App\Models\Traits\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $approvable_type
 * @property string $approvable_id
 * @property string|null $user_id
 * @property ApprovalDecision $decision
 * @property int $step
 * @property string|null $notes
 * @property Carbon|null $reverted_at
 * @property string|null $reverted_by_id
 * @property string|null $reversion_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $user_name
 * @property string|null $reverted_by_name
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent|null $approvable
 * @property-read User|null $revertedBy
 * @property-read User|null $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Approval approved()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Approval cancelled()
 * @method static \Database\Factories\ApprovalFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Approval forStep(int $step)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Approval newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Approval newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Approval query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Approval rejected()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class Approval extends Model
{
    use HasFactory, HasUlids, LogsModelActivity;

    #[\Override]
    protected function casts(): array
    {
        return [
            'decision' => ApprovalDecision::class,
            'step' => 'integer',
            'reverted_at' => 'datetime',
        ];
    }

    /**
     * Get the approvable model (polymorphic).
     */
    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the user who made the approval.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function revertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reverted_by_id')->withTrashed();
    }

    /**
     * Scope to filter by step number.
     */
    public function scopeForStep($query, int $step)
    {
        return $query->where('step', $step);
    }

    /**
     * Scope to get only approved decisions.
     */
    public function scopeApproved($query)
    {
        return $query
            ->where('decision', ApprovalDecision::Approved)
            ->whereNull('reverted_at');
    }

    /**
     * Scope to get only rejected decisions.
     */
    public function scopeRejected($query)
    {
        return $query->where('decision', ApprovalDecision::Rejected)->whereNull('reverted_at');
    }

    /**
     * Scope to get only cancelled decisions.
     */
    public function scopeCancelled($query)
    {
        return $query->where('decision', ApprovalDecision::Cancelled)->whereNull('reverted_at');
    }
}
