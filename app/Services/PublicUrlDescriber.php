<?php

namespace App\Services;

use App\Helpers\ShortUrlHelper;
use App\Http\Controllers\Public\PublicPageController;
use App\Models\Calendar;
use App\Models\Document;
use App\Models\Institution;
use App\Models\News;
use App\Models\Page;
use App\Models\Tag;
use App\Models\Tenant;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use TypeError;

class PublicUrlDescriber
{
    /** @var array<string, string> */
    private const array RECORD_TYPES = [
        'page' => 'pages',
        'news' => 'news',
        'calendar.show' => 'calendar',
        'calendar.event' => 'calendar',
        'calendar.event.legacy' => 'calendar',
        'contacts.alias' => 'institutions',
        'contacts.institution' => 'institutions',
        'topic' => 'topics',
        'document.short' => 'documents',
    ];

    public function __construct(private readonly PublicUrlService $publicUrls, private readonly Router $router) {}

    /** @return array{kind: string, type: string|null, title: string|null, host: string|null, state: string|null} */
    public function describe(string $url): array
    {
        $url = trim($url);

        if ($url === '' || $url === '#') {
            return $this->result('none');
        }

        $parts = parse_url($url);

        if ($parts === false) {
            return $this->result('external');
        }

        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        $scheme = strtolower($parts['scheme'] ?? '');
        $path = '/'.trim($parts['path'] ?? '', '/');

        if (in_array($scheme, ['mailto', 'tel'], true)) {
            return $this->result('external');
        }

        if (! $this->isWebAddress($url, $host, $scheme, $path)) {
            return $this->result('external', host: $host !== '' ? $host : null);
        }

        $documentUrls = array_unique([$url, Str::before($url, '#')]);
        $document = Document::query()->whereIn('anonymous_url', $documentUrls)->get()
            ->first(fn (Document $document) => in_array($document->anonymous_url, $documentUrls, true));

        if ($document !== null) {
            return $this->describeRecord('documents', $document, config('app.locale'));
        }

        $appUrl = rtrim(config('app.url'), '/');
        $appHost = parse_url($appUrl, PHP_URL_HOST);
        $appDomain = Str::after($appHost, '.');
        $productionDomain = config('vusa.public_domain');
        $subdomain = $host === '' ? 'www' : $this->subdomain($host, $appDomain, $productionDomain);

        if ($subdomain === null) {
            return $this->result('external', host: $host);
        }

        $matchUrl = Str::replaceFirst($appHost, $subdomain.'.'.$appDomain, $appUrl).str_replace(' ', '%20', $path);

        return $this->describeInternal($url, $matchUrl, $path, $subdomain, $productionDomain);
    }

    /** @return array{kind: string, type: string|null, title: string|null, host: string|null, state: string|null} */
    private function describeInternal(string $url, string $matchUrl, string $path, string $subdomain, string $productionDomain): array
    {
        if (in_array(Str::before(ltrim(rawurldecode($path), '/'), '/'), ['uploads', 'files'], true)) {
            return $this->result('internal');
        }

        $route = $this->matchRoute($matchUrl);

        if ($route === null) {
            return $this->result('internal');
        }

        $name = $route->getActionName() === PublicPageController::class.'@page' ? 'page' : $route->getName();
        if ($name === null || ! isset(self::RECORD_TYPES[$name])) {
            return $this->result('internal');
        }

        $locale = $route->parameter('lang') ?? config('app.locale');
        $record = $this->findRecord($name, $route, $locale, $subdomain)
            ?? $this->retiredRecord($url, $name, $route, $locale, $subdomain, $productionDomain);

        return $this->describeRecord(self::RECORD_TYPES[$name], $record, $locale);
    }

    private function isWebAddress(string $url, string $host, string $scheme, string $path): bool
    {
        $decodedPath = rawurldecode($path);

        if (str_contains($url, '\\') || preg_match('/[\x00-\x1f\x7f]/', $url.$decodedPath)
            || ! mb_check_encoding($url.$decodedPath, 'UTF-8')) {
            return false;
        }

        if ($host === '') {
            return $scheme === '' && ! str_starts_with($url, '//');
        }

        return in_array($scheme, ['', 'http', 'https'], true);
    }

    private function subdomain(string $host, string $appDomain, string $productionDomain): ?string
    {
        foreach (array_unique([$appDomain, $productionDomain]) as $domain) {
            if ($host === $domain) {
                return 'www';
            }

            if (str_ends_with($host, '.'.$domain)) {
                $label = Str::beforeLast($host, '.'.$domain);

                return preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/D', $label) ? $label : null;
            }
        }

        return null;
    }

    private function matchRoute(string $url): ?Route
    {
        try {
            $request = Request::create($url);
        } catch (BadRequestException) {
            // An app served from a bare IP address has no valid subdomains.
            return null;
        }

        $fallback = null;

        foreach ($this->router->getRoutes()->get('GET') as $route) {
            if (! $route->matches($request)) {
                continue;
            }

            if (! $route->isFallback) {
                return (clone $route)->bind($request);
            }

            $fallback ??= $route;
        }

        // Binding mutates the Route object stored in the router.
        return $fallback === null ? null : (clone $fallback)->bind($request);
    }

    private function findRecord(string $name, Route $route, string $locale, string $subdomain): ?Model
    {
        return match ($name) {
            'page' => $this->tenantRecord(new Page, $subdomain, $route->parameter('permalink')),
            'news' => $this->tenantRecord(new News, $subdomain, $route->parameter('news')),
            'calendar.show' => Calendar::query()->whereYear('date', $route->parameter('year'))
                ->where("permalink->{$locale}", $route->parameter('permalink'))->first(),
            'calendar.event' => ctype_digit($route->parameter('calendar'))
                ? Calendar::query()->find($route->parameter('calendar')) : null,
            'calendar.event.legacy' => $this->legacyEvent($route, $locale),
            'contacts.alias' => $this->institutionByAlias($route->parameter('institution')),
            'contacts.institution' => Institution::query()->find($route->parameter('institution')),
            'topic' => Tag::query()->where('alias', $route->parameter('tag'))->first(),
            'document.short' => $this->documentByCode($route->parameter('code')),
            default => null,
        };
    }

    private function tenantRecord(Page|News $model, string $subdomain, string $permalink): Page|News|null
    {
        $tenant = in_array($subdomain, ['www', 'naujas', 'static'], true) ? Tenant::main() : Tenant::forAlias($subdomain);

        return $tenant === null ? null : $model->newQuery()
            ->where('tenant_id', $tenant->id)->where('permalink', $permalink)->first();
    }

    private function legacyEvent(Route $route, string $locale): ?Calendar
    {
        $year = (int) $route->parameter('year');
        $month = (int) $route->parameter('month');
        $day = (int) $route->parameter('day');

        if (! checkdate($month, $day, $year) || $year > 9999) {
            return null;
        }

        // Matching a draft here would confirm a guessed title.
        return Calendar::query()->where('is_draft', false)->whereDate('date', sprintf('%04d-%02d-%02d', $year, $month, $day))->get()
            ->first(fn (Calendar $event) => Str::slug($event->getTranslation('title', $locale)) === $route->parameter('slug'));
    }

    private function institutionByAlias(string $alias): ?Institution
    {
        $institution = Institution::query()->where('alias', $alias)->first()
            ?? (Str::isUlid($alias) ? Institution::query()->find($alias) : null)
            ?? $this->publicUrls->resolveInstitutionAlias($alias)?->urlable;

        return $institution instanceof Institution ? $institution : null;
    }

    private function documentByCode(string $code): ?Document
    {
        try {
            $id = ShortUrlHelper::documentIdFromCode($code);
        } catch (TypeError) {
            // Hashids can decode numbers outside the range of a document ID.
            return null;
        }

        return $id === null ? null : Document::query()->find($id);
    }

    private function retiredRecord(string $url, string $name, Route $route, string $locale, string $subdomain, string $productionDomain): ?Model
    {
        if (! in_array($name, ['page', 'news', 'calendar.show', 'contacts.alias', 'contacts.institution'], true)) {
            return null;
        }

        $parameters = array_diff_key($route->parameters(), LocalizedRouteSlugs::SLUGS);

        if ($name === 'page') {
            $parameters['subdomain'] = $subdomain;
        }

        $canonical = LocalizedRouteSlugs::route($name, $parameters, $locale);
        $host = parse_url($canonical, PHP_URL_HOST);
        $production = 'https://'.Str::before($host, '.').'.'.$productionDomain.parse_url($canonical, PHP_URL_PATH);

        foreach (array_unique([$canonical, $production, rtrim(Str::before(Str::before($url, '#'), '?'), '/')]) as $candidate) {
            if (($retired = $this->publicUrls->resolve($candidate)) !== null) {
                return $retired->urlable;
            }
        }

        return null;
    }

    /** @return array{kind: string, type: string|null, title: string|null, host: string|null, state: string|null} */
    private function describeRecord(string $type, ?Model $record, string $locale): array
    {
        if ($record === null) {
            return $this->result('record', type: $type, state: 'missing');
        }

        if (! $this->publicUrls->isPubliclyReachable($record)) {
            return $this->result('record', type: $type, state: 'unpublished');
        }

        $title = match (true) {
            $record instanceof Calendar => $record->getTranslation('title', $locale),
            $record instanceof Institution, $record instanceof Tag => $record->getTranslation('name', $locale),
            $record instanceof Document, $record instanceof News, $record instanceof Page => $record->title,
            default => null,
        };

        return $this->result('record', type: $type, title: is_string($title) ? $title : null, state: 'published');
    }

    /** @return array{kind: string, type: string|null, title: string|null, host: string|null, state: string|null} */
    private function result(string $kind, ?string $type = null, ?string $title = null, ?string $host = null, ?string $state = null): array
    {
        return compact('kind', 'type', 'title', 'host', 'state');
    }
}
