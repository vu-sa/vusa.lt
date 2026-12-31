<?php

namespace App\Services;

use App\Models\Calendar as CalendarModel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Spatie\IcalendarGenerator\Components\Calendar;
use Spatie\IcalendarGenerator\Components\Event;

class IcalendarService
{
    /**
     * Cache TTL in seconds (1 hour)
     */
    private const int CACHE_TTL = 3600;

    private const int STALE_TTL = 86400;

    /**
     * @param  Collection<CalendarModel>  $calendars  Calendar events to parse
     * @param  bool  $en  Use English translations
     * @return array<Event> Array of ICS Event objects
     */
    private function parseCalendarEventsForICS(Collection $calendars, bool $en = false): array
    {
        // foreach event in calendar
        // create event in ICS
        $events = [];

        foreach ($calendars as $event) {
            $eventObject = Event::create($en ? $event->getTranslation('title', 'en') : $event->getTranslation('title', 'lt'))->uniqueIdentifier((string) $event->id)->startsAt($event->date);

            $eventObject->description($en
                ? strip_tags($event->getTranslation('description', 'en')) : strip_tags($event->getTranslation('description', 'lt')));

            // Many old events have no end date; those at midnight are whole days.
            if ($event->is_all_day || ($event->end_date === null && $event->date->isStartOfDay())) {
                // DTEND is exclusive (RFC 5545), so it names the day after the last one.
                $eventObject->fullDay()->endsAt($event->lastDay()->addDay());
            } elseif ($event->end_date?->greaterThan($event->date)) {
                $eventObject->endsAt($event->end_date);
            } else {
                $eventObject->endsAt($event->date->copy()->addHour());
            }

            if ($event->location) {
                $eventObject->address($en ? $event->getTranslation('location', 'en') : $event->getTranslation('location', 'lt'));
            }

            if ($event->cto_url) {
                $eventObject->url($event->getTranslation('cto_url', $en ? 'en' : 'lt'));
            }

            $events[] = $eventObject;
        }

        return $events;
    }

    public function get(): string
    {
        $lang = in_array(request()->lang, ['lt', 'en'], true) ? request()->lang : 'lt';
        $cacheKey = "ical:calendar:{$lang}";

        return Cache::flexible($cacheKey, [self::CACHE_TTL, self::STALE_TTL], function () use ($lang) {
            if ($lang === 'en') {
                $calendars = CalendarModel::query()->where('is_international', true)->where('is_draft', false)->orderBy('date', 'desc')->select('id', 'date', 'end_date', 'title', 'description', 'location', 'is_all_day', 'cto_url')->take(250)->get();
            } else {
                $calendars = CalendarModel::query()->orderBy('date', 'desc')->where('is_draft', false)->select('id', 'date', 'end_date', 'title', 'description', 'location', 'is_all_day', 'cto_url')->take(250)->get();
            }

            $calendarArray = $this->parseCalendarEventsForICS($calendars, $lang === 'en');

            $calendar = Calendar::create($lang === 'en' ? 'Student activity calendar (VU SR)' : 'Studentiškas kalendorius (VU SA)')->description($lang === 'en' ? 'Calendar of student activities at Vilnius University. Curated by VU Students\' Representation 🔬' : 'Studentiškų veiklų kalendorius Vilniaus universitete. Kuruojamas VU Studentų atstovybės 🔬')->refreshInterval(5)
                ->event($calendarArray)
                ->get();

            return $calendar;
        }, lock: ['seconds' => 30]);
    }

    /**
     * Clear iCal cache for all languages
     */
    public static function clearCache(): void
    {
        Cache::forget('ical:calendar:lt');
        Cache::forget('ical:calendar:en');
    }
}
