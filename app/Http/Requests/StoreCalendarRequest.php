<?php

namespace App\Http\Requests;

use App\Actions\Calendar\ResolveCalendarPermalink;
use App\Models\Meeting;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StoreCalendarRequest extends CalendarRequest
{
    #[\Override]
    protected string $tenantScopePermission = 'calendars.create.padalinys';

    #[\Override]
    protected function prepareForValidation(): void
    {
        $meeting = $this->linkableMeeting();

        // The meeting owns the timing, as in Meeting::syncCalendarEventTiming().
        if ($meeting !== null) {
            $this->merge([
                'date' => $meeting->start_time->format('Y-m-d H:i:s'),
                'end_date' => $meeting->end_time?->isAfter($meeting->start_time) ? $meeting->end_time->format('Y-m-d H:i:s') : null,
            ]);
        }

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
            'event_type_id' => ['nullable', 'integer', Rule::exists('event_types', 'id')->withoutTrashed()],
            'meeting_id' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                $meeting = $this->linkableMeeting();

                match (true) {
                    $meeting === null => $fail(__('meetings.announce.link_unavailable')),
                    ! $meeting->isAnnounceableInCalendar() => $fail(__('meetings.announce.external_not_allowed')),
                    $meeting->calendarEvent()->exists() => $fail(__('meetings.announce.already_announced')),
                    default => null,
                };
            }],
        ]);
    }

    /** The chosen meeting, if the user may change it: an announcement decides what the public sees of it. */
    private function linkableMeeting(): ?Meeting
    {
        $id = $this->input('meeting_id');
        $meeting = is_string($id) && $id !== '' ? Meeting::query()->find($id) : null;

        return $meeting !== null && $this->user()?->can('update', $meeting) ? $meeting : null;
    }
}
