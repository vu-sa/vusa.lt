<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestionTemplate;
use App\Models\SurveySection;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Enums\ActivityEvent;

class SyncSurveyQuestions
{
    /** @param array{sections: list<array<string, mixed>>} $tree */
    public function execute(Survey $survey, User $actor, array $tree): void
    {
        DB::transaction(function () use ($survey, $actor, $tree): void {
            $locked = Survey::query()->lockForUpdate()->findOrFail($survey->id);
            Gate::forUser($actor)->authorize('update', $locked);

            $sections = $tree['sections'];
            $questions = array_merge(...array_column($sections, 'questions'));
            $existingSections = $locked->sections()->get()->keyBy('id');
            $existingQuestions = $locked->questions()->get()->keyBy('id');
            $this->authorizeIds($sections, $existingSections->all());
            $this->authorizeIds($questions, $existingQuestions->all());
            $this->validateTemplates($locked, $sections, $questions);

            $before = $locked->questionOutline();
            $locked->questions()->reorder()->whereKeyNot(array_values(array_filter(array_column($questions, 'id'))))->delete();

            foreach ($questions as $index => $question) {
                $existing = $existingQuestions->get($question['id'] ?? '');
                if ($existing !== null && $existing->title !== $question['title']) {
                    $existing->update(['title' => "~{$index}"]);
                }
            }

            $savedSections = [];
            $savedQuestions = [];
            foreach ($sections as $order => $section) {
                $model = $existingSections->get($section['id'] ?? '') ?? $locked->sections()->make();
                $model->fill([
                    'title' => $section['title'] + ['en' => null],
                    'intro' => ($section['intro'] ?? []) + ['lt' => null, 'en' => null],
                    'order' => $order,
                ])->save();
                $savedSections[$section['key']] = $model;

                foreach ($section['questions'] as $position => $question) {
                    $type = SurveyQuestionType::from($question['type']);
                    $item = $existingQuestions->get($question['id'] ?? '') ?? $locked->questions()->make();
                    $item->fill([
                        'title' => $question['title'],
                        'question' => $question['question'] + ['en' => null],
                        'help' => ($question['help'] ?? []) + ['lt' => null, 'en' => null],
                        'survey_section_id' => $model->id,
                        'survey_question_template_id' => $question['survey_question_template_id'] ?? null,
                        'type' => $type,
                        'options' => $type->hasOptions() ? $question['options'] : null,
                        'is_required' => $question['is_required'] ?? false,
                        'order' => $position,
                    ])->save();
                    $savedQuestions[$question['key']] = $item;
                }
            }

            $this->saveReferences($sections, $savedSections, $savedQuestions);
            $retainedSectionIds = array_map(fn (SurveySection $section): string => $section->id, $savedSections);
            $locked->sections()->reorder()->whereKeyNot(array_values($retainedSectionIds))->delete();

            $after = $locked->questionOutline();

            if ($before !== $after) {
                activity()->performedOn($locked)->causedBy($actor)->event(ActivityEvent::Updated)
                    ->withChanges(['attributes' => ['questions' => $after], 'old' => ['questions' => $before]])
                    ->log('updated');
            }
        });
    }

    private function authorizeIds(array $rows, array $existing): void
    {
        foreach (array_column($rows, 'id') as $id) {
            abort_if($id !== null && ! isset($existing[$id]), 403);
        }
    }

    private function validateTemplates(Survey $survey, array $sections, array $questions): void
    {
        $existing = $survey->questions()->whereNotNull('survey_question_template_id')
            ->reorder()->distinct()->pluck('survey_question_template_id');
        $new = collect(array_column($questions, 'survey_question_template_id'))->filter()->diff($existing)->unique()->values();
        $available = SurveyQuestionTemplate::query()->availableTo($survey->tenant_id)
            ->whereKey($new)->sharedLock()->pluck('id');
        $allowed = $existing->concat($available)->flip();

        foreach ($sections as $index => $section) {
            foreach ($section['questions'] as $position => $question) {
                $id = $question['survey_question_template_id'] ?? null;
                if ($id !== null && ! $allowed->has($id)) {
                    throw ValidationException::withMessages([
                        "sections.{$index}.questions.{$position}.survey_question_template_id" => __('surveys.validation.template_unavailable'),
                    ]);
                }
            }
        }
    }

    private function saveReferences(array $sections, array $savedSections, array $savedQuestions): void
    {
        foreach ($sections as $section) {
            $next = $this->destination($section['next'], $savedSections);
            $savedSections[$section['key']]->update([
                'next_section_id' => $next['section_id'],
                'ends_survey' => $next['ends'],
                'decides_by_question_id' => ($savedQuestions[$section['decides_by'] ?? ''] ?? null)?->id,
                'branches' => array_map(fn (array $branch): array => [
                    'code' => $branch['code'],
                    ...$this->destination($branch['to'], $savedSections),
                ], $section['branches']),
            ]);

            foreach ($section['questions'] as $question) {
                $visibility = $question['visible_if'] ?? null;
                if ($visibility !== null) {
                    $visibility['rules'] = array_map(fn (array $rule): array => [
                        'question_id' => $savedQuestions[$rule['question']]->id,
                        ...Arr::only($rule, ['operator', 'value']),
                        ...(isset($rule['row']) ? ['row' => $rule['row']] : []),
                    ], $visibility['rules']);
                }

                $savedQuestions[$question['key']]->update(['visible_if' => $visibility]);
            }
        }
    }

    /** @return array{section_id: string|null, ends: bool} */
    private function destination(array $destination, array $sections): array
    {
        return [
            'section_id' => $destination['type'] === 'section' ? $sections[$destination['key']]->id : null,
            'ends' => $destination['type'] === 'end',
        ];
    }
}
