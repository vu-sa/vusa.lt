<?php

use App\Services\ContentResolution\ContentPartResolver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Transitional(text-box): remove when no text-box parts remain and production has run this migration.
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $parts = DB::table('content_parts')->where('type', 'text-box')->orderBy('id')->lockForUpdate()->get();
            if ($parts->isEmpty()) {
                return;
            }

            $owners = [];
            $singleBoxes = [];
            foreach ($parts->groupBy('content_id') as $contentId => $boxes) {
                $owner = $this->owner($contentId);
                if ($owner === null) {
                    throw new RuntimeException("Text box content {$contentId} has no owner.");
                }

                $owners[$contentId] = $owner;
                if ($boxes->count() === 1 && $owner->kind !== 'homepage') {
                    $singleBoxes[$owner->kind][$owner->id] = $boxes->first();
                }
            }

            foreach ($parts as $part) {
                $part->options = json_decode($part->options ?? '{}', true, flags: JSON_THROW_ON_ERROR) ?? [];
                $part->closed = filter_var($part->options['isClosed'] ?? false, FILTER_VALIDATE_BOOLEAN);
            }

            $partners = $this->partners($singleBoxes, $owners);
            $expected = DB::table('text_box_submissions')->count();
            $registrations = $responses = 0;
            $converted = [];
            $now = now();

            foreach ($parts as $part) {
                if (isset($converted[$part->id])) {
                    continue;
                }

                $group = [$part];
                if (isset($partners[$part->id])) {
                    $group[] = $partners[$part->id];
                }

                [$formRegistrations, $formResponses] = $this->convert($group, $owners, $now);
                $registrations += $formRegistrations;
                $responses += $formResponses;

                foreach ($group as $box) {
                    $converted[$box->id] = true;
                }
            }

            if ($registrations !== $expected || $responses !== $expected) {
                throw new RuntimeException("Expected {$expected} text box answers, found {$registrations} registrations and {$responses} field responses.");
            }

            DB::afterCommit(static function (): void {
                Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
                Cache::tags(['pages'])->flush();
                Cache::tags(['homepage'])->flush();
            });
        });
    }

    private function owner(int $contentId): ?object
    {
        // Content::owner() checks news, then pages, then the homepage tenant. Include trashed records.
        foreach (['news', 'pages'] as $table) {
            $owner = DB::table($table)->where('content_id', $contentId)->first(['id', 'tenant_id', 'title', 'lang', 'other_lang_id']);
            if ($owner !== null) {
                $owner->kind = $table;

                return $owner;
            }
        }

        $owner = DB::table('tenant_homepage_contents AS homepage')
            ->join('tenants', 'tenants.id', '=', 'homepage.tenant_id')
            ->where('homepage.content_id', $contentId)
            ->first(['homepage.tenant_id', 'homepage.locale AS lang', 'tenants.fullname AS title']);
        if ($owner !== null) {
            $owner->kind = 'homepage';
        }

        return $owner;
    }

    private function partners(array $singleBoxes, array $owners): array
    {
        $links = [];
        foreach ($singleBoxes as $boxes) {
            foreach ($boxes as $box) {
                $owner = $owners[$box->content_id];
                $other = $boxes[$owner->other_lang_id] ?? null;
                if ($other === null) {
                    continue;
                }

                $otherOwner = $owners[$other->content_id];
                if ($owner->tenant_id === $otherOwner->tenant_id && $box->closed === $other->closed
                    && in_array($owner->lang, ['lt', 'en'], true) && in_array($otherOwner->lang, ['lt', 'en'], true)
                    && $owner->lang !== $otherOwner->lang) {
                    $links[$box->id][$other->id] = $other;
                    $links[$other->id][$box->id] = $box;
                }
            }
        }

        $partners = [];
        foreach ($links as $id => $candidates) {
            $other = reset($candidates);
            // Ambiguous links must not merge answers from unrelated translations.
            if (count($candidates) === 1 && count($links[$other->id]) === 1) {
                $partners[$id] = $other;
            }
        }

        return $partners;
    }

    private function convert(array $boxes, array $owners, DateTimeInterface $now): array
    {
        $first = $boxes[0];
        $owner = $owners[$first->content_id];
        $title = $this->translations($boxes, $owners, 'title');
        if ($title['lt'] === '' && $title['en'] === '') {
            $title = [];
            foreach ($boxes as $box) {
                $boxOwner = $owners[$box->content_id];
                $title[$boxOwner->lang] = $boxOwner->title;
            }
            $title = array_intersect_key($title, ['lt' => true, 'en' => true])
                + ['lt' => $owner->title, 'en' => $owner->title];
        }

        $formId = strtolower((string) Str::ulid());
        $timestamps = ['created_at' => $now, 'updated_at' => $now];
        DB::table('forms')->insert([
            'id' => $formId,
            'tenant_id' => $owner->tenant_id,
            'name' => $this->json($title),
            'path' => null,
            'publish_time' => null,
            'is_anonymous' => false,
            'close_time' => $first->closed ? $now : null,
            'closed_message' => $this->json($this->translations($boxes, $owners, 'closedMessage')),
            ...$timestamps,
        ]);
        $fieldId = DB::table('form_fields')->insertGetId([
            'form_id' => $formId,
            'label' => $this->json($title),
            'placeholder' => $this->json($this->translations($boxes, $owners, 'placeholder')),
            'type' => 'string',
            'subtype' => 'textarea',
            'is_required' => true,
            'order' => 1,
            ...$timestamps,
        ]);

        $answers = DB::table('text_box_submissions')->whereIn('content_part_id', array_column($boxes, 'id'));
        $expected = $answers->count();
        foreach ($answers->lazyById() as $answer) {
            $dates = ['created_at' => $answer->created_at, 'updated_at' => $answer->updated_at];
            $registrationId = DB::table('registrations')->insertGetId([
                'form_id' => $formId,
                'user_id' => $answer->user_id,
                ...$dates,
            ]);
            DB::table('field_responses')->insert([
                'registration_id' => $registrationId,
                'form_field_id' => $fieldId,
                'response' => $this->json(['value' => $answer->text]),
                ...$dates,
            ]);
        }

        $registrations = DB::table('registrations')->where('form_id', $formId)->count();
        $responses = DB::table('field_responses')->where('form_field_id', $fieldId)->count();
        if ($registrations !== $expected || $responses !== $expected) {
            throw new RuntimeException("Expected {$expected} answers for form {$formId}, found {$registrations} registrations and {$responses} field responses.");
        }

        foreach ($boxes as $box) {
            $layout = array_filter(array_intersect_key($box->options, ['width' => true, 'verticalSpacing' => true, 'presentation' => true]));
            DB::table('content_parts')->where('id', $box->id)->update([
                'type' => 'form',
                'json_content' => '{}',
                'options' => $this->json(['formId' => $formId] + $layout),
                'updated_at' => DB::raw('updated_at'),
            ]);
        }

        return [$registrations, $responses];
    }

    private function translations(array $boxes, array $owners, string $key): array
    {
        $translations = ['lt' => '', 'en' => ''];
        foreach ($boxes as $box) {
            foreach (count($boxes) === 1 ? ['lt', 'en'] : [$owners[$box->content_id]->lang] as $locale) {
                $value = $box->options[$key] ?? [];
                $otherLocale = $locale === 'lt' ? 'en' : 'lt';
                foreach (is_array($value) ? [$value[$locale] ?? '', $value[$otherLocale] ?? ''] : [$value] as $text) {
                    if (is_string($text) && trim($text) !== '') {
                        $translations[$locale] = $text;
                        break;
                    }
                }
            }
        }

        return $translations;
    }

    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public function down(): void
    {
        throw new RuntimeException('Text box conversion is irreversible.');
    }
};
