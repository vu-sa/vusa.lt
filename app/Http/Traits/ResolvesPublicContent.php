<?php

namespace App\Http\Traits;

use App\Enums\ContentPartEnum;
use App\Models\Content;
use App\Models\ContentPart;
use App\Models\News;
use App\Services\ContentHeadingAnchors;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\ContentResolution\ResolutionContext;
use App\Services\ContentResolution\Resolvers\FormBlockResolver;
use App\Settings\FormSettings;
use App\Support\HeadingOutline;
use Illuminate\Support\Facades\Cache;

/**
 * Mixed into `PublicController` so every public page controller can resolve its rich
 * content's dynamic blocks (link-list, event-list, the news/calendar bridge) the same
 * way, without each controller re-deriving the ResolutionContext.
 */
trait ResolvesPublicContent
{
    /**
     * @return array<int, array<string, mixed>> resolved payloads keyed by content-part id
     */
    protected function resolveContentParts(?Content $content): array
    {
        if ($content !== null) {
            $normalized = HeadingOutline::normalize(app(ContentHeadingAnchors::class)->normalize($content->parts->map(fn (ContentPart $part) => [
                'type' => $part->type,
                'json_content' => $part->json_content->toArray(),
                'options' => $part->options?->toArray(),
            ])->all()));
            foreach ($content->parts as $index => $part) {
                $part->json_content = $normalized[$index]['json_content'];
                $part->options = $normalized[$index]['options'];
            }
        }
        $parts = $content?->parts->filter(
            fn (ContentPart $part) => in_array($part->type, ContentPartResolver::resolvableTypes(), true)
        );

        if ($parts === null || $parts->isEmpty()) {
            return [];
        }

        $locale = app()->getLocale();

        // Keyed by the blocks' own settings, so editing a block needs no flush. The short TTL
        // bounds time-relative modes (`upcoming`, `latest`); source-model saves flush the tag.
        $version = md5(serialize($parts->map(fn (ContentPart $part) => [$part->id, $part->type, $part->options, $part->json_content])->values()->all()));

        $formParts = $parts->where('type', ContentPartEnum::FORM->value);
        if ($formParts->isNotEmpty()) {
            $settings = app(FormSettings::class);
            $version .= ':'.md5(serialize([$settings->member_registration_form_id, $settings->student_rep_registration_form_id]));
        }

        $observedAt = now();

        return Cache::tags([ContentPartResolver::CACHE_TAG])->remember(
            "resolved_parts:{$this->tenant->id}:{$locale}:{$this->subdomain}:{$version}",
            function () use ($parts, $formParts, $observedAt): int {
                $maximum = $parts->contains(fn (ContentPart $part) => in_array($part->type, ['news', 'link-list'], true))
                    ? News::publicationCacheSeconds(600, $observedAt)
                    : 600;

                return FormBlockResolver::cacheSeconds($formParts, $maximum, $observedAt);
            },
            fn () => app(ContentPartResolver::class)->resolveAll($parts, new ResolutionContext(
                tenant: $this->tenant,
                locale: $locale,
                subdomain: $this->subdomain,
            )),
        );
    }
}
