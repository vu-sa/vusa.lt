<?php

namespace App\Actions\Surveys;

use App\Models\SurveyTemplate;
use App\Models\User;
use App\Services\Surveys\SurveyTemplateUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class DeleteSurveyTemplate
{
    public function __construct(private SurveyTemplateUsage $usage) {}

    public function execute(SurveyTemplate $template, User $actor, bool $permanently = false): bool
    {
        return DB::transaction(function () use ($template, $actor, $permanently): bool {
            $locked = SurveyTemplate::query()->withTrashed($permanently)->lockForUpdate()->findOrFail($template->id);
            Gate::forUser($actor)->authorize($permanently ? 'forceDelete' : 'delete', $locked);

            if (! $permanently) {
                return (bool) $locked->delete();
            }

            abort_unless($locked->trashed(), 403, __('trash.must_be_deleted_first'));
            if ($this->usage->isUsed($locked)) {
                return false;
            }

            // This bulk delete deliberately bypasses the published version's model guard.
            $locked->versions()->delete();

            return (bool) $locked->forceDelete();
        }, attempts: 3);
    }
}
