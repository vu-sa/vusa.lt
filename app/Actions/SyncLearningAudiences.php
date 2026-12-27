<?php

namespace App\Actions;

use App\Enums\LearningAudienceType;
use App\Models\KnowledgeItem;
use App\Models\LearningAudience;
use App\Models\LearningStep;
use App\Support\Activity\RelationLog;

class SyncLearningAudiences
{
    public static function execute(LearningStep|KnowledgeItem $step, array $audiences): void
    {
        RelationLog::around($step, 'audiences', fn (): array => self::labels($step), fn () => self::sync($step, $audiences));
    }

    /** @return list<string> */
    private static function labels(LearningStep|KnowledgeItem $step): array
    {
        $locale = app()->getLocale();

        return $step->audiences()->with(LearningAudience::LABEL_RELATIONS)->get()
            ->map(fn (LearningAudience $audience): string => implode(' · ', array_filter([
                $audience->label($locale),
                (string) __("learning.importance.{$audience->importance->value}", [], $locale),
                $audience->stage === null ? null : (string) __("learning.stages.{$audience->stage->value}", [], $locale),
            ])))->values()->all();
    }

    private static function sync(LearningStep|KnowledgeItem $step, array $audiences): void
    {
        $kept = [];
        foreach ($audiences as $data) {
            $id = $data['id'] ?? null;
            $audience = $id !== null ? $step->audiences()->find($id) : null;
            abort_if($id !== null && $audience === null, 403);
            unset($data['id']);
            if ($step instanceof LearningStep && $step->is_system) {
                abort_if($audience === null, 403);
                $audience->update(collect($data)->only(['stage', 'order'])->all());
            } else {
                $data = array_replace(['tenant_id' => null, 'stage' => null, 'order' => 0], $data);
                if ($step instanceof KnowledgeItem) {
                    $data['stage'] = null;
                }
                $data['source_id'] = $data['type'] === LearningAudienceType::Everyone->value ? null : $data['source_id'];
                if ($audience !== null) {
                    $audience->update($data);
                } else {
                    $audience = $step->audiences()->create($data);
                }
            }
            $kept[] = $audience->id;
        }
        if (! $step instanceof LearningStep || ! $step->is_system) {
            $step->audiences()->whereNotIn('id', $kept)->delete();
        }
    }
}
