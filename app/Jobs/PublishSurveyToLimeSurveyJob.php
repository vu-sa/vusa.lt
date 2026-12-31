<?php

namespace App\Jobs;

use App\Actions\Surveys\PublishSurvey;
use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\LimeSurvey\LimeSurveyException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class PublishSurveyToLimeSurveyJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public int $maxExceptions = 3;

    /** Below the queue's retry_after, or a slow run would be handed to a second worker. */
    public int $timeout = 80;

    public int $uniqueFor = 900;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Survey $survey)
    {
        $this->afterCommit();
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->survey->id))->releaseAfter(30)->expireAfter(180)];
    }

    public function uniqueId(): string
    {
        return $this->survey->id;
    }

    public function handle(LimeSurveyClient $client, PublishSurvey $publish): void
    {
        if ($this->survey->status !== SurveyStatus::Approved) {
            return;
        }

        $problem = match (true) {
            ! $client->isConfigured() => __('surveys.publish_errors.not_configured'),
            $this->survey->questions()->doesntExist() => __('surveys.publish_errors.no_questions'),
            $this->survey->limesurvey_survey_id === null && $this->survey->ends_at?->isPast() === true => __('surveys.publish_errors.already_ended'),
            default => null,
        };

        if ($problem !== null) {
            $this->survey->forceFill(['sync_status' => 'failed', 'sync_error_message' => $problem])->save();

            return;
        }

        $this->survey->forceFill(['sync_status' => 'syncing', 'sync_error_message' => null])->save();

        try {
            $publish->execute($this->survey);
        } catch (LimeSurveyException $exception) {
            $this->survey->forceFill(['sync_error_message' => $exception->getMessage()])->save();

            throw $exception;
        }
    }

    public function failed(?\Throwable $exception): void
    {
        // Only approved surveys are waiting to be published; a late failure must not touch a live one.
        Survey::query()->whereKey($this->survey->id)->where('status', SurveyStatus::Approved)->update([
            'sync_status' => 'failed',
            'sync_error_message' => $exception?->getMessage(),
        ]);
    }
}
