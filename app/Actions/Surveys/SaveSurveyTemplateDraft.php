<?php

namespace App\Actions\Surveys;

use App\Models\SurveyTemplate;
use App\Models\User;
use App\Services\Surveys\SurveyTemplateLinks;
use App\Support\Surveys\SurveyTree;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SaveSurveyTemplateDraft
{
    public function execute(SurveyTemplate $template, User $actor, array $payload): void
    {
        DB::transaction(function () use ($template, $actor, $payload): void {
            $locked = SurveyTemplate::query()->lockForUpdate()->findOrFail($template->id);
            Gate::forUser($actor)->authorize('update', $locked);

            if ($locked->revision !== (int) $payload['revision']) {
                throw ValidationException::withMessages(['revision' => __('surveys.validation.template_revision')]);
            }

            $sections = $payload['sections'];
            $existingSections = array_column($locked->draft['sections'], null, 'key');
            $existingQuestions = array_column(array_merge(...array_column($locked->draft['sections'], 'questions')), null, 'key');
            $sectionKeys = $this->keys($sections, $existingSections);
            $questionKeys = $this->keys(array_merge(...array_column($sections, 'questions')), $existingQuestions);

            SurveyTemplateLinks::validate($sections, $locked->tenant_id, exceptTemplateId: $locked->id);

            $draft = SurveyTree::fromArray([
                'settings' => $payload['settings'] ?? null,
                'sections' => array_map(fn (array $section): array => [
                    ...$section,
                    ...$this->identity($section, $sectionKeys, $existingSections),
                    'next' => $this->destination($section['next'], $sectionKeys),
                    'decides_by' => $questionKeys[$section['decides_by']] ?? null,
                    'branches' => array_map(fn (array $branch): array => [
                        'code' => $branch['code'],
                        'to' => $this->destination($branch['to'], $sectionKeys),
                    ], $section['branches']),
                    'questions' => array_map(fn (array $question): array => [
                        ...$question,
                        ...$this->identity($question, $questionKeys, $existingQuestions),
                        'visible_if' => $this->visibility($question['visible_if'] ?? null, $questionKeys),
                    ], $section['questions']),
                ], $sections),
            ]);
            $locked->draft = $draft->toArray();
            $locked->revision++;
            $locked->save();
        }, attempts: 3);
    }

    private function keys(array $rows, array $existing): array
    {
        $keys = [];
        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            abort_if($id !== null && ! isset($existing[$id]), 403);
            $keys[$row['key']] = $id ?? (string) Str::ulid();
        }

        return $keys;
    }

    private function identity(array $row, array $keys, array $existing): array
    {
        $id = $row['id'] ?? null;

        return [
            'key' => $keys[$row['key']],
            'origin' => $id === null ? ($row['template'] ?? null) : $existing[$id]['origin'],
        ];
    }

    private function destination(array $destination, array $keys): array
    {
        return $destination['type'] === 'section'
            ? ['type' => 'section', 'key' => $keys[$destination['key']]]
            : ['type' => $destination['type']];
    }

    private function visibility(?array $visibility, array $keys): ?array
    {
        return $visibility === null ? null : [
            'match' => $visibility['match'],
            'rules' => array_map(fn (array $rule): array => [
                ...$rule, 'question' => $keys[$rule['question']],
            ], $visibility['rules']),
        ];
    }
}
