<?php

namespace App\Http\Requests;

use App\Actions\Calendar\ResolveCalendarPermalink;
use App\Models\Calendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UpdateCalendarRequest extends CalendarRequest
{
    /** A title added to a saved event gives it an address in that language; an existing address is never emptied. */
    #[\Override]
    protected function prepareForValidation(): void
    {
        /** @var Calendar $calendar */
        $calendar = $this->route('calendar');

        // A linked meeting owns the date, so the submitted one is ignored on save.
        $date = $calendar->meeting_id !== null ? $calendar->date->format('Y-m-d') : $this->input('date');

        if (Validator::make(['date' => $date], ['date' => 'required|date'])->fails()) {
            return;
        }

        $permalinks = app(ResolveCalendarPermalink::class);

        foreach (['lt', 'en'] as $locale) {
            $saved = $calendar->getTranslation('permalink', $locale, false);
            $title = $this->input("title.{$locale}");
            $submitted = $this->input("permalink.{$locale}");

            if (filled($saved)) {
                $permalink = blank($submitted) ? $saved : $submitted;
            } elseif (is_string($title) && filled($title)) {
                $base = is_string($submitted) && filled($submitted) ? $submitted : $permalinks->fromTitle($title);
                $permalink = $permalinks->execute($base, $locale, Carbon::parse($date)->format('Y'));
            } else {
                continue;
            }

            $this->merge(['permalink' => array_replace((array) $this->input('permalink', []), [$locale => $permalink])]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    #[\Override]
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'keep_old_url' => 'sometimes|boolean',
            'event_type_id' => ['nullable', 'integer', Rule::exists('event_types', 'id')->withoutTrashed()],
        ]);
    }
}
