<?php

namespace App\Models;

use App\Contracts\Commentable;
use App\Contracts\LockedByArchive;
use App\Models\Pivots\AgendaItem;
use App\Models\Traits\HasComments;
use App\Services\AgendaItemPresenter;
use App\Support\Archive\ArchiveLock;
use Database\Factories\AgendaItemHandoffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $origin_item_id
 * @property string $institution_id
 * @property string|null $agenda_item_id
 * @property Carbon|null $dismissed_at
 * @property string|null $dismissed_by
 * @property Carbon|null $notified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AgendaItem|null $agendaItem
 * @property-read Collection<int, Comment> $comments
 * @property-read User|null $dismissedBy
 * @property-read Institution|null $institution
 * @property-read AgendaItem $originItem
 * @property-read Collection<int, Comment> $rootComments
 * @property-read string $title
 *
 * @method static AgendaItemHandoffFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AgendaItemHandoff newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AgendaItemHandoff newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AgendaItemHandoff query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['origin_item_id', 'institution_id', 'agenda_item_id', 'dismissed_at', 'dismissed_by', 'notified_at'])]
#[Hidden(['originItem', 'agendaItem', 'dismissedBy'])]
class AgendaItemHandoff extends Model implements Commentable, LockedByArchive
{
    /** @use HasFactory<AgendaItemHandoffFactory> */
    use HasComments, HasFactory;

    #[\Override]
    protected function casts(): array
    {
        return [
            'dismissed_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * What both bodies may be told about it, so notices never carry a private title.
     *
     * @return Attribute<string, never>
     */
    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => $this->originItem->is_private
            ? AgendaItemPresenter::publicTitle($this->originItem)
            : (string) $this->originItem->title);
    }

    /** @return BelongsTo<AgendaItem, $this> */
    public function originItem(): BelongsTo
    {
        return $this->belongsTo(AgendaItem::class, 'origin_item_id');
    }

    /** @return BelongsTo<AgendaItem, $this> */
    public function agendaItem(): BelongsTo
    {
        return $this->belongsTo(AgendaItem::class);
    }

    /** @return BelongsTo<Institution, $this> */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** @return BelongsTo<User, $this> */
    public function dismissedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dismissed_by');
    }

    public function archiveParents(): iterable
    {
        return [ArchiveLock::parent($this, 'institution')];
    }
}
