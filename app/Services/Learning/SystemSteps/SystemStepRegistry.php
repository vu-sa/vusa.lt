<?php

namespace App\Services\Learning\SystemSteps;

use App\Enums\LearningAudienceType;
use App\Enums\LearningImportance;
use App\Enums\LearningStage;
use App\Enums\LearningStepArea;
use App\Enums\ResponsibilityPurpose;
use App\Models\LearningStep;

final class SystemStepRegistry
{
    /** @return array<string, array{area: LearningStepArea, audience: LearningAudienceType|ResponsibilityPurpose, stage: LearningStage, importance: LearningImportance, skippable: bool, detector: class-string<SystemStepDetector>|null, persist: bool, title: string, description: string, action: string}> */
    public static function definitions(): array
    {
        $definitions = [
            'install_app' => [LearningStepArea::Platform, LearningAudienceType::Everyone, LearningStage::BeforeStart, LearningImportance::Optional, null, false],
            'browser_push' => [LearningStepArea::Platform, LearningAudienceType::Everyone, LearningStage::BeforeStart, LearningImportance::Optional, BrowserPushDetector::class, false],
            'meet_coordinator' => [LearningStepArea::Representation, ResponsibilityPurpose::StudentRepresentation, LearningStage::BeforeStart, LearningImportance::Essential, null, false],
            'record_first_meeting' => [LearningStepArea::Representation, ResponsibilityPurpose::StudentRepresentation, LearningStage::FirstMonths, LearningImportance::Essential, RecordedMeetingDetector::class, true],
        ];
        $result = [];
        foreach ($definitions as $key => [$area, $audience, $stage, $importance, $detector, $persist]) {
            $result[$key] = [
                'area' => $area, 'audience' => $audience, 'stage' => $stage, 'importance' => $importance,
                'skippable' => $importance->isSkippable(),
                'detector' => $detector,
                'persist' => $persist,
                'title' => "learning.system_steps.{$key}.title",
                'description' => "learning.system_steps.{$key}.description",
                'action' => "learning.system_steps.{$key}.action",
            ];
        }

        return $result;
    }

    public static function hasDetector(LearningStep $step): bool
    {
        if (! $step->is_system || $step->key === null) {
            return false;
        }

        return (self::definitions()[$step->key]['detector'] ?? null) !== null;
    }

    public static function persistsDetection(LearningStep $step): bool
    {
        if (! $step->is_system || $step->key === null) {
            return false;
        }

        return (bool) (self::definitions()[$step->key]['persist'] ?? false);
    }
}
