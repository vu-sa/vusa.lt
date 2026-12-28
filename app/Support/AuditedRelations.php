<?php

namespace App\Support;

use App\Models\Calendar;
use App\Models\Duty;
use App\Models\Goal;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\News;
use App\Models\Page;
use App\Models\Pivots\AgendaItem;
use App\Models\Problem;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Step;
use App\Models\StudyProgram;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Allowlist of BelongsToMany/MorphToMany relations whose sync/attach/detach
 * calls are worth logging as a `relation_updated` activity -- see
 * App\Models\Traits\LogsRelationshipChanges. Eloquent fires no model events
 * for these operations, so without this the change is invisible in the log.
 *
 * The allowlist is what makes LogsRelationshipChanges::auditRelationChange()
 * safe to call with a relation name: $relation must match a key here, so it
 * can never dispatch an arbitrary method built from request input (see
 * AGENTS.md's "never dispatch a method name built from request input" rule).
 */
class AuditedRelations
{
    /**
     * owner class => relation name => the related model's display attribute
     * (used to label attached/detached items -- see LogsRelationshipChanges).
     *
     * @var array<class-string, array<string, array{display: string}>>
     */
    public const RELATIONS = [
        Role::class => [
            'permissions' => ['display' => 'name'],
            'attachable_types' => ['display' => 'title'],
            'users' => ['display' => 'name'],
        ],
        Duty::class => [
            'exOfficioTargetDuties' => ['display' => 'name'],
            // Audit access, which starts before the term does and ends on revocation.
            'current_or_upcoming_users' => ['display' => 'name'],
            'types' => ['display' => 'title'],
        ],
        Meeting::class => [
            'institutions' => ['display' => 'name'],
        ],
        Institution::class => [
            'types' => ['display' => 'title'],
            'studyPrograms' => ['display' => 'name'],
        ],
        StudyProgram::class => [
            'institutions' => ['display' => 'name'],
        ],
        Reservation::class => [
            'users' => ['display' => 'name'],
            'resources' => ['display' => 'name'],
        ],
        User::class => [
            'current_or_upcoming_duties' => ['display' => 'name'],
        ],
        AgendaItem::class => [
            'problems' => ['display' => 'title'],
        ],
        Problem::class => [
            'categories' => ['display' => 'name'],
            'institutions' => ['display' => 'name'],
        ],
        Goal::class => [
            'problems' => ['display' => 'title'],
        ],
        Step::class => [
            'performers' => ['display' => 'name'],
        ],
        SupportRequest::class => [
            'roles' => ['display' => 'name'],
            'involvedUsers' => ['display' => 'name'],
        ],
        News::class => [
            'tags' => ['display' => 'name'],
        ],
        Page::class => [
            'tags' => ['display' => 'name'],
        ],
        Calendar::class => [
            'tags' => ['display' => 'name'],
        ],
    ];

    public static function isAudited(Model $model, string $relation): bool
    {
        return isset(self::RELATIONS[$model::class][$relation]);
    }

    /**
     * @return array{display: string}|null
     */
    public static function configFor(Model $model, string $relation): ?array
    {
        return self::RELATIONS[$model::class][$relation] ?? null;
    }
}
