<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Documents\ResolvePickedDocuments;
use App\Actions\Documents\UpdateDocumentStatus;
use App\Actions\GetUserTenantShortnames;
use App\Enums\DocumentStatus;
use App\Events\RecordUpdated;
use App\Http\Controllers\AdminController;
use App\Http\Requests\IndexDocumentRequest;
use App\Http\Requests\PickSharepointDocumentsRequest;
use App\Http\Requests\UpdateDocumentStatusRequest;
use App\Jobs\DiscoverSharepointDocumentsJob;
use App\Jobs\SyncDocumentFromSharePointJob;
use App\Models\Document;
use App\Services\ModelAuthorizer as Authorizer;
use App\Settings\DocumentDiscoverySettings;
use App\Settings\DocumentSettings;
use App\Support\LiveRecords;
use App\Support\StagingProtection;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends AdminController
{
    public function __construct(public Authorizer $authorizer) {}

    /**
     * Display a listing of the resource.
     */
    #[Authorize('viewAny', Document::class)]
    public function index(IndexDocumentRequest $request, DocumentSettings $documentSettings)
    {
        $user = $request->user();
        $canCreate = $user->can('create', Document::class);

        // The old separate views are now filters of the one manager view.
        if ($canCreate && ($request->filled('queue') || $request->filled('browse'))) {
            return redirect()->route('documents.index', array_filter([
                'status' => $request->validated('queue'),
                'layout' => $request->validated('browse') === 'folders' ? 'folders' : ($request->filled('queue') ? 'list' : null),
            ]));
        }

        $manageable = fn () => Document::query()->manageableBy($user);

        return Inertia::render('Admin/Files/IndexDocument', [
            'importantContentTypes' => $documentSettings->getImportantContentTypes()->toArray(),
            // Managers get the database-backed view of every file; others browse the published archive.
            'discovery' => $canCreate ? Inertia::live(fn () => [
                'lastRunAt' => app(DocumentDiscoverySettings::class)->last_run_at,
                'counts' => [
                    'pending' => $manageable()->whereNull('removed_from_sharepoint_at')->where('status', DocumentStatus::Pending)->count(),
                    'removed' => $manageable()->whereNotNull('removed_from_sharepoint_at')->count(),
                ],
            ], on: RecordUpdated::class, channel: new PrivateChannel(LiveRecords::DOCUMENT_DISCOVERY), throttle: LiveRecords::THROTTLE) : null,
            'titlesReadOnly' => StagingProtection::sharepointIsReadOnly(driveId: config('filesystems.sharepoint.archive_drive_id')),
            // Central office documents matter to everyone, so VU SA joins the user's own padaliniai.
            'defaultTenantShortnames' => GetUserTenantShortnames::execute($user, withMainTenant: true),
        ]);
    }

    /**
     * Publish (queues the public link) or hide (revokes it, see DocumentObserver) SharePoint files.
     */
    // Authorized in UpdateDocumentStatusRequest: every selected document.
    public function updateStatus(UpdateDocumentStatusRequest $request)
    {
        return back()->with('success', UpdateDocumentStatus::executeWithMessage($request->documents(), $request->status(), $request->user()));
    }

    /**
     * Publish files chosen in SharePoint's own picker, importing any discovery has not reached yet.
     */
    #[Authorize('create', Document::class)]
    public function pick(PickSharepointDocumentsRequest $request)
    {
        $documents = ResolvePickedDocuments::execute($request->pickedItems(), $request->user());
        UpdateDocumentStatus::execute($documents, DocumentStatus::Published, $request->user());

        // The picker gives no chance to warn before publishing, so the missing data is named afterwards.
        $incomplete = $documents->filter(fn (Document $document): bool => $document->metadataProblems() !== []);

        return back()->with(array_filter([
            'success' => __('messages.document.picked_published', ['count' => $documents->count()]),
            'toast_description' => $incomplete->isEmpty() ? null : __('messages.document.picked_incomplete', [
                'titles' => $incomplete->map(fn (Document $document): string => $document->title ?: $document->name)->join(', '),
            ]),
        ]));
    }

    /**
     * Read new and changed files from SharePoint now instead of waiting for the 15-minute run.
     */
    #[Authorize('create', Document::class)]
    public function discover()
    {
        DiscoverSharepointDocumentsJob::dispatch();

        return back()->with('success', __('messages.document.discovery_queued'));
    }

    #[Authorize('update', 'document')]
    public function refresh(Document $document)
    {
        // Dispatch sync job to background instead of synchronous processing
        // Forced: a person asking for a refresh means "check the link too", not "unless the eTag matches".
        SyncDocumentFromSharePointJob::dispatch($document, force: true);

        return back()->with('success', __('messages.document.refresh_queued'));
    }

    #[Authorize('update', 'document')]
    public function edit(Document $document): Response
    {
        if ($document->sharepoint_web_url && $document->removed_from_sharepoint_at === null) {
            return Inertia::location($document->sharepoint_web_url);
        }

        return redirect()->route('documents.index')->with('info', __('messages.document.edit_unavailable'));
    }

    /**
     * Display the specified resource.
     */
    #[Authorize('view', 'document')]
    public function show(Document $document)
    {
        if ($document->anonymous_url) {
            return Inertia::location($document->anonymous_url);
        }

        return redirect()->route('documents.index')->with('info', __('Dokumentas neturi viešosios nuorodos.'));
    }

    #[Authorize('viewThumbnail', 'document')]
    public function thumbnail(Request $request, Document $document): BinaryFileResponse
    {
        $path = $document->thumbnail_path;
        abort_if($path === null || ! Storage::exists($path), 404);

        // The URL never changes, so the browser asks each time: access may be gone or the preview replaced.
        $response = response()->file(Storage::path($path), ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-cache']);
        $response->setPrivate()->isNotModified($request);

        return $response;
    }
}
