<?php

namespace App\Http\Requests;

use App\Actions\Calendar\ResolveCalendarPermalink;
use App\Rules\SoftDeleteRules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class StoreCalendarRequest extends CalendarRequest
{
    #[\Override]
    protected string $tenantScopePermission = 'calendars.create.padalinys';

    #[\Override]
    protected function prepareForValidation(): void
    {
        if (Validator::make($this->only('date'), ['date' => 'required|date'])->fails()) {
            return;
        }

        $year = Carbon::parse($this->input('date'))->format('Y');

        $permalinks = app(ResolveCalendarPermalink::class);

        foreach (['lt', 'en'] as $locale) {
            $permalink = $this->input("permalink.{$locale}");

            if (blank($permalink)) {
                $title = $this->input("title.{$locale}");

                if (! is_string($title) || blank($title)) {
                    continue;
                }

                $permalink = $permalinks->fromTitle($title);
            }

            if (! is_string($permalink)) {
                continue;
            }

            $this->merge(['permalink' => array_replace(
                (array) $this->input('permalink', []),
                [$locale => $permalinks->execute($permalink, $locale, $year)],
            )]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    #[\Override]
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'event_type_id' => ['nullable', 'integer', SoftDeleteRules::existsLive('event_types')],
        ]);
    }
}
