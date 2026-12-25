<?php

namespace App\Services\Appearance;

use App\Models\Institution;
use App\Models\Tenant;
use App\Models\User;

/**
 * The photos a person may put on Pradžia's hero: VU SA's own from the public directory and the photo
 * of each padalinys. A choice is stored as `community:<key>` or `tenant:<id>`; `auto` follows their padalinys.
 *
 * @phpstan-type HeroPhoto array{key: string, url: string, thumb: string, srcset: string|null, focalPoint: string|null, label: string|null}
 */
final class HeroPhotos
{
    public const string AUTO = 'auto';

    /** @var array<string, array{path: string, focalPoint: string}> */
    private const array COMMUNITY = [
        'turtle' => ['path' => 'become-a-member/20250510_VUSA-144.webp', 'focalPoint' => '60% 40%'],
        'members' => ['path' => 'become-a-member/20250510_VUSA-156.webp', 'focalPoint' => '50% 60%'],
        'jump' => ['path' => 'become-a-member/20250510_VUSA-88.webp', 'focalPoint' => '60% 45%'],
        'training' => ['path' => 'become-a-member/mokymai2025-5.webp', 'focalPoint' => '50% 55%'],
        'procession' => ['path' => 'become-a-member/VU SA 24-25-01.webp', 'focalPoint' => '35% 55%'],
        'courtyard' => ['path' => 'become-a-member/VU SA 24-25-06.webp', 'focalPoint' => '50% 50%'],
        'selfie' => ['path' => 'become-a-member/VU SA 24-25-09.webp', 'focalPoint' => '55% 55%'],
        'concert' => ['path' => 'become-a-member/VU SA 24-25-18.webp', 'focalPoint' => '50% 55%'],
        'camp' => ['path' => 'photos/stovykla.jpg', 'focalPoint' => '50% 55%'],
        'university' => ['path' => 'photos/vu.jpg', 'focalPoint' => '65% 55%'],
    ];

    /** @return list<HeroPhoto> */
    public function community(): array
    {
        $photos = [];

        foreach (array_keys(self::COMMUNITY) as $key) {
            $photos[] = $this->communityPhoto($key);
        }

        return $photos;
    }

    /** @return list<HeroPhoto> */
    public function tenants(): array
    {
        $photos = [];

        $tenants = Tenant::query()->representational()->with('primary_institution.media')
            ->orderByDesc('type')->orderBy('shortname')->get();

        foreach ($tenants as $tenant) {
            $photo = $this->tenantPhoto($tenant);

            if ($photo !== null) {
                $photos[] = $photo;
            }
        }

        return $photos;
    }

    /** @return HeroPhoto|null */
    public function find(string $choice): ?array
    {
        [$source, $key] = array_pad(explode(':', $choice, 2), 2, '');

        if ($source === 'community') {
            return isset(self::COMMUNITY[$key]) ? $this->communityPhoto($key) : null;
        }

        if ($source !== 'tenant' || preg_match('/^[1-9]\d*$/D', $key) !== 1) {
            return null;
        }

        $tenant = Tenant::query()->representational()->with('primary_institution.media')->find((int) $key);

        return $tenant === null ? null : $this->tenantPhoto($tenant);
    }

    /** The person's choice, or their padalinys' photo when they chose none or it is gone. @return HeroPhoto|null */
    public function chosenBy(User $user): ?array
    {
        $choice = $user->ui_preferences['hero_photo'];
        $chosen = is_string($choice) && $choice !== self::AUTO ? $this->find($choice) : null;

        return $chosen ?? $this->own($user);
    }

    /** @return HeroPhoto|null */
    public function own(User $user): ?array
    {
        $user->loadMissing('current_duties.institution.tenant.primary_institution.media');

        return $user->current_duties
            ->map(fn ($duty) => $duty->institution?->tenant?->primary_institution)
            ->filter()->unique('id')->lazy()
            ->map(fn (Institution $institution) => $this->photo(self::AUTO, $institution, null))
            ->first(fn (?array $photo) => $photo !== null);
    }

    /** @return HeroPhoto */
    private function communityPhoto(string $key): array
    {
        $photo = self::COMMUNITY[$key];
        $url = '/images/'.str_replace(' ', '%20', $photo['path']);

        return [
            'key' => 'community:'.$key,
            'url' => $url,
            'thumb' => $url,
            'srcset' => null,
            'focalPoint' => $photo['focalPoint'],
            'label' => __('appearance.photos.'.$key),
        ];
    }

    /** @return HeroPhoto|null */
    private function tenantPhoto(Tenant $tenant): ?array
    {
        return $tenant->primary_institution === null
            ? null
            : $this->photo('tenant:'.$tenant->id, $tenant->primary_institution, (string) $tenant->shortname);
    }

    /** @return HeroPhoto|null */
    private function photo(string $key, Institution $institution, ?string $label): ?array
    {
        $image = $institution->imageData('image');

        return $image === null ? null : [
            'key' => $key,
            'url' => $image['url'],
            'thumb' => $image['thumb'],
            'srcset' => $image['srcset'],
            'focalPoint' => $image['focal_point'],
            'label' => $label,
        ];
    }
}
