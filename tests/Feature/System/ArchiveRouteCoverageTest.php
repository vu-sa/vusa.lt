<?php

use App\Contracts\Archivable;
use App\Contracts\LockedByArchive;
use App\Enums\CommentKind;
use App\Http\Middleware\UpdateLastAction;
use App\Models\Cadence;
use App\Models\CadenceStart;
use App\Models\Calendar;
use App\Models\Comment;
use App\Models\Document;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\FileableFile;
use App\Models\Goal;
use App\Models\Institution;
use App\Models\InstitutionLink;
use App\Models\InstitutionType;
use App\Models\InstitutionTypeLink;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Problem;
use App\Models\PublicUrl;
use App\Models\Resource;
use App\Models\ResponsibilityGrant;
use App\Models\StudyProgram;
use App\Models\Task;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

pest()->use(RefreshDatabase::class);

const ARCHIVE_ROUTE_EXEMPTIONS = [
    'institutions.cadenceFollowers.update' => 'The archive lock applies to the edited followers. The bound record is the source.',
    'institutions.unarchive' => 'The explicit action removes the archive lock.',
    'duties.unarchive' => 'The explicit action removes the archive lock.',
    'studyPrograms.unarchive' => 'The explicit action removes the archive lock.',
    'studyPrograms.restore' => 'Restores a trashed row.',
    'studyPrograms.forceDelete' => 'Permanent deletion is governed by the trash policy.',
    'resources.unarchive' => 'The explicit action removes the archive lock.',
    'resources.restore' => 'Restores a trashed row.',
    'resources.forceDelete' => 'Permanent deletion is governed by the trash policy.',
    'dutyTypes.unarchive' => 'The explicit action removes the archive lock.',
    'dutyTypes.restore' => 'Restores a trashed row.',
    'dutyTypes.forceDelete' => 'Permanent deletion is governed by the trash policy.',
    'institutionTypes.unarchive' => 'The explicit action removes the archive lock.',
    'institutionTypes.restore' => 'Restores a trashed row.',
    'institutionTypes.forceDelete' => 'Permanent deletion is governed by the trash policy.',
    'reservationCart.items.update' => 'A person’s own draft; checkout refuses an archived resource.',
    'reservationCart.items.destroy' => 'A person’s own draft; checkout refuses an archived resource.',
    'institutions.restore' => 'Restores a trashed row.',
    'duties.restore' => 'Restores a trashed row.',
    'meetings.restore' => 'Restores a trashed row.',
    'calendar.restore' => 'Restores a trashed row.',
    'institutions.forceDelete' => 'Permanent deletion is governed by the trash policy.',
    'duties.forceDelete' => 'Permanent deletion is governed by the trash policy.',
    'meetings.forceDelete' => 'Permanent deletion is governed by the trash policy.',
    'calendar.forceDelete' => 'Permanent deletion is governed by the trash policy.',
    'api.v1.admin.institutions.unfollow' => 'People may always stop following.',
    'api.v1.admin.institutions.follow' => 'Following is an allowed per-user action.',
    'meetings.calendarEvent.store' => 'Refuses a meeting that already has an event before authorizing; ArchiveRecordsTest covers one without.',
    'fileableFiles.publicLink' => 'Files stay readable, and reading one may need a new link.',
    'news.publicUrls.destroy' => 'This URL belongs to news.',
    'pages.publicUrls.destroy' => 'This URL belongs to a page.',
];

/** @return array<string, string> */
function archiveRouteDatabaseSnapshot(array $tables): array
{
    $snapshot = [];

    foreach ($tables as $table) {
        $rows = DB::table($table)->get()->map(fn (object $row) => serialize((array) $row))->all();
        sort($rows, SORT_STRING);
        $snapshot[$table] = hash('sha256', serialize($rows));
    }

    return $snapshot;
}

test('every changing admin route with an archive binding refuses a super admin and leaves the database unchanged', function (): void {
    $actor = makeAdminUser();
    $institution = Institution::factory()->create();
    $institution->tenant->forceFill(['goals_enabled' => true])->save();
    $duty = Duty::factory()->for($institution)->create();
    $meeting = Meeting::factory()->create(['start_time' => now()->subWeek()]);
    $meeting->institutions()->attach($institution);
    $item = AgendaItem::factory()->for($meeting)->create();
    $calendar = Calendar::factory()->create(['meeting_id' => $meeting->id]);
    $predecessor = Duty::factory()->for($institution)->create();
    $duty->predecessors()->attach($predecessor, ['effective_on' => today()->toDateString()]);
    $grant = ResponsibilityGrant::factory()->forDuty($duty)->create();
    $problem = Problem::factory()->create();
    $item->problems()->attach($problem);
    $document = Document::factory()->create(['meeting_id' => $meeting->id]);
    $goal = Goal::factory()->create(['tenant_id' => $institution->tenant_id]);
    $goal->steps()->create(['agenda_item_id' => $item->id, 'title' => ['lt' => 'Posėdis'], 'created_by' => $actor->id, 'happened_on' => today()->toDateString()]);
    $comment = Comment::factory()->for($institution, 'commentable')->for($actor, 'user')->create([
        'kind' => CommentKind::Poll,
        'metadata' => ['poll' => ['options' => [['id' => 'yes', 'label' => 'Yes'], ['id' => 'no', 'label' => 'No']]]],
    ]);
    $mediaId = DB::table('media')->insertGetId([
        'model_type' => $calendar->getMorphClass(), 'model_id' => $calendar->id,
        'collection_name' => 'main_image', 'name' => 'Event image', 'file_name' => 'event.png',
        'disk' => 'public', 'size' => 1, 'manipulations' => '[]', 'custom_properties' => '[]',
        'generated_conversions' => '[]', 'responsive_images' => '[]',
    ]);

    $institutionType = InstitutionType::factory()->create();

    $records = [
        StudyProgram::class => StudyProgram::factory()->create(),
        Resource::class => Resource::factory()->create(),
        DutyType::class => DutyType::factory()->create(),
        InstitutionType::class => $institutionType,
        InstitutionTypeLink::class => InstitutionTypeLink::factory()->create(['source_type_id' => $institutionType->id, 'target_type_id' => $institutionType->id]),
        Institution::class => $institution,
        Duty::class => $duty,
        Dutiable::class => Dutiable::factory()->forDuty($duty)->create(['start_date' => today()->subYear(), 'end_date' => today()->subMonth()]),
        Meeting::class => $meeting,
        AgendaItem::class => $item,
        Vote::class => Vote::factory()->for($item, 'agendaItem')->create(),
        CadenceStart::class => $institution->cadenceStarts()->create([
            'cadence_id' => Cadence::factory()->forYear(2025)->create()->id, 'date' => '2025-07-01',
        ]),
        InstitutionLink::class => InstitutionLink::factory()->for($institution, 'source')->for($institution, 'target')->create(),
        FileableFile::class => FileableFile::factory()->for($institution, 'fileable')->create(),
        Comment::class => $comment,
        Task::class => Task::factory()->for($institution, 'taskable')->create(),
        Calendar::class => $calendar,
        Goal::class => $goal,
        Problem::class => $problem,
        Document::class => $document,
        Media::class => Media::findOrFail($mediaId),
    ];
    $urls = [
        'institutions.publicUrls.destroy' => PublicUrl::factory()->for($institution, 'urlable')->create(),
        'calendar.publicUrls.destroy' => PublicUrl::factory()->for($calendar, 'urlable')->create(),
    ];

    $institution->forceFill(['archived_at' => now()])->save();
    foreach ([StudyProgram::class, Resource::class, DutyType::class, InstitutionType::class] as $class) {
        $records[$class]->forceFill(['archived_at' => now()])->save();
    }
    $this->actingAs($actor)->withoutMiddleware(UpdateLastAction::class);
    $tables = collect(Schema::getTables())->pluck('name')->reject(fn (string $table) => in_array($table, ['cache', 'cache_locks', 'sessions'], true))->all();
    $before = archiveRouteDatabaseSnapshot($tables);
    $checked = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        $name = $route->getName();
        $methods = array_intersect(['POST', 'PUT', 'PATCH', 'DELETE'], $route->methods());

        if ($name === null || $methods === [] || isset(ARCHIVE_ROUTE_EXEMPTIONS[$name])
            || ! Str::startsWith($route->uri(), ['mano/', 'api/v1/admin/'])) {
            continue;
        }

        $bindings = collect($route->signatureParameters(Model::class))->mapWithKeys(function (ReflectionParameter $parameter) use ($route): array {
            $name = $parameter->getName();
            $name = in_array($name, $route->parameterNames(), true) ? $name : Str::snake($name);

            return in_array($name, $route->parameterNames(), true) ? [$name => $parameter->getType()->getName()] : [];
        });

        if (! $bindings->contains(fn (string $class) => is_a($class, Archivable::class, true) || is_a($class, LockedByArchive::class, true))) {
            continue;
        }

        $parameters = [];
        foreach ($route->parameterNames() as $parameter) {
            $class = $bindings->get($parameter);
            $model = $class === PublicUrl::class ? ($urls[$name] ?? null) : ($records[$class] ?? null);
            $parameters[$parameter] = $model?->getRouteKey() ?? match ($parameter) {
                'agendaItem' => $item->id,
                'grant' => $grant->id,
                'succession' => $duty->predecessors()->sole()->pivot->id,
                default => throw new LogicException("Add an archive route fixture for {$name} ({$parameter})."),
            };
        }

        foreach ($methods as $method) {
            $url = route($name, $parameters);
            $payload = ['is_active' => false, 'completed' => true, 'emoji' => Comment::ALLOWED_REACTIONS[0], 'option_id' => 'yes'];
            $response = str_starts_with($route->uri(), 'api/')
                ? $this->json($method, $url, $payload)
                : $this->call($method, $url, $payload);

            expect($response->status())->toBe(403, "{$method} {$name}")
                ->and(archiveRouteDatabaseSnapshot($tables))->toBe($before, "{$method} {$name} changed the database.");
            $checked[] = $name;
        }
    }

    expect($checked)->toContain('studyPrograms.update', 'resources.update', 'dutyTypes.update', 'institutionTypes.update', 'institutions.update', 'duties.update', 'meetings.update', 'api.v1.admin.comments.update');
});
