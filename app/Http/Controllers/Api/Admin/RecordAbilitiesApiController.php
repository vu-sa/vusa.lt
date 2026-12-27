<?php

namespace App\Http\Controllers\Api\Admin;

use App\Contracts\Archivable;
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
        } elseif (method_exists($modelClass, 'tenant')) {
            $query->with('tenant');
        }

        foreach ($query->get() as $model) {
            $canView = $user->can('view', $model);

            if ($model instanceof Institution) {
                $abilities = InstitutionPresenter::abilities($model, $user, readOnly: ! $canView);

                if (! $canView && ! $abilities['update'] && ! $abilities['delete'] && ! $abilities['unarchive']) {
                    continue;
                }

                $data[(string) $model->getKey()] = [
                    'update' => $abilities['update'],
                    'delete' => $abilities['delete'],
                    'unarchive' => $abilities['unarchive'],
                    'recordMeeting' => $abilities['recordMeeting'],
                    'reportActivity' => $abilities['reportActivity'],
                    'isInternal' => $model->governance_scope === InstitutionScope::Vusa,
                ];

                continue;
            }

            $abilities = ['update' => $user->can('update', $model), 'delete' => $user->can('delete', $model)];

            if ($model instanceof Archivable) {
                $abilities['unarchive'] = $model->isArchived() && $user->can('unarchive', $model);
            }

            // Updating does not imply reading: some lists show rows the user may only edit.
            if ($canView || $abilities['update'] || $abilities['delete'] || ($abilities['unarchive'] ?? false)) {
                $data[(string) $model->getKey()] = $abilities;
            }
        }

        return $this->jsonSuccess((object) $data);
    }
}
