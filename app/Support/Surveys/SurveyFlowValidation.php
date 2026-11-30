<?php

namespace App\Support\Surveys;

use LengthException;

final class SurveyFlowValidation
{
    public static function check(SurveyFlow $flow): ?string
    {
        if ($flow->sections === []) {
            return __('surveys.flash.template_empty');
        }

        $reachable = array_fill_keys($flow->reachableSections(), true);
        $empty = [];
        $unreachable = [];

        foreach ($flow->sections as $id => $section) {
            $title = $section->getTranslation('title', app()->getLocale()) ?: $section->getTranslation('title', 'lt', false);

            if ($section->questions->isEmpty()) {
                $empty[] = $title;
            }

            if (! isset($reachable[$id])) {
                $unreachable[] = $title;
            }
        }

        $errors = array_filter([
            $empty === [] ? null : __('surveys.flash.empty_sections', ['sections' => implode(', ', $empty)]),
            $unreachable === [] ? null : __('surveys.flash.unreachable_sections', ['sections' => implode(', ', $unreachable)]),
        ]);

        if ($errors !== []) {
            return implode(' ', $errors);
        }

        try {
            (new RelevanceCompiler($flow))->compile();
        } catch (LengthException) {
            return __('surveys.flash.relevance_too_long');
        }

        return null;
    }
}
