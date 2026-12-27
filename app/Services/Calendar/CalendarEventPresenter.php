<?php

namespace App\Services\Calendar;

use App\Enums\CalendarHeroStyleEnum;
use App\Models\Calendar;
use App\Support\Media\ImageData;

/** @phpstan-import-type ImageDataArray from ImageData */
final class CalendarEventPresenter
{
    /**
     * @return array{id: int, title: string, description: string|null, date: string, end_date: string|null,
     *     is_all_day: bool, is_remote: bool, is_international: bool, location: string|null, organizer: string|null,
     *     cto_url: string|null, facebook_url: string|null, hero_style: CalendarHeroStyleEnum,
     *     main_image_url: string|null, main_image_media: ImageDataArray|null, main_image_focal_point: string|null,
     *     tenant: array{id: int, alias: string, shortname: string, fullname: string},
     *     event_type: array{id: int, name: string, slug: string}|null, images: list<ImageDataArray>,
     *     public_url: string|null}
     */
    public static function present(Calendar $event, ?string $locale = null): array
    {
        $tenant = $event->tenant;
        $eventType = $event->eventType;

        return [
            'id' => $event->id,
            'title' => (string) $event->title,
            'description' => $event->description,
            'date' => $event->date->toISOString(),
            'end_date' => $event->end_date?->toISOString(),
            'is_all_day' => $event->is_all_day,
            'is_remote' => $event->is_remote,
            'is_international' => $event->is_international,
            'location' => $event->location,
            'organizer' => $event->organizer,
            'cto_url' => $event->cto_url,
            'facebook_url' => $event->facebook_url,
            'hero_style' => $event->hero_style,
            'main_image_url' => $event->main_image_url,
            'main_image_media' => $event->main_image_media,
            'main_image_focal_point' => $event->main_image_focal_point,
            'tenant' => [
                'id' => $tenant->id,
                'alias' => $tenant->alias,
                'shortname' => $tenant->shortname,
                'fullname' => $tenant->fullname,
            ],
            'event_type' => $eventType === null ? null : [
                'id' => $eventType->id,
                'name' => (string) $eventType->name,
                'slug' => $eventType->slug,
            ],
            'images' => $event->imageGallery('images'),
            'public_url' => $event->publicUrl($locale ?? app()->getLocale()),
        ];
    }
}
