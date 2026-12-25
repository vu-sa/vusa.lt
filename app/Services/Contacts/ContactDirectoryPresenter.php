<?php

namespace App\Services\Contacts;

use App\Enums\InstitutionScope;
use App\Enums\TenantType;
use App\Models\InstitutionType;
use App\Services\InstitutionScopeResolver;
use Illuminate\Database\Eloquent\Collection;

/** The public contact lists: the tabs that join them, and the representative bodies they show. */
class ContactDirectoryPresenter
{
    public const string ALL_CONTACTS = 'all';

    public const string STUDENT_REPRESENTATIVES = 'student-representatives';

    /** A root type with a single body is reached from the directory; a tab for it would open a list of one. */
    private const int MIN_BODIES_FOR_TAB = 2;

    /**
     * @param  InstitutionType|null  $studentRepRoot  its own page lists it, so it gets no category tab
     * @return list<array{key: string, label: string, href: string}>
     */
    public static function tabs(string $subdomain, string $locale, ?InstitutionType $studentRepRoot): array
    {
        $parameters = ['subdomain' => $subdomain, 'lang' => $locale];

        $tabs = [[
            'key' => self::ALL_CONTACTS,
            'label' => __('Visi kontaktai'),
            'href' => route('contacts', $parameters),
        ]];

        $categories = [];

        foreach (self::activeBodiesByRoot() as $root) {
            if ($root['type']->id === $studentRepRoot?->id || $root['count'] < self::MIN_BODIES_FOR_TAB) {
                continue;
            }

            $categories[] = [
                'key' => (string) $root['type']->slug,
                'label' => $root['type']->getTranslation('title', $locale),
                'href' => route('contacts.category', [...$parameters, 'type' => $root['type']->slug]),
            ];
        }

        // Padaliniai is where most visitors go; the rest follow the representatives.
        foreach ($categories as $category) {
            if ($category['key'] === 'padaliniai') {
                $tabs[] = $category;
            }
        }

        if ($studentRepRoot !== null) {
            $tabs[] = [
                'key' => self::STUDENT_REPRESENTATIVES,
                'label' => __('Studentų atstovai'),
                'href' => route('contacts.studentRepresentatives', $parameters),
            ];
        }

        foreach ($categories as $category) {
            if ($category['key'] !== 'padaliniai') {
                $tabs[] = $category;
            }
        }

        return $tabs;
    }

    /** The tab a category page belongs to: that of its topmost type. */
    public static function activeTab(InstitutionType $type, ?InstitutionType $studentRepRoot): string
    {
        $root = self::rootOf($type);

        return $root->id === $studentRepRoot?->id || $type->id === $studentRepRoot?->id
            ? self::STUDENT_REPRESENTATIVES
            : (string) $root->slug;
    }

    /**
     * @param  Collection<int, InstitutionType>  $types  with active institutions, their types, tenant and current duty holders loaded
     * @return list<array{id: int, slug: string|null, title: string, institutions: list<array{id: string, name: string, alias: string|null, governance_scope: InstitutionScope, tenant: array{id: int, alias: string, shortname: string, type: TenantType|null}|null, representatives: list<array{id: string, name: string, email: string|null, photo: string|null, focal_point: string|null}>}>}>
     */
    public static function representativeBodies(Collection $types): array
    {
        $scopes = app(InstitutionScopeResolver::class);
        $rows = [];

        foreach ($types as $type) {
            $institutions = [];

            foreach ($type->institutions as $institution) {
                $tenant = $institution->tenant;

                $institutions[] = [
                    'id' => (string) $institution->id,
                    'name' => (string) $institution->name,
                    'alias' => $institution->alias,
                    'governance_scope' => $scopes->forInstitution($institution),
                    'tenant' => $tenant === null ? null : [
                        'id' => $tenant->id,
                        'alias' => $tenant->alias,
                        'shortname' => (string) $tenant->shortname,
                        'type' => $tenant->type,
                    ],
                    'representatives' => PublicContactPresenter::institutionRepresentatives($institution),
                ];
            }

            if ($institutions !== []) {
                $rows[] = [
                    'id' => $type->id,
                    'slug' => $type->slug,
                    'title' => (string) $type->title,
                    'institutions' => $institutions,
                ];
            }
        }

        return $rows;
    }

    /** @return array<int, array{type: InstitutionType, count: int}> */
    private static function activeBodiesByRoot(): array
    {
        $types = InstitutionType::query()
            ->whereHas('institutions', fn ($query) => $query->where('is_active', true))
            ->withCount(['institutions as active_institutions_count' => fn ($query) => $query->where('is_active', true)])
            ->with('recursiveParent')
            ->orderBy('id')
            ->get();

        $roots = [];

        foreach ($types as $type) {
            $root = self::rootOf($type);

            if (blank($root->slug)) {
                continue;
            }

            $roots[$root->id] ??= ['type' => $root, 'count' => 0];
            $roots[$root->id]['count'] += (int) $type->getAttribute('active_institutions_count');
        }

        return $roots;
    }

    private static function rootOf(InstitutionType $type): InstitutionType
    {
        while ($type->recursiveParent !== null) {
            $type = $type->recursiveParent;
        }

        return $type;
    }
}
