<?php

namespace App\Http\Resources;

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyTemplateKind;
use App\Models\SurveyTemplate;
use App\Support\Surveys\SurveyTree;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SurveyTemplate */
class SurveyTemplateChoiceResource extends JsonResource
{
    /** @return array{id: string, name: string, kind: SurveyTemplateKind, category: string|null, version_id: string, version_number: int, question_count: int, question: array{lt: string, en: string}|null, type: SurveyQuestionType|null} */
    #[\Override]
    public function toArray(Request $request): array
    {
        $version = $this->latestVersion;
        $tree = SurveyTree::fromArray($version->tree);
        $question = $this->kind === SurveyTemplateKind::Question ? $tree->sections[0]['questions'][0] : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'kind' => $this->kind,
            'category' => $this->category ?: null,
            'version_id' => $version->id,
            'version_number' => $version->number,
            'question_count' => $tree->questionCount(),
            'question' => $question === null ? null : $question['question'],
            'type' => $question === null ? null : SurveyQuestionType::from($question['type']),
        ];
    }
}
