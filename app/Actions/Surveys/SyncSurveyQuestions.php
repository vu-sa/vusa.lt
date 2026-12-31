<?php

namespace App\Actions\Surveys;

use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\User;
use App\Services\Surveys\SurveyTemplateLinks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Enums\ActivityEvent;

final readonly class SyncSurveyQuestions
{
    public function __construct(private WriteSurveyTree $write) {}

    /** @param array{sections: list<array<string, mixed>>, revision?: int} $tree */
    public function execute(Survey $survey, User $actor, array $tree): void
    {
        DB::transaction(function () use ($survey, $actor, $tree): void {
            $locked = Survey::query()->lockForUpdate()->findOrFail($survey->id);
            Gate::forUser($actor)->authorize('update', $locked);

            if (isset($tree['revision']) && $locked->content_revision !== (int) $tree['revision']) {
                throw ValidationException::withMessages(['revision' => __('surveys.validation.survey_revision')]);
            }

            $sections = $tree['sections'];
            $questions = array_merge(...array_column($sections, 'questions'));
            $existingSections = $locked->sections()->get()->keyBy('id');
            $existingQuestions = $locked->questions()->get()->keyBy('id');
            $this->authorizeIds($sections, $existingSections->all());
            $this->authorizeIds($questions, $existingQuestions->all());
            SurveyTemplateLinks::validate($sections, $locked->tenant_id, $this->links($existingSections), $this->links($existingQuestions));

            $before = $locked->questionOutline();
            $this->write->execute($locked, $sections, $existingSections, $existingQuestions);
            $locked->increment('content_revision');
            $after = $locked->questionOutline();

            if ($before !== $after) {
                activity()->performedOn($locked)->causedBy($actor)->event(ActivityEvent::Updated)
                    ->withChanges(['attributes' => ['questions' => $after], 'old' => ['questions' => $before]])
                    ->log('updated');
            }
        }, attempts: 3);
    }

    private function authorizeIds(array $rows, array $existing): void
    {
        foreach (array_column($rows, 'id') as $id) {
            abort_if($id !== null && ! isset($existing[$id]), 403);
        }
    }

    /** @param iterable<SurveySection|SurveyQuestion> $nodes */
    private function links(iterable $nodes): array
    {
        $links = [];
        foreach ($nodes as $node) {
            if ($node->survey_template_version_id !== null) {
                $links[$node->survey_template_version_id][$node->template_key] = true;
            }
        }

        return $links;
    }
}
