<?php

namespace App\Services;

use App\Models\Calendar;
use App\Models\Document;
use App\Models\Institution;
use App\Models\News;
use App\Models\Page;
use App\Models\PublicUrl;
use App\Models\Tag;
use App\Support\LocalizedRouteSlugs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PublicUrlService
{
    /**
     * Records $url as a retired URL for $model/$locale — the only way a row ever enters
     * public_urls. Called from a model's `saved` hook exactly when its permalink (or whatever
     * else the URL is derived from) actually changed, never speculatively; the *current* URL is
     * never stored anywhere, it's always computed live via the model's own `publicUrl()`.
     */
    public function recordLegacyUrl(Calendar|Institution|News|Page $model, string $locale, string $url): void
    {
        if (! $model->keepsRetiredUrls) {
            // An address used before, left and taken up again still has its row.
            $model->publicUrls()->where('url', $url)->delete();

            return;
        }

        // Re-adopting a permalink that was itself retired earlier, or saving twice in the same
        // request, must not violate the `url` unique index — a matching row already means this
        // exact URL is already on record as retired.
        PublicUrl::query()->firstOrCreate(['url' => $url], [
            'urlable_type' => $model->getMorphClass(),
            'urlable_id' => $model->getKey(),
            'locale' => $locale,
        ]);
    }

    /** @param iterable<string|null> $urls
     * @return array<string, true>
     */
    public function hiddenNewsLinks(iterable $urls, string $subdomain): array
    {
        $baseHost = parse_url(config('app.url'), PHP_URL_HOST);
        $domain = Str::after((string) $baseHost, '.');
        $candidates = [];

        foreach ($urls as $url) {
            if (! is_string($url) || ! preg_match('~^/(lt|en)/(naujiena|news)/([^/]+)/?$~', (string) parse_url($url, PHP_URL_PATH), $match)) {
                continue;
            }

            $host = parse_url($url, PHP_URL_HOST);
            if ($host !== null && (! is_string($host) || ! str_ends_with($host, '.'.$domain))) {
                continue;
            }

            $alias = $host === null ? $subdomain : Str::before($host, '.');
            $origin = $host === null
                ? Str::replaceFirst((string) $baseHost, $subdomain.'.'.$domain, config('app.url'))
                : Str::before($url, $host).$host;
            $href = $origin.rtrim($match[0], '/');
            $candidates[$url] = [$alias, rawurldecode($match[3]), $href];
        }

        if ($candidates === []) {
            return [];
        }

        $live = News::query()->publiclyVisible()->whereIn('permalink', array_column($candidates, 1))
            ->with('tenant')->get()->keyBy(fn (News $article) => $article->tenant->subdomain().'/'.$article->permalink);
        $retired = PublicUrl::query()->where('urlable_type', (new News)->getMorphClass())
            ->whereIn('url', array_column($candidates, 2))->with('urlable')->get()->keyBy('url');

        $hidden = [];
        foreach ($candidates as $url => [$alias, $permalink, $href]) {
            if (! $live->has($alias.'/'.$permalink) && ! $this->isPubliclyReachable($retired->get($href)?->urlable)) {
                $hidden[$url] = true;
            }
        }

        return $hidden;
    }

    public function resolve(string $url): ?PublicUrl
    {
        return PublicUrl::query()->with('urlable')->where('url', $url)->first();
    }

    /**
     * An alias resolves on every subdomain and in both locales, so an old institution address
     * is matched on its last segment rather than the exact URL it was recorded under.
     */
    public function resolveInstitutionAlias(string $alias): ?PublicUrl
    {
        $url = LocalizedRouteSlugs::route('contacts.alias', ['subdomain' => 'www', 'institution' => $alias], 'lt');
        $segment = str_replace(['|', '%', '_'], ['||', '|%', '|_'], substr($url, strrpos($url, '/') + 1));

        return PublicUrl::query()
            ->with('urlable')
            ->where('urlable_type', (new Institution)->getMorphClass())
            ->whereRaw("url LIKE ? ESCAPE '|'", ['%/'.$segment])
            ->first();
    }

    /**
     * Whether $url is already on record as a retired permalink belonging to a *different* record
     * than ($exceptType, $exceptId) — reusing it would either silently steal that record's old
     * redirect right away, or break unrecoverably the next time this new owner itself moves on
     * (recordLegacyUrl()'s own dedup guard would then find the url "already taken" by the other
     * record and skip writing anything). Passing both null checks against every existing owner —
     * the correct check when assigning a permalink to a brand-new record.
     */
    public function isRetiredByAnother(string $url, ?string $exceptType = null, int|string|null $exceptId = null): bool
    {
        $query = PublicUrl::query()->where('url', $url);

        if ($exceptType !== null && $exceptId !== null) {
            $query->where(function ($q) use ($exceptType, $exceptId): void {
                $q->where('urlable_type', '!=', $exceptType)->orWhere('urlable_id', '!=', $exceptId);
            });
        }

        return $query->exists();
    }

    /**
     * Where an alias no institution holds any more should send the visitor, in their language.
     */
    public function institutionAliasDestination(string $alias, string $locale): ?string
    {
        $institution = $this->resolveInstitutionAlias($alias)?->urlable;

        return $institution instanceof Institution ? $this->visibleInstitution($institution)?->publicUrl($locale) : null;
    }

    /**
     * The institution itself, or the one public institution that carries on its work. Several
     * successors leave no single right page, so there is none.
     */
    public function visibleInstitution(Institution $institution): ?Institution
    {
        $seen = [];

        while (! $institution->isPubliclyVisible()) {
            $seen[] = $institution->id;
            $successors = $institution->successors()->get()->unique('id');
            $successor = $successors->first();

            if ($successor === null || $successors->count() > 1 || in_array($successor->id, $seen, true)) {
                return null;
            }

            $institution = $successor;
        }

        return $institution;
    }

    public function destinationFor(PublicUrl $publicUrl): ?string
    {
        $target = $publicUrl->urlable;

        if (! $this->isPubliclyReachable($target)) {
            return null;
        }

        return match (true) {
            $target instanceof Calendar, $target instanceof Institution => $target->publicUrl($publicUrl->locale),
            $target instanceof News, $target instanceof Page => $target->publicUrl(),
            default => null,
        };
    }

    /**
     * A null model is a retired URL whose record has since been deleted (morphTo hides soft-deleted ones).
     */
    public function isPubliclyReachable(?Model $model): bool
    {
        return match (true) {
            $model instanceof Calendar => ! $model->is_draft,
            $model instanceof News => $model->isPubliclyVisible(),
            $model instanceof Page => $model->is_active,
            $model instanceof Institution => $model->isPubliclyVisible(),
            $model instanceof Document => $model->isPublished() && filled($model->anonymous_url),
            $model instanceof Tag => $model->is_topic,
            default => false,
        };
    }
}
