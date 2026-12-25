<?php

namespace App\Actions;

use App\Actions\Calendar\ResolveCalendarPermalink;
use App\Actions\Media\RefreshImageMedia;
use App\Models\Calendar;
use App\Support\Media\ImageConversions;
use App\Support\StagingProtection;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DuplicateCalendarAction
{
    public static function execute(Calendar $calendar): Calendar
    {
        return DB::transaction(function () use ($calendar) {
            // Eager load relationships to avoid N+1 queries
            $calendar->load(['media', 'tags']);

            // Replicate the calendar item
            $newCalendar = $calendar->replicate();

            // Handle translatable title field properly
            $rawTitle = $newCalendar->getTranslations('title');
            if (! empty($rawTitle)) {
                // For translatable fields, append to each language
                foreach ($rawTitle as $locale => $title) {
                    $suffix = $locale === 'lt' ? __('(kopija)', [], 'lt') : __('(kopija)', [], 'en');
                    $newCalendar->setTranslation('title', $locale, ($title ?? '').' '.$suffix);
                }
            } else {
                // For simple string fields or when no translations exist
                $newCalendar->title = ($newCalendar->title ?? '').' '.__('(kopija)');
            }

            $permalinks = app(ResolveCalendarPermalink::class);

            foreach (['lt', 'en'] as $locale) {
                $newCalendar->setTranslation('permalink', $locale, $permalinks->forCopy($calendar, $locale));
            }

            // A meeting has one announcement; publishing a second one would also open its agenda.
            $newCalendar->meeting_id = null;
            $newCalendar->is_draft = true;
            $newCalendar->save();

            $newCalendar->tags()->attach($calendar->tags->modelKeys());

            // Copy media files if they exist
            if ($calendar->media->isNotEmpty()) {
                StagingProtection::ensureDiskIsWritable(config('media-library.disk_name'));

                $copies = $calendar->media->map(
                    fn (Media $media): Media => $media->copyWithConversions($newCalendar, $media->collection_name),
                );

                if ($copies->every(ImageConversions::areComplete(...))) {
                    $newCalendar->unsetRelation('media');
                    DB::afterCommit(fn () => RefreshImageMedia::execute($newCalendar, $copies->first()->collection_name));
                }
            }

            $newCalendar->unsetRelations();

            return $newCalendar;
        });
    }
}
