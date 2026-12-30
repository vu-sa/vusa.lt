---
paths:
  - 'app/Models/**'
---

# Models

## Serialize translations for the audience
`toFullArray()` keeps all translations for admin editing; `toArray()` localizes them for public readers. New or changed admin page props come from typed presenters (`.ai/rules/payloads.md`), so direct `toFullArray()` calls stay with existing holdouts.

## Keep generated model annotations accurate
Regenerate with `vendor/bin/sail artisan ide-helper:models -WER` (also run by `composer after-update`) and commit the edits. Keep translatable `@property` types as `array|string|null`.
Then check `git diff -- app/Models/` for lost nullable morph targets or `@property-read` relations, and restore what the generator cannot infer.
Annotate keyed collections with key and model types (`Collection<int, User>`), and narrow JSON values with `is_string()` or `is_array()`.

## Log model changes through LogsModelActivity
Use the `LogsModelActivity` trait, never Spatie's `LogsActivity` directly (`ActivityLogArchitectureTest`): it picks the strategy that matches how the model declares mass assignment. For other options, override `getActivitylogOptions()` and chain onto `defaultActivitylogOptions()`.
For manual entries use `activity()->performedOn($model)->causedBy($user)->event(ActivityEvent::Updated)->withProperties([...])->log($message)`. Read with `Activity::forSubject($model)`, `Activity::causedBy($user)` and `Activity::forEvent(ActivityEvent::Created)`.
Automatic diffs live in `attribute_changes`, manual context in `properties`.
A new model is logged, or listed with its reason in `ActivityLogArchitectureTest`. `sync()`, `attach()` and `detach()` fire no events: use `syncAudited()` and its siblings, or `RelationLog::around()` when the reader needs more than names.

## Public* mirrors are synced by their parent's HasPublicSearchMirror
A `Public*` mirror is never saved, so its Scout observer never fires. Its parent (`Institution`, `Meeting`, `News`, `Page`) pushes it on `saved`/`deleted`.
- When something outside the row changes visibility, call `$parent->syncPublicSearchIndex()`, or `Parent::removeFromPublicSearch($id)` for a row that is gone. Never look up the mirror by hand.
- A new mirror needs a `MorphMap::ALIASED_TO_PARENT` entry and a parent using the trait (`tests/Feature/Search/PublicSearchMirrorTest.php`).
- Exceptions: `AgendaItem::save()` and `SyncMeetingOutcomeIndex` write the public meeting index under `MeetingSearchLock` (`.ai/rules/typesense.md`); `search:sync-public` catches time-based flips and mass updates that fire no events.
- These are direct `->searchable()` calls, so `disableSearchSyncing()` does not stop them. Tests swap the engine instead (`usesTypesense()`).

## Tenant type is a cast enum
`$tenant->type === 'pagrindinis'` is always false. Use `$tenant->isMain()`, `Tenant::main()` for the central office and `Tenant::query()->representational()` for everything except PKP; inside a `whereHas()` closure use `whereIn('type', TenantType::representationalValues())`.
`GetTenantsForUpserts::execute()` deliberately emits `$tenant->type?->value`, because its callers compare plain strings.

## is_remote is an explicit flag, not inferred from empty location
`calendar.is_remote` gates the address UI and `Calendar::toEventSchema()`'s `eventAttendanceMode`; an empty `location` is only a fallback for older rows. `AnnounceMeetingInCalendar` seeds it from the meeting type, and it stays editable: any event can be remote.

## Form images use media IDs
A model that owns image files implements `App\Contracts\ImageMediaOwner`, uses `HasImageMedia` and declares collections with `registerImageCollection()`, which adds the shared WebP conversions. Focal point, alt and author are custom properties on the media, not owner columns.
- Forms post `ImageData` (`{collection}_media`) and controllers apply it with `SyncImageMedia`; serialize with `imageData()`.
- A column kept for readers that cannot eager-load media (`users.profile_photo_path`, `dutiables.additional_photo` and their focal columns) is a server-written cache: declare it in `imageCacheColumns()`, never write it from a request.
- Person photos live in the member’s `User::PHOTOS` library. Profile and term slots reference media by ID. Terms use `HasImageSlots`. Use `SyncPersonPhoto` to change those references and `RefreshPersonPhoto` to refresh every use.
- `media.uploaded_by` records who added a person's photo. It decides what a duty manager may see, never who may delete it; rights follow the person the photo belongs to.
- Media writes fire no owner events: reindexing and cache flushes go in `afterImageMediaChanged()`.

## Eloquent config is declared as PHP attributes
Models use `#[Touches(['meeting'])]`, `#[Table(name: …)]` and `#[Unguarded]`, not properties. Before claiming a model lacks a behaviour, grep case-insensitively for both forms and open the model.
