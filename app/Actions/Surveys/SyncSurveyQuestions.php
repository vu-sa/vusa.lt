<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\Survey;
use App\Models\SurveyQuestionTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Enums\ActivityEvent;

class SyncSurveyQuestions
{
    /** @param list<array<string, mixed>> $questions */
    public function execute(Survey $survey, User $actor, array $questions): void
    {
        DB::transaction(function () use ($survey, $actor, $questions): void {
            $locked = Survey::query()->lockForUpdate()->findOrFail($survey->id);
            Gate::forUser($actor)->authorize('update', $locked);

            $existingTemplateIds = $locked->questions()->whereNotNull('survey_question_template_id')
                ->reorder()->distinct()->pluck('survey_question_template_id');
            $newTemplateIds = collect(array_column($questions, 'survey_question_template_id'))
                ->filter()->diff($existingTemplateIds)->values();
            $available = SurveyQuestionTemplate::query()->availableTo($locked->tenant_id)
                ->whereKey($newTemplateIds)->sharedLock()->pluck('id');
            $allowed = $existingTemplateIds->concat($available)->flip();

            $questionsToCreate = [];
            foreach ($questions as $order => $question) {
                $templateId = $question['survey_question_template_id'] ?? null;
                if ($templateId !== null && ! $allowed->has($templateId)) {
                    throw ValidationException::withMessages([
                        "questions.{$order}.survey_question_template_id" => __('surveys.validation.template_unavailable'),
                    ]);
                }

                $type = SurveyQuestionType::from($question['type']);
                $questionsToCreate[] = [
                    ...$question,
                    'type' => $type,
                    'options' => $type->hasOptions() ? $question['options'] : null,
                    'order' => $order,
                ];
            }

            $before = $locked->questionOutline();

            $locked->questions()->delete();
            $locked->questions()->createMany($questionsToCreate);

            $after = $locked->questionOutline();

            if ($before !== $after) {
                activity()->performedOn($locked)->causedBy($actor)->event(ActivityEvent::Updated)
                    ->withChanges(['attributes' => ['questions' => $after], 'old' => ['questions' => $before]])
                    ->log('updated');
            }
        });
    }
}
