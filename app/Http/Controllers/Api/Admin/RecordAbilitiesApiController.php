<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\InstitutionScope;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\Admin\RecordAbilitiesRequest;
use App\Models\Institution;
use App\Services\Institutions\InstitutionPresenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class RecordAbilitiesApiController extends ApiController
{
    public function index(RecordAbilitiesRequest $request): JsonResponse
    {
        $user = $this->requireAuth($request);
        /** @var class-string<Model> $modelClass */
        $modelClass = RecordAbilitiesRequest::MODELS[$request->validated('type')];
        $data = [];

        $query = $modelClass::query()->whereKey($request->validated('ids'));
        if ($modelClass === Institution::class) {
            $query->with(['tenant', 'types']);
        }

        foreach ($query->get() as $model) {
            if (! $user->can('view', $model)) {
                continue;
            }

            if ($model instanceof Institution) {
                $abilities = InstitutionPresenter::abilities($model, $user, readOnly: false);
                $data[(string) $model->getKey()] = [
                    'update' => $abilities['update'],
                    'delete' => $abilities['delete'],
                    'recordActivity' => $abilities['recordMeeting'] || $abilities['reportActivity'],
                    'isInternal' => $model->governance_scope === InstitutionScope::Vusa,
                ];

                continue;
            }

            $data[(string) $model->getKey()] = [
                'update' => $user->can('update', $model),
                'delete' => $user->can('delete', $model),
            ];
        }

        return $this->jsonSuccess((object) $data);
    }
}
