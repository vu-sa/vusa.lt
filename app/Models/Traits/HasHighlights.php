<?php

namespace App\Models\Traits;

use App\Services\HtmlSanitizerService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

trait HasHighlights
{
    protected function highlights(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value): array {
                $highlights = is_string($value) ? json_decode($value, true) : $value;
                if (! is_array($highlights)) {
                    return [];
                }

                $strings = array_filter($highlights, static fn (mixed $item): bool => is_string($item) && (bool) $item);

                return array_slice(array_values($strings), 0, 3);
            },
            set: function (?array $value): ?string {
                if ($value === null) {
                    return null;
                }

                $sanitizer = app(HtmlSanitizerService::class);
                $highlights = [];
                foreach ($value as $item) {
                    if (! is_string($item)) {
                        continue;
                    }

                    $html = $sanitizer->sanitizeInlineMarksWithLinks($item);
                    if (! $html || Str::trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
                        continue;
                    }

                    $highlights[] = $html;
                    if (count($highlights) === 3) {
                        break;
                    }
                }

                return json_encode($highlights, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            },
        );
    }
}
