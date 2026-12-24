<?php

namespace App\Http\Requests;

use App\Actions\Calendar\ResolveCalendarPermalink;
use App\Enums\CalendarHeroStyleEnum;
use App\Http\Requests\Concerns\HasImageValidation;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Models\Calendar;
use App\Rules\FacebookUrl;
use App\Rules\SafeUrl;
use App\Rules\SoftDeleteRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CalendarRequest extends FormRequest
{
    use HasImageValidation;
    use ValidatesTenantScope;

    /**
     * The permission whose tenant scope constrains `tenant_id`. Store and Update override it
     * so each uses its own scope.
     */
    protected string $tenantScopePermission = 'calendars.update.padalinys';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title.lt' => 'required|string',
            'title.en' => [Rule::requiredIf($this->boolean('is_international')), 'nullable', 'string'],
            'permalink.lt' => [
                'required', 'string', 'max:255',
                fn (string $attribute, mixed $value, Closure $fail) => $this->assertPermalinkAvailable('lt', (string) $value, $fail),
            ],
            'permalink.en' => [
                'nullable', 'string', 'max:255',
                fn (string $attribute, mixed $value, Closure $fail) => $this->assertPermalinkAvailable('en', (string) $value, $fail),
            ],
            'description.lt' => 'nullable|string',
            'description.en' => $this->needsEnglishDescription()
                ? ['required', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $this->hasVisibleContent($value)) {
                        $fail(__('validation.event_description_en'));
                    }
                }]
                : 'nullable|string',
            'location.lt' => 'nullable|string',
            'location.en' => 'nullable|string',
            'is_remote' => 'boolean',
            'organizer.lt' => 'nullable|string',
            'organizer.en' => 'nullable|string',
            'cto_url.lt' => ['nullable', 'string', new SafeUrl],
            'cto_url.en' => ['nullable', 'string', new SafeUrl],
            'facebook_url' => ['nullable', 'string', new SafeUrl, new FacebookUrl],
            'is_draft' => 'boolean',
            'is_all_day' => 'boolean',
            'is_international' => 'boolean',
            'hero_style' => ['nullable', Rule::enum(CalendarHeroStyleEnum::class)],
            'date' => 'required|date',
            'end_date' => 'nullable|date|after:date',
            'tenant_id' => ['required', 'integer', 'exists:tenants,id', $this->tenantIdInAuthorizedScope($this->tenantScopePermission)],
            'tags' => 'nullable|array',
            'tags.*' => ['integer', SoftDeleteRules::existsLive('tags')],
            ...$this->imageMediaRules('main_image_media', $this->calendar() ?? new Calendar, 'main_image'),
        ];

        // Skip file validation during precognitive requests
        if (! $this->isPrecognitive()) {
            $rules['images'] = $this->imagesArrayRules(maxFiles: 20);
            $rules['images.*'] = $this->galleryImageRules(maxMB: 5);
        }

        return $rules;
    }

    private function calendar(): ?Calendar
    {
        $calendar = $this->route('calendar');

        return $calendar instanceof Calendar ? $calendar : null;
    }

    /**
     * Get custom messages for validator errors.
     */
    #[\Override]
    public function messages(): array
    {
        return [
            ...$this->imageValidationMessages(),
            'title.en.required' => __('validation.event_title_en'),
            'description.en.required' => __('validation.event_description_en'),
        ];
    }

    /** An event for all students is also shown on the English site. */
    private function needsEnglishDescription(): bool
    {
        return $this->boolean('is_international') && $this->hasVisibleContent($this->input('description.lt'));
    }

    /** An emptied editor still submits `<p></p>`. */
    private function hasVisibleContent(mixed $html): bool
    {
        return is_string($html)
            && filled(Str::squish(html_entity_decode(strip_tags($html, '<img><iframe>'), ENT_QUOTES | ENT_HTML5)));
    }

    private function assertPermalinkAvailable(string $locale, string $value, Closure $fail): void
    {
        $date = $this->input('date');

        if (blank($value) || Validator::make(['date' => $date], ['date' => 'required|date'])->fails()) {
            return;
        }

        if (! $this->permalinkAvailable($locale, $value, Carbon::parse($date)->format('Y'))) {
            $fail(__('validation.unique', ['attribute' => "permalink ({$locale})"]));
        }
    }

    private function permalinkAvailable(string $locale, string $value, string $year): bool
    {
        return app(ResolveCalendarPermalink::class)->isAvailable($value, $locale, $year, $this->calendar());
    }
}
