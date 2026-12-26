<?php

namespace App\Http\Requests\Concerns;

use App\Actions\ValidateFormBlocks;
use App\Enums\ContentPartEnum;
use App\Models\News;
use App\Models\Page;
use App\Rules\ContentEmbedUrl;
use App\Rules\SafeUrl;
use App\Rules\SoftDeleteRules;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait ValidatesContentParts
{
    /**
     * @return array<string, mixed>
     */
    protected function contentPartRules(string $prefix = 'content.parts'): array
    {
        $rules = [
            'content.parts' => 'required|array',
            'content.parts.*.id' => 'nullable|integer',
            'content.parts.*.type' => ['required', 'string', Rule::in(ContentPartEnum::toArray())],
            'content.parts.*.json_content' => 'present',
            'content.parts.*.order' => 'nullable|integer',

            'content.parts.*.options' => 'nullable|array',
            'content.parts.*.options.formId' => 'exclude_unless:content.parts.*.type,form|required|ulid',
            'content.parts.*.options.showTitle' => 'nullable|boolean',
            'content.parts.*.options.width' => ['nullable', 'string', Rule::in(['prose', 'content', 'wide', 'full'])],
            // Shared RCSection chrome (Editor/RCSectionOptions.vue) — any type that
            // renders through RCSection may carry these. `title` is a plain string for
            // most types but a translatable {lt, en} object for text-box
            // (TextBoxEditor.vue), so accept both shapes: the parent rule lets either a
            // string or an array through, and the .lt/.en rules only match when title is
            // the translatable object. Resolver clamping remains the security boundary.
            'content.parts.*.options.title' => ['nullable'],
            'content.parts.*.options.title.lt' => ['nullable', 'string', 'max:255'],
            'content.parts.*.options.title.en' => ['nullable', 'string', 'max:255'],
            'content.parts.*.options.subtitle' => 'nullable|string|max:255',
            // Band ground (see resources/js/Components/RichContent/bandLayout.ts) — replaces
            // the old background/padding/rounded/divider/bleed authoring surface. `auto`
            // alternates automatically from document position; `plain` removes the ground.
            'content.parts.*.options.presentation' => ['nullable', 'string', Rule::in(['auto', 'plain'])],
            'content.parts.*.options.plainPadding' => ['nullable', 'string', Rule::in(['none', 'compact', 'default'])],
            'content.parts.*.options.verticalSpacing' => ['nullable', 'string', Rule::in(['none', 'compact', 'default'])],

            // section
            'content.parts.*.options.inner' => ['nullable', 'string', Rule::in(['prose', 'content', 'wide', 'full'])],
            'content.parts.*.options.wraps' => ['nullable', 'string', Rule::in(['following', 'none'])],

            // content-grid
            'content.parts.*.options.verticalAlign' => ['nullable', 'string', Rule::in(['stretch', 'start', 'center', 'end'])],

            // link-list
            'content.parts.*.options.source' => ['nullable', 'string', Rule::in(['news', 'pages', 'manual'])],
            'content.parts.*.options.mode' => ['nullable', 'string', Rule::in(['latest', 'specific', 'upcoming', 'range', 'year'])],
            'content.parts.*.options.topicAlias' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9-]+$/'],
            'content.parts.*.options.eventTypeSlug' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9-]+$/'],
            'content.parts.*.options.tenantScope' => 'nullable', // 'current' | 'all' | int[] — shape-checked in the resolver
            'content.parts.*.options.newsIds' => 'nullable|array|max:12',
            'content.parts.*.options.newsIds.*' => 'integer',
            'content.parts.*.options.pageIds' => 'nullable|array|max:12',
            'content.parts.*.options.pageIds.*' => 'integer',
            'content.parts.*.options.limit' => 'nullable|integer|min:1|max:24',
            'content.parts.*.options.style' => ['nullable', 'string', Rule::in(['photo', 'compact', 'cards', 'list'])],
            'content.parts.*.options.emptyMessage' => 'nullable|string|max:255',
            'content.parts.*.json_content.links' => 'nullable|array|max:12',
            'content.parts.*.json_content.links.*.title' => 'nullable|string|max:255',
            'content.parts.*.json_content.links.*.url' => 'nullable|url:http,https|max:2048',
            'content.parts.*.json_content.links.*.imageUrl' => 'nullable|string|max:2048',
            // Editor-only bookkeeping so CollectionSelectDialog can re-open with the
            // currently-pinned items pre-checked (see LinkListEditor.vue); never read
            // by LinkListResolver, which re-fetches the live records by id.
            'content.parts.*.json_content.pinnedNews' => 'nullable|array|max:12',
            'content.parts.*.json_content.pinnedNews.*.id' => 'integer',
            'content.parts.*.json_content.pinnedNews.*.title' => 'nullable|string|max:255',
            'content.parts.*.json_content.pinnedPages' => 'nullable|array|max:12',
            'content.parts.*.json_content.pinnedPages.*.id' => 'integer',
            'content.parts.*.json_content.pinnedPages.*.title' => 'nullable|string|max:255',

            // event-list
            'content.parts.*.options.groupBy' => ['nullable', 'string', Rule::in(['none', 'tenant'])],
            'content.parts.*.options.year' => 'nullable|integer|min:2000|max:'.((int) date('Y') + 2),
            'content.parts.*.options.dateFrom' => 'nullable|date_format:Y-m-d',
            'content.parts.*.options.dateTo' => 'nullable|date_format:Y-m-d|after_or_equal:content.parts.*.options.dateFrom',
            'content.parts.*.options.tenantLabelPrefix' => 'nullable|string|max:32',
            'content.parts.*.options.tenantLabelStyle' => ['nullable', 'string', Rule::in(['full', 'faculty'])],

            // person-quote
            'content.parts.*.options.align' => ['nullable', 'string', Rule::in(['start', 'center'])],
            'content.parts.*.options.showAvatar' => 'nullable|boolean',
            'content.parts.*.json_content.snapshot.userId' => ['nullable', 'integer', SoftDeleteRules::existsLive('users')],
            'content.parts.*.json_content.snapshot.name' => 'nullable|string|max:255',
            'content.parts.*.json_content.snapshot.photoUrl' => 'nullable|string|max:2048',
            'content.parts.*.json_content.snapshot.attribution' => 'nullable|string|max:255',

            // text-box — placeholder/closedMessage are translatable {lt, en} and title
            // lives with the shared chrome rules above (TextBoxEditor.vue).
            'content.parts.*.options.placeholder.lt' => ['nullable', 'string', 'max:512'],
            'content.parts.*.options.placeholder.en' => ['nullable', 'string', 'max:512'],
            'content.parts.*.options.closedMessage.lt' => ['nullable', 'string', 'max:1000'],
            'content.parts.*.options.closedMessage.en' => ['nullable', 'string', 'max:1000'],
            'content.parts.*.options.isClosed' => ['nullable', 'boolean'],

            // timetable — author-written time rows (an "import from meeting" helper
            // pre-fills them, but they persist as a static snapshot afterwards).
            'content.parts.*.json_content.*.startTime' => ['nullable', 'string', 'max:8'],
            'content.parts.*.json_content.*.endTime' => ['nullable', 'string', 'max:8'],
            'content.parts.*.json_content.*.title' => ['nullable', 'string', 'max:255'],
        ];

        $rules += $this->contentPartUrlRules('content.parts', $prefix);

        $parts = $this->input($prefix, []);
        foreach (is_array($parts) ? $parts : [] as $index => $part) {
            $type = is_array($part) ? ($part['type'] ?? null) : null;
            if (in_array($type, ['spotify-embed', 'social-embed'], true)) {
                $rules["content.parts.{$index}.json_content.url"] = [
                    'nullable', 'string', 'url:https', 'max:2048', new ContentEmbedUrl($type),
                ];
            }
        }

        if ($prefix === 'content.parts') {
            return $rules;
        }

        // UpdateContentRequest (the homepage editor) validates a bare `parts` array
        // rather than `content.parts` — rewrite both the field-path keys and any
        // cross-field reference baked into a rule string (dateTo's `after_or_equal`).
        return collect($rules)->mapWithKeys(function ($rule, string $key) use ($prefix) {
            $newKey = Str::replaceFirst('content.parts', $prefix, $key);
            $newRule = is_string($rule) ? str_replace('content.parts', $prefix, $rule) : $rule;

            return [$newKey => $newRule];
        })->all();
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->isMethod('GET') || $this->isMethod('DELETE')) {
                return;
            }

            $prefix = $this->formBlockPartsPath();
            $parts = $this->input($prefix);
            if (! is_array($parts) || ! array_any($parts, fn ($part) => is_array($part) && ($part['type'] ?? null) === ContentPartEnum::FORM->value)) {
                return;
            }

            $errors = ValidateFormBlocks::errors($parts, $prefix, $this->formBlockContentId(), $this->user());
            if ($this->isPrecognitive()) {
                $errors = $this->filterPrecognitiveRules($errors);
            }

            foreach ($errors as $key => $message) {
                $validator->errors()->add($key, $message);
            }
        }];
    }

    protected function formBlockPartsPath(): string
    {
        return 'content.parts';
    }

    protected function formBlockContentId(): ?int
    {
        $record = $this->route('page') ?? $this->route('news');

        return $record instanceof Page || $record instanceof News ? $record->content_id : null;
    }

    /** @return array<string, mixed> */
    protected function contentPartUrlRules(string $prefix, ?string $inputPrefix = null): array
    {
        $rules = [];
        $inputPrefix ??= $prefix;

        foreach (array_keys(Arr::dot((array) $this->input($inputPrefix, []))) as $path) {
            $key = last(explode('.', $path));

            if (in_array($key, ['url', 'href', 'link'], true)) {
                $rules[$prefix.'.'.$path] = ['nullable', 'string', new SafeUrl];
            }
        }

        return $rules;
    }

    /**
     * User-facing messages for the structural rules above (id/type/json_content —
     * not the permissive per-type option union, which exists to reject obviously-wrong
     * input rather than to be explained to an author). Without these, a `present` or
     * `Rule::in()` failure falls back to Laravel's generic "field must be present" /
     * "field is invalid", naming the raw `parts.0.json_content` path.
     *
     * @return array<string, string>
     */
    protected function contentPartMessages(string $prefix = 'content.parts'): array
    {
        $messages = [
            'content.parts.required' => trans('forms.validation.content.parts_required'),
            'content.parts.*.type.required' => trans('forms.validation.content.part_type_required'),
            'content.parts.*.type.in' => trans('forms.validation.content.part_type_exists'),
            'content.parts.*.json_content.present' => trans('forms.validation.content.part_content_required'),
        ];

        if ($prefix === 'content.parts') {
            return $messages;
        }

        return collect($messages)->mapWithKeys(fn (string $message, string $key) => [
            Str::replaceFirst('content.parts', $prefix, $key) => $message,
        ])->all();
    }
}
