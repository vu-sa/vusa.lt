<?php

namespace App\Services\LimeSurvey;

class LimeSurveyException extends \RuntimeException
{
    public const string INVALID_SURVEY = 'ERR_INVALID_SURVEY';

    /** Ours: the survey in LimeSurvey is not the one we published. */
    public const string CHANGED = 'ERR_CHANGED';

    public const string SURVEY_ACTIVE = 'ERR_SURVEY_ACTIVE';

    public function __construct(
        string $message,
        public readonly ?string $errorCode = null,
        public readonly ?string $method = null,
    ) {
        parent::__construct($message);
    }

    public static function fromRpcError(string $method, string $status, ?string $errorCode = null): self
    {
        return new self(sprintf('LimeSurvey rejected %s: %s', $method, $status), $errorCode, $method);
    }
}
