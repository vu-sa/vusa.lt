<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\DescribeNavigationUrlRequest;
use App\Http\Requests\Api\Admin\ResolveNavigationUrlRequest;
use App\Models\Calendar;
use App\Models\Document;
use App\Models\Institution;
use App\Models\News;
use App\Models\Page;
use App\Models\Tag;
use App\Services\PublicUrlDescriber;
use App\Services\PublicUrlService;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class NavigationLinkApiController extends ApiController
{
    public function __construct(private readonly PublicUrlService $publicUrls) {}

    /**
     * Resolve the public URL for a record picked in the navigation link
     * target selector, so the admin form never has to assemble Ziggy routes
     * (and their tenant/subdomain/permalink inputs) itself.
     *
     * @route POST /api/v1/admin/navigation/resolve-url
     *
     * @routeName api.v1.admin.navigation.resolveUrl
     */
    // Authorized in ResolveNavigationUrlRequest: either link editor may look up URLs.
    public function resolveUrl(ResolveNavigationUrlRequest $request): JsonResponse
    {
        $data = $request->validated();

        $url = match ($data['collection']) {
            'pages' => $this->resolvePageUrl($data['id']),
            'news' => $this->resolveNewsUrl($data['id']),
            'calendar' => $this->resolveCalendarUrl($data['id']),
            'institutions' => $this->resolveInstitutionUrl($data['id']),
            'documents' => $this->resolveDocumentUrl($data['id']),
            // Topics aren't a Typesense collection (see NavigationController::getTopicOptions)
            // but share this endpoint since they're still a navigation link target.
            'topics' => $this->resolveTopicUrl($data['id']),
            // Unreachable: the Form Request validates the collection.
            default => null,
        };

        if ($url === null) {
            return $this->jsonError('Record not found.', 404);
        }

        return $this->jsonSuccess(['url' => $url]);
    }

    // Authorized in DescribeNavigationUrlRequest: either link editor may look up URLs.
    public function describeUrl(DescribeNavigationUrlRequest $request, PublicUrlDescriber $describer): JsonResponse
    {
        return $this->jsonSuccess($describer->describe($request->validated('url')));
    }

    /** A draft's address gives away its title, so only someone who may see the draft gets it. */
    private function mayLinkTo(?Model $record): bool
    {
        return $record !== null
            && ($this->publicUrls->isPubliclyReachable($record) || request()->user()->can('view', $record));
    }

    private function resolvePageUrl(int|string $id): ?string
    {
        $page = Page::query()->with('tenant:id,alias')->find($id);

        if (! $this->mayLinkTo($page)) {
            return null;
        }

        return route('page', [
            'lang' => $page->lang,
            'subdomain' => $page->tenant->subdomain(),
            'permalink' => $page->permalink,
        ]);
    }

    private function resolveNewsUrl(int|string $id): ?string
    {
        $news = News::query()->with('tenant:id,alias')->find($id);

        if (! $this->mayLinkTo($news)) {
            return null;
        }

        return LocalizedRouteSlugs::route('news', [
            'news' => $news->permalink,
            'subdomain' => $news->tenant->subdomain(),
        ], $news->lang);
    }

    private function resolveCalendarUrl(int|string $id): ?string
    {
        $calendar = Calendar::query()->find($id);

        if (! $this->mayLinkTo($calendar)) {
            return null;
        }

        return $calendar->publicUrl(app()->getLocale()) ?? route('calendar.event', [
            'lang' => app()->getLocale(),
            'calendar' => $calendar->id,
        ]);
    }

    private function resolveInstitutionUrl(int|string $id): ?string
    {
        $institution = Institution::query()->with('tenant:id,alias')->find($id);

        if (! $this->mayLinkTo($institution)) {
            return null;
        }

        return route('contacts.institution', [
            'lang' => app()->getLocale(),
            'institution' => $institution->id,
            'subdomain' => $institution->tenant->subdomain(),
        ]);
    }

    private function resolveDocumentUrl(int|string $id): ?string
    {
        $document = Document::query()->published()->find($id);

        if (! $document) {
            return null;
        }

        return $document->anonymous_url;
    }

    private function resolveTopicUrl(int|string $id): ?string
    {
        $tag = Tag::query()->topics()->find($id);

        if (! $tag || ! $tag->alias) {
            return null;
        }

        // Topics carry no tenant relation, so — matching the previous client-side
        // resolution this endpoint replaces — they always resolve against `www`.
        return route('topic', [
            'lang' => app()->getLocale(),
            'tag' => $tag->alias,
            'subdomain' => 'www',
        ]);
    }
}
