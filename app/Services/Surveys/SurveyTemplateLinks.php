<?php

namespace App\Services\Surveys;

use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use App\Support\Surveys\SurveyTree;
use Illuminate\Validation\ValidationException;

final class SurveyTemplateLinks
{
    public static function validate(array $sections, ?int $tenantId, array $sectionLinks = [], array $questionLinks = [], ?string $exceptTemplateId = null): void
    {
        $requests = [];

        foreach ($sections as $index => $section) {
            self::add($requests, $section, "sections.{$index}.template", false, $sectionLinks);
            foreach ($section['questions'] as $position => $question) {
                self::add($requests, $question, "sections.{$index}.questions.{$position}.template", true, $questionLinks);
            }
        }

        if ($requests === []) {
            return;
        }

        $versionIds = array_unique(array_column(array_column($requests, 'link'), 'version_id'));
        $templates = SurveyTemplate::query()->availableTo($tenantId)
            ->when($exceptTemplateId, fn ($query, string $id) => $query->whereKeyNot($id))
            ->whereIn('id', SurveyTemplateVersion::query()->whereKey($versionIds)->select('survey_template_id'))
            ->orderBy('id')->sharedLock()->pluck('id');
        $versions = SurveyTemplateVersion::query()->whereKey($versionIds)->whereIn('survey_template_id', $templates)
            ->sharedLock()->get()->mapWithKeys(fn (SurveyTemplateVersion $version): array => [
                $version->id => SurveyTree::fromArray($version->tree),
            ]);

        $errors = [];
        foreach ($requests as $path => ['link' => $link, 'question' => $question]) {
            if (! ($versions->get($link['version_id'])?->contains($link['key'], $question) ?? false)) {
                $errors[$path] = __('surveys.validation.template_unavailable');
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private static function add(array &$requests, array $node, string $path, bool $question, array $existing): void
    {
        $link = $node['template'] ?? null;
        if (($node['id'] ?? null) === null && $link !== null
            && ! isset($existing[$link['version_id']][$link['key']])) {
            $requests[$path] = ['link' => $link, 'question' => $question];
        }
    }
}
