<?php

namespace App\Http\Requests;

use App\Enums\SurveyTemplateKind;
use App\Models\Survey;
use App\Models\SurveyTemplate;
use App\Services\ModelAuthorizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SurveyTemplateChoicesRequest extends FormRequest
{
    private ?Survey $survey = null;

    public function authorize(ModelAuthorizer $authorizer): bool
    {
        if (Str::isUlid($this->input('survey_id'))) {
            $this->survey = $this->model('survey_id', Survey::class);

            return $this->survey === null || $this->user()->can('update', $this->survey);
        }

        $tenantId = $this->input('tenant_id');
        if (filter_var($tenantId, FILTER_VALIDATE_INT) === false) {
            return $this->user()->can('viewAny', SurveyTemplate::class)
                || $this->user()->can('create', Survey::class);
        }

        foreach (['surveys.read.padalinys', 'surveys.create.padalinys', 'surveys.update.padalinys'] as $permission) {
            $scope = $authorizer->scope($this->user(), $permission);
            if ($scope->isAllScope || $scope->tenantIds()->contains((int) $tenantId)) {
                return true;
            }
        }

        return false;
    }

    public function rules(): array
    {
        return [
            'survey_id' => ['bail', 'nullable', 'ulid', 'prohibits:tenant_id', Rule::exists('surveys', 'id')->withoutTrashed()],
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'kind' => ['nullable', Rule::enum(SurveyTemplateKind::class)],
        ];
    }

    public function tenantId(): ?int
    {
        $tenantId = $this->survey !== null ? $this->survey->tenant_id : $this->validated('tenant_id');

        return $tenantId === null ? null : (int) $tenantId;
    }
}
