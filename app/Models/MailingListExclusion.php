<?php

namespace App\Models;

use App\Models\Pivots\Dutiable;
use App\Models\Traits\LogsModelActivity;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $mailing_list_id
 * @property string|null $user_id
 * @property string $email
 * @property string|null $note
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read MailingList $mailingList
 * @property-read User|null $user
 *
 * @method static \Database\Factories\MailingListExclusionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MailingListExclusion newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MailingListExclusion newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MailingListExclusion query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['mailing_list_id', 'email', 'user_id', 'note', 'created_by'])]
class MailingListExclusion extends Model
{
    use HasFactory, HasUlids, LogsModelActivity;

    /** @return BelongsTo<MailingList, $this> */
    public function mailingList(): BelongsTo
    {
        return $this->belongsTo(MailingList::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Who the address belongs to, so the exclusion outlives a change of address.
     * Null for a shared or duty mailbox: excluding it must not drop a person.
     */
    public static function ownerOf(string $email): ?string
    {
        $email = strtolower(trim($email));

        if (Duty::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return null;
        }

        $userIds = User::query()->whereRaw('LOWER(email) = ?', [$email])->pluck('id')
            ->concat(Dutiable::query()
                ->where('dutiable_type', MorphMap::alias(User::class))
                ->whereRaw('LOWER(additional_email) = ?', [$email])
                ->pluck('dutiable_id'))
            ->unique();

        return $userIds->count() === 1 ? $userIds->first() : null;
    }

    /** @return Attribute<string, string> */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value) => strtolower(trim($value)));
    }
}
