<?php

namespace App\Actions\CommandPalette;

use App\Models\DutyType;
use App\Models\EventType;
use App\Models\Form;
use App\Models\InstitutionType;
use App\Models\MailingList;
use App\Models\ProblemCategory;
use App\Models\ResourceCategory;
use App\Models\Role;
use App\Models\StudyProgram;
use App\Models\Tag;
use App\Models\Tenant;
use App\Models\User;
use App\Services\FormAccessService;
use App\Services\ModelAuthorizer;
use Illuminate\Database\Eloquent\Builder;

/**
 * Small admin collections loaded once for client-side command palette filtering.
 */
final class BuildCommandPaletteRecords
{
    public function __construct(
        private readonly ModelAuthorizer $authorizer,
        private readonly FormAccessService $formAccess,
    ) {}

    /**
     * @return list<array{key: string, items: list<array{id: string, title: string, alt: string|null, url: string}>}>
     */
    public function execute(User $actor, string $locale): array
    {
        $otherLocale = $locale === 'lt' ? 'en' : 'lt';
        $groups = [];

        foreach ([
            ['institutionTypes', InstitutionType::class, fn () => $this->institutionTypes($locale, $otherLocale)],
            ['dutyTypes', DutyType::class, fn () => $this->dutyTypes($locale, $otherLocale)],
            ['eventTypes', EventType::class, fn () => $this->eventTypes($locale, $otherLocale)],
            ['tags', Tag::class, fn () => $this->tags($actor, $locale, $otherLocale)],
            ['resourceCategories', ResourceCategory::class, fn () => $this->resourceCategories($locale, $otherLocale)],
            ['problemCategories', ProblemCategory::class, fn () => $this->problemCategories($locale, $otherLocale)],
            ['studyPrograms', StudyProgram::class, fn () => $this->studyPrograms($actor, $locale, $otherLocale)],
            ['forms', Form::class, fn () => $this->forms($actor, $locale, $otherLocale)],
            ['roles', Role::class, fn () => $this->roles($locale, $otherLocale)],
            ['tenants', Tenant::class, fn () => $this->tenants()],
            ['mailingLists', MailingList::class, fn () => $this->mailingLists($actor)],
        ] as [$key, $model, $load]) {
            if (! $actor->can('viewAny', $model)) {
                continue;
            }

            $groups[] = [
                'key' => $key,
                'items' => $load(),
            ];
        }

        return $groups;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function institutionTypes(string $locale, string $otherLocale): array
    {
        $items = [];

        foreach (InstitutionType::query()->notArchived()->orderBy('id')->get(['id', 'title']) as $type) {
            $items[] = self::item(
                (string) $type->id,
                (string) $type->getTranslation('title', $locale, true),
                (string) $type->getTranslation('title', $otherLocale, false),
                route('institutionTypes.show', $type, false),
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function dutyTypes(string $locale, string $otherLocale): array
    {
        $items = [];

        foreach (DutyType::query()->notArchived()->orderBy('id')->get(['id', 'title']) as $type) {
            $items[] = self::item(
                (string) $type->id,
                (string) $type->getTranslation('title', $locale, true),
                (string) $type->getTranslation('title', $otherLocale, false),
                route('dutyTypes.show', $type, false),
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function eventTypes(string $locale, string $otherLocale): array
    {
        $url = route('eventTypes.index', absolute: false);
        $items = [];

        foreach (EventType::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']) as $type) {
            $items[] = self::item(
                (string) $type->id,
                (string) $type->getTranslation('name', $locale, true),
                (string) $type->getTranslation('name', $otherLocale, false),
                $url,
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function tags(User $actor, string $locale, string $otherLocale): array
    {
        $canUpdate = $actor->can('update', new Tag);
        $indexUrl = route('tags.index', absolute: false);
        $items = [];

        foreach (Tag::query()->orderBy('id')->get(['id', 'name']) as $tag) {
            $items[] = self::item(
                (string) $tag->id,
                (string) $tag->getTranslation('name', $locale, true),
                (string) $tag->getTranslation('name', $otherLocale, false),
                $canUpdate ? route('tags.index', ['edit' => $tag->id], false) : $indexUrl,
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function resourceCategories(string $locale, string $otherLocale): array
    {
        $url = route('resourceCategories.index', absolute: false);
        $items = [];

        foreach (ResourceCategory::query()->orderBy('id')->get(['id', 'name']) as $category) {
            $items[] = self::item(
                (string) $category->id,
                (string) $category->getTranslation('name', $locale, true),
                (string) $category->getTranslation('name', $otherLocale, false),
                $url,
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function problemCategories(string $locale, string $otherLocale): array
    {
        $url = route('problemCategories.index', absolute: false);
        $items = [];

        foreach (ProblemCategory::query()->orderBy('slug')->get(['id', 'name']) as $category) {
            $items[] = self::item(
                (string) $category->id,
                (string) $category->getTranslation('name', $locale, true),
                (string) $category->getTranslation('name', $otherLocale, false),
                $url,
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function studyPrograms(User $actor, string $locale, string $otherLocale): array
    {
        $readScope = $this->authorizer->scope($actor, 'studyPrograms.read.padalinys');
        $updateScope = $this->authorizer->scope($actor, 'studyPrograms.update.padalinys');
        $updatableTenantIds = $updateScope->granted && ! $updateScope->isAllScope
            ? $updateScope->tenantIds()->map(intval(...))->all()
            : [];
        $indexUrl = route('studyPrograms.index', absolute: false);
        $items = [];

        $programs = StudyProgram::query()
            ->notArchived()
            ->when(! $readScope->isAllScope, fn (Builder $query) => $query->whereIn('tenant_id', $readScope->tenantIds()))
            ->orderBy('id')
            ->get(['id', 'name', 'tenant_id']);

        foreach ($programs as $program) {
            $canEdit = $updateScope->granted
                && ($updateScope->isAllScope || in_array($program->tenant_id, $updatableTenantIds, true));

            $items[] = self::item(
                (string) $program->id,
                (string) $program->getTranslation('name', $locale, true),
                (string) $program->getTranslation('name', $otherLocale, false),
                $canEdit ? route('studyPrograms.edit', $program, false) : $indexUrl,
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function forms(User $actor, string $locale, string $otherLocale): array
    {
        $items = [];

        $forms = $this->formAccess
            ->applyIndexVisibility(Form::query(), $actor)
            ->orderBy('id')
            ->get(['id', 'name']);

        foreach ($forms as $form) {
            $items[] = self::item(
                (string) $form->id,
                (string) $form->getTranslation('name', $locale, true),
                (string) $form->getTranslation('name', $otherLocale, false),
                route('forms.show', $form, false),
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function roles(string $locale, string $otherLocale): array
    {
        $items = [];

        foreach (Role::query()->orderBy('id')->get(['id', 'name', 'title']) as $role) {
            $items[] = self::item(
                (string) $role->id,
                $role->displayTitle($locale),
                (string) $role->getTranslation('title', $otherLocale, false),
                route('responsibilities.show', $role, false),
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function tenants(): array
    {
        $items = [];

        foreach (Tenant::query()->orderBy('fullname')->get(['id', 'fullname', 'shortname']) as $tenant) {
            $items[] = self::item(
                (string) $tenant->id,
                (string) $tenant->fullname,
                (string) $tenant->shortname,
                route('tenants.edit', $tenant, false),
            );
        }

        return $items;
    }

    /** @return list<array{id: string, title: string, alt: string|null, url: string}> */
    private function mailingLists(User $actor): array
    {
        $scope = $this->authorizer->scope($actor, 'mailingLists.read.padalinys');
        $items = [];

        $lists = MailingList::query()
            ->when(! $scope->isAllScope, fn (Builder $query) => $query->whereIn('tenant_id', $scope->tenantIds()))
            ->orderBy('address')
            ->get(['id', 'display_name', 'address']);

        foreach ($lists as $list) {
            $items[] = self::item(
                (string) $list->id,
                (string) $list->display_name,
                (string) $list->address,
                route('mailingLists.show', $list, false),
            );
        }

        return $items;
    }

    /** @return array{id: string, title: string, alt: string|null, url: string} */
    private static function item(string $id, string $primary, string $other, string $url): array
    {
        $title = $primary !== '' ? $primary : $other;
        $alt = $other !== '' && $other !== $title ? $other : null;

        return [
            'id' => $id,
            'title' => $title,
            'alt' => $alt,
            'url' => $url,
        ];
    }
}
