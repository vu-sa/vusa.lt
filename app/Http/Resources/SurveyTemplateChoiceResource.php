<?php

namespace App\Http\Resources;

use App\Enums\SurveyTemplateKind;
use App\Models\SurveyTemplate;
use App\Support\Surveys\SurveyTree;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SurveyTemplate */
class SurveyTemplateChoiceResource extends JsonResource
{
    /** @return array{id: string, name: string, kind: SurveyTemplateKind, category: string|null, version_id: string, version_number: int, question_count: int, question?: array{lt: string, en: string}, type?: string} */
    #[\Override]
    public function toArray(Request $request): array
    {
        $version = $this->latestVersion;
        $tree = SurveyTree::fromArray($version->tree);
        $row = [
            'id' => $this->id,
            'name' => $this->name,
            'kind' => $this->kind,
            'category' => $this->category ?: null,
            'version_id' => $version->id,
            'version_number' => $version->number,
            'question_count' => $tree->questionCount(),
        ];

        if ($this->kind === SurveyTemplateKind::Question) {
            $question = $tree->sections[0]['questions'][0];
            $row['question'] = $question['question'];
            $row['type'] = $question['type'];
        }

        return $row;
    }
}
