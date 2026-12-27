<?php

namespace App\Services;

use App\Enums\LearningAudienceType;
use App\Enums\LearningImportance;
use App\Enums\LearningStage;
use App\Enums\LearningStepArea;
use App\Enums\LearningStepKind;
use App\Models\LearningAudience;
use App\Models\LearningStep;
use App\Models\Meeting;
use App\Models\User;
use App\Services\Learning\LearningPath;
use App\Services\Learning\ResolvedLearningItem;
use App\Services\Learning\SystemSteps\SystemStepRegistry;

/**
 * @phpstan-type StepPayload array{id: string, key: string|null, isSystem: bool, kind: LearningStepKind, audienceLabel: string, stage: LearningStage|null, importance: LearningImportance, title: string, description: string, actionUrl: string|null, actionLabel: string|null, recordsMeeting: bool, state: string, autoCompleted: bool, automaticallyTracked: bool, completedAt: string|null, skippable: bool, reviewedAt: string|null}
 */
class LearningPathPresenter
{
    /** @return array{currentStage: LearningStage|null, setup: list<StepPayload>, stages: list<array{stage: LearningStage, steps: list<StepPayload>}>, meetingPrep: list<array{audience: array{id: string, label: string}, steps: list<StepPayload>}>} */
    public static function path(LearningPath $path, string $locale): array
    {
        $viewer = auth()->user() ?? $path->user;
        $setup = [];
        $byStage = [];
        foreach ($path->steps as $item) {
            /** @var LearningStep $step */
            $step = $item->item;
            if ($step->area === LearningStepArea::Platform) {
                $setup[] = self::step($item, $viewer, $locale);
            } else {
                $byStage[$item->stage?->value][] = self::step($item, $viewer, $locale);
            }
        }
        $stages = array_map(fn (LearningStage $stage): array => ['stage' => $stage, 'steps' => $byStage[$stage->value] ?? []], LearningStage::cases());
        $meetingPrep = [];
        foreach ($path->meetingPrep->groupBy(fn (ResolvedLearningItem $item): string => $item->audienceKey) as $id => $items) {
            $steps = [];
            foreach ($items as $item) {
                $steps[] = self::step($item, $viewer, $locale);
            }
            $meetingPrep[] = [
                'audience' => ['id' => $id, 'label' => $items->first()->audienceLabel],
                'steps' => $steps,
            ];
        }

        return ['currentStage' => $path->currentStage, 'setup' => $setup, 'stages' => $stages, 'meetingPrep' => $meetingPrep];
    }

    /** @return StepPayload */
    public static function step(ResolvedLearningItem $item, User $viewer, string $locale): array
    {
        /** @var LearningStep $step */
        $step = $item->item;
        $definition = $step->is_system ? (SystemStepRegistry::definitions()[$step->key] ?? null) : null;
        $actionUrl = null;
        $actionLabel = $definition ? (string) __($definition['action'], [], $locale) : null;
        if ($definition === null && $step->kind === LearningStepKind::Action) {
            $actionUrl = filled($step->getTranslation('action_url', $locale)) ? (string) $step->getTranslation('action_url', $locale) : null;
            $actionLabel = filled($step->getTranslation('action_label', $locale)) ? (string) $step->getTranslation('action_label', $locale) : null;
        }

        return [
            'id' => $step->id, 'key' => $step->key, 'isSystem' => $step->is_system,
            'kind' => $step->kind, 'audienceLabel' => $item->audienceLabel,
            'stage' => $item->stage, 'importance' => $item->importance,
            'title' => $definition ? (string) __($definition['title'], [], $locale) : (string) $step->getTranslation('title', $locale),
            // System text is plain; authored descriptions are rich HTML sanitized on write.
            'description' => $definition ? '<p>'.e(__($definition['description'], [], $locale)).'</p>' : (string) $step->getTranslation('description', $locale),
            'actionUrl' => $actionUrl, 'actionLabel' => $actionLabel,
            'recordsMeeting' => $step->is_system && $step->key === 'record_first_meeting' && $viewer->can('create', Meeting::class),
            'state' => $item->state, 'autoCompleted' => $item->autoCompleted,
            'automaticallyTracked' => ($definition['detector'] ?? null) !== null,
            'completedAt' => $item->completedAt?->toIso8601String(),
            'skippable' => $step->kind !== LearningStepKind::MeetingPrep && $item->importance->isSkippable(),
            'reviewedAt' => $step->reviewed_at?->toDateString(),
        ];
    }

    /** @return list<array{id: string, title: string, kind: LearningStepKind, area: LearningStepArea, audiences: list<array{id: string, type: LearningAudienceType, label: string, importance: LearningImportance, stage: LearningStage|null}>, audienceTypes: list<LearningAudienceType>, order: int, isActive: bool, canUpdate: bool}> */
    public static function library(string $locale, ?User $viewer = null): array
    {
        $user = $viewer ?? auth()->user();
        $result = [];
        foreach (LearningStep::query()->ordered()->with(['audiences' => fn ($query) => $query->with(LearningAudience::LABEL_RELATIONS)])->get() as $step) {
            $definition = $step->is_system ? (SystemStepRegistry::definitions()[$step->key] ?? null) : null;
            $canUpdate = $user instanceof User && $user->can('update', $step);
            $result[] = [
                'id' => $step->id,
                'title' => $definition ? (string) __($definition['title'], [], $locale) : (string) $step->getTranslation('title', $locale),
                'kind' => $step->kind, 'area' => $step->area,
                'audiences' => $step->audiences->map(fn (LearningAudience $audience): array => [
                    'id' => $audience->id, 'type' => $audience->type, 'label' => $audience->label($locale),
                    'importance' => $audience->importance, 'stage' => $audience->stage,
                ])->all(),
                'audienceTypes' => $step->audiences->pluck('type')->unique()->values()->all(),
                'order' => $step->order,
                'isActive' => $step->is_active,
                'canUpdate' => $canUpdate,
            ];
        }

        return $result;
    }

    /** @return array{id: string, key: string|null, title: array{lt: string, en: string}, description: array{lt: string, en: string}, action_label: array{lt: string, en: string}, action_url: array{lt: string, en: string}, kind: LearningStepKind, area: LearningStepArea, audiences: list<array{id: string, type: LearningAudienceType, source_id: string|null, tenant_id: int|null, importance: LearningImportance, stage: LearningStage|null, order: int, label: string}>, order: int, is_active: bool, is_system: bool} */
    public static function edit(LearningStep $step): array
    {
        return [
            'id' => $step->id, 'key' => $step->key,
            'title' => ['lt' => (string) $step->getTranslation('title', 'lt', false), 'en' => (string) $step->getTranslation('title', 'en', false)],
            'description' => ['lt' => (string) $step->getTranslation('description', 'lt', false), 'en' => (string) $step->getTranslation('description', 'en', false)],
            'action_label' => ['lt' => (string) $step->getTranslation('action_label', 'lt', false), 'en' => (string) $step->getTranslation('action_label', 'en', false)],
            'action_url' => ['lt' => (string) $step->getTranslation('action_url', 'lt', false), 'en' => (string) $step->getTranslation('action_url', 'en', false)],
            'kind' => $step->kind, 'area' => $step->area,
            'audiences' => $step->audiences->map(fn (LearningAudience $audience): array => [
                'id' => $audience->id, 'type' => $audience->type, 'source_id' => $audience->source_id,
                'tenant_id' => $audience->tenant_id, 'importance' => $audience->importance, 'stage' => $audience->stage,
                'order' => $audience->order, 'label' => $audience->label(app()->getLocale()),
            ])->all(),
            'order' => $step->order, 'is_active' => $step->is_active, 'is_system' => $step->is_system,
        ];
    }
}
