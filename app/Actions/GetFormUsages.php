<?php

namespace App\Actions;

use App\Enums\ContentPartEnum;
use App\Models\ContentPart;
use App\Models\News;
use App\Models\Page;
use App\Models\Tenant;
use App\Models\User;

final class GetFormUsages
{
    /**
     * @param  list<string>  $formIds
     * @return array<string, list<array{type: 'page'|'news'|'homepage', id: int, title: string, public_url: string|null, edit_url: string|null}>>
     */
    public static function execute(array $formIds, User $user): array
    {
        if ($formIds === []) {
            return [];
        }

        $usages = array_fill_keys($formIds, []);
        $parts = ContentPart::query()
            ->where('type', ContentPartEnum::FORM->value)
            ->whereIn('options->formId', $formIds)
            ->with(['content' => fn ($query) => $query->without('parts')->with([
                'page.tenant', 'news.tenant', 'tenantHomepageContent.tenant',
            ])])
            ->orderBy('id')
            ->get();

        foreach ($parts as $part) {
            $owner = $part->content->owner();
            if ($owner instanceof Page || $owner instanceof News) {
                if ($owner->trashed()) {
                    continue;
                }

                $isPage = $owner instanceof Page;
                $public = $isPage ? $owner->is_active : $owner->isPubliclyVisible();
                $usages[$part->options['formId']][] = [
                    'type' => $isPage ? 'page' : 'news',
                    'id' => $owner->id,
                    'title' => $owner->title,
                    'public_url' => $public ? $owner->publicUrl() : null,
                    'edit_url' => $user->can('update', $owner) ? route($isPage ? 'pages.edit' : 'news.edit', $owner) : null,
                ];
            } elseif ($owner instanceof Tenant) {
                $locale = $part->content->tenantHomepageContent->locale;
                $usages[$part->options['formId']][] = [
                    'type' => 'homepage',
                    'id' => $owner->id,
                    'title' => $owner->fullname,
                    'public_url' => route('home', ['subdomain' => $owner->subdomain(), 'lang' => $locale]),
                    'edit_url' => $user->can('updateMainPage', $owner) ? route('tenants.editMainPage', ['tenant' => $owner, 'locale' => $locale]) : null,
                ];
            }
        }

        return $usages;
    }
}
