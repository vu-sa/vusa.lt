<?php

namespace App\Services\LimeSurvey;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * LimeSurvey 7 RemoteControl 2 (JSON-RPC v1: params are positional). Reads used for display return
 * null on failure; everything publishing depends on throws. Traps: `.ai/rules/limesurvey.md`.
 */
class LimeSurveyClient
{
    /** Comfortably under LimeSurvey's own session lifetime. */
    private const int SESSION_TTL = 60 * 30;

    private const int TIMEOUT = 20;

    private const array LOCAL_HOSTS = ['limesurvey', 'localhost', '127.0.0.1'];

    public function isConfigured(): bool
    {
        return (bool) config('services.limesurvey.enabled')
            && $this->mayReachServer()
            && filled(config('services.limesurvey.url'))
            && filled(config('services.limesurvey.username'))
            && filled(config('services.limesurvey.password'));
    }

    /** A copied production .env must not publish from staging or a developer's machine. */
    private function mayReachServer(): bool
    {
        return match (true) {
            app()->environment('staging') => false,
            app()->environment('local') => in_array(parse_url((string) config('services.limesurvey.url'), PHP_URL_HOST), self::LOCAL_HOSTS, true),
            default => true,
        };
    }

    public function endpoint(): string
    {
        return rtrim((string) config('services.limesurvey.url'), '/').'/index.php/admin/remotecontrol';
    }

    public function participationUrl(int $surveyId): string
    {
        $base = config('services.limesurvey.public_url') ?: config('services.limesurvey.url');

        return rtrim((string) $base, '/').'/index.php/'.$surveyId;
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws LimeSurveyException
     */
    public function listSurveys(): array
    {
        try {
            $surveys = $this->call('list_surveys', []);
        } catch (LimeSurveyException $exception) {
            // An empty instance is reported as an error status without an error code.
            if (str_contains($exception->getMessage(), 'No surveys found')) {
                return [];
            }

            throw $exception;
        }

        return is_array($surveys) ? array_values($surveys) : [];
    }

    /**
     * @return array{completed: int, incomplete: int, total: int}|null
     */
    public function getSummary(int $surveyId): ?array
    {
        $summary = $this->read('get_summary', [$surveyId, 'all']);

        if (! is_array($summary) || ! isset($summary['completed_responses'])) {
            return null;
        }

        return [
            'completed' => (int) $summary['completed_responses'],
            'incomplete' => (int) ($summary['incomplete_responses'] ?? 0),
            // LimeSurvey's "full_responses" counts every row, unfinished ones included.
            'total' => (int) ($summary['full_responses'] ?? 0),
        ];
    }

    /**
     * Completed responses as `{column: code}` rows. They pass through memory only.
     *
     * @return list<array<string, mixed>>
     *
     * @throws LimeSurveyException
     */
    public function exportResponses(int $surveyId): array
    {
        try {
            $export = $this->call('export_responses', [$surveyId, 'json', null, 'complete', 'code', 'short']);
        } catch (LimeSurveyException $exception) {
            if ($exception->errorCode === 'ERR_NO_DATA') {
                return [];
            }

            throw $exception;
        }

        $decoded = is_string($export) ? json_decode((string) base64_decode($export, true), true) : null;

        if (! is_array($decoded) || ! is_array($decoded['responses'] ?? null)) {
            throw new LimeSurveyException('LimeSurvey returned an unreadable export.', method: 'export_responses');
        }

        return array_values(array_filter($decoded['responses'], is_array(...)));
    }

    /**
     * Null means the survey does not exist; an unreachable LimeSurvey throws.
     *
     * @param  list<string>  $properties
     * @return array<string, mixed>|null
     *
     * @throws LimeSurveyException
     */
    public function findSurvey(int $surveyId, array $properties): ?array
    {
        try {
            $result = $this->call('get_survey_properties', [$surveyId, $properties]);
        } catch (LimeSurveyException $exception) {
            if ($exception->errorCode === LimeSurveyException::INVALID_SURVEY) {
                return null;
            }

            throw $exception;
        }

        if (! is_array($result)) {
            throw new LimeSurveyException('LimeSurvey returned invalid survey properties.', method: 'get_survey_properties');
        }

        return $result;
    }

    /** @return list<array<string, mixed>> */
    public function listGroups(int $surveyId): array
    {
        $groups = $this->call('list_groups', [$surveyId]);

        return is_array($groups) ? array_values($groups) : [];
    }

    /**
     * @return list<array<string, mixed>> Questions and subquestions.
     *
     * @throws LimeSurveyException
     */
    public function listQuestions(int $surveyId): array
    {
        try {
            $questions = $this->call('list_questions', [$surveyId]);
        } catch (LimeSurveyException $exception) {
            if (str_contains($exception->getMessage(), 'No questions found')) {
                return [];
            }

            throw $exception;
        }

        return is_array($questions) ? array_values($questions) : [];
    }

    public function questionRelevance(int $questionId): ?string
    {
        $result = $this->call('get_question_properties', [$questionId, ['relevance']]);
        $relevance = is_array($result) ? ($result['relevance'] ?? null) : null;

        return is_string($relevance) || is_int($relevance) ? (string) $relevance : null;
    }

    /**
     * @return list<string>
     *
     * @throws LimeSurveyException
     */
    public function answerCodes(int $questionId): array
    {
        $result = $this->call('get_question_properties', [$questionId, ['answeroptions']]);
        $options = is_array($result) ? ($result['answeroptions'] ?? []) : [];

        return is_array($options) ? array_map(strval(...), array_keys($options)) : [];
    }

    /**
     * @return array<string, string>
     *
     * @throws LimeSurveyException
     */
    public function questionAttributes(int $questionId): array
    {
        $result = $this->call('get_question_properties', [$questionId, ['attributes']]);
        $attributes = is_array($result) ? ($result['attributes'] ?? []) : [];

        return is_array($attributes) ? array_map(strval(...), array_filter($attributes, is_scalar(...))) : [];
    }

    /**
     * LimeSurvey answers a taken id with a random one, so the caller must compare.
     *
     * @throws LimeSurveyException
     */
    public function importSurvey(string $lssXml, int $surveyId): int
    {
        $imported = $this->call('import_survey', [base64_encode($lssXml), 'lss', null, $surveyId]);

        if (! is_numeric($imported)) {
            throw new LimeSurveyException('LimeSurvey did not return a survey id.', method: 'import_survey');
        }

        return (int) $imported;
    }

    /**
     * @param  array<string, string>  $properties
     *
     * @throws LimeSurveyException
     */
    public function setSurveyProperties(int $surveyId, array $properties): void
    {
        $result = $this->call('set_survey_properties', [$surveyId, $properties]);

        // Each field is saved on its own; a refused one is `false` or missing in a successful answer.
        foreach (array_keys($properties) as $property) {
            if (! is_array($result) || ($result[$property] ?? false) !== true) {
                throw new LimeSurveyException("LimeSurvey did not save the survey setting {$property}.", method: 'set_survey_properties');
            }
        }
    }

    /**
     * Irreversible: LimeSurvey locks the questions of an active survey.
     *
     * @param  array<string, string>  $settings
     *
     * @throws LimeSurveyException
     */
    public function activateSurvey(int $surveyId, array $settings): void
    {
        $this->call('activate_survey', [$surveyId, $settings]);
    }

    // =========================================================================
    // Transport
    // =========================================================================

    /**
     * A call whose failure is tolerable: logged, and reported as null.
     *
     * @param  list<mixed>  $params
     */
    private function read(string $method, array $params): mixed
    {
        try {
            return $this->call($method, $params);
        } catch (LimeSurveyException $e) {
            Log::warning('LimeSurvey read failed', ['method' => $method, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Issue one RPC call, re-authenticating once if the session key has expired.
     *
     * @param  list<mixed>  $params
     *
     * @throws LimeSurveyException
     */
    private function call(string $method, array $params): mixed
    {
        if (! $this->isConfigured()) {
            throw new LimeSurveyException('LimeSurvey is not configured.', method: $method);
        }

        $result = $this->dispatch($method, array_merge([$this->sessionKey()], $params));

        if ($this->isExpiredSession($result)) {
            Cache::forget($this->sessionCacheKey());
            $result = $this->dispatch($method, array_merge([$this->sessionKey()], $params));
        }

        return $this->unwrap($method, $result);
    }

    /**
     * Send the JSON-RPC envelope and return the raw `result` member.
     *
     * Params are positional and passed through verbatim — the session key, where one is
     * needed, is prepended by the caller.
     *
     * @param  list<mixed>  $params
     *
     * @throws LimeSurveyException
     */
    private function dispatch(string $method, array $params): mixed
    {
        try {
            $response = Http::timeout(self::TIMEOUT)
                ->asJson()
                ->acceptJson()
                ->post($this->endpoint(), [
                    'method' => $method,
                    'params' => array_values($params),
                    'id' => 1,
                ]);
        } catch (\Throwable $e) {
            throw new LimeSurveyException(
                sprintf('Could not reach LimeSurvey (%s): %s', $method, $e->getMessage()),
                method: $method,
            );
        }

        if ($response->failed()) {
            throw new LimeSurveyException(
                sprintf('LimeSurvey returned HTTP %d for %s.', $response->status(), $method),
                method: $method,
            );
        }

        $body = $response->json();

        if (! is_array($body)) {
            throw new LimeSurveyException(sprintf('LimeSurvey returned a non-JSON body for %s.', $method), method: $method);
        }

        if (filled($body['error'] ?? null)) {
            throw new LimeSurveyException(
                sprintf('LimeSurvey error on %s: %s', $method, is_string($body['error']) ? $body['error'] : json_encode($body['error'])),
                method: $method,
            );
        }

        return $body['result'] ?? null;
    }

    /**
     * LimeSurvey reports most failures inside a 200 response, as a `status` array.
     *
     * @throws LimeSurveyException
     */
    private function unwrap(string $method, mixed $result): mixed
    {
        if (is_array($result) && isset($result['status']) && is_string($result['status'])) {
            $errorCode = isset($result['error_code']) && is_string($result['error_code'])
                ? $result['error_code']
                : null;

            // "OK" is a success payload for methods that return nothing meaningful.
            if (strcasecmp($result['status'], 'OK') !== 0) {
                throw LimeSurveyException::fromRpcError($method, $result['status'], $errorCode);
            }
        }

        return $result;
    }

    private function isExpiredSession(mixed $result): bool
    {
        if (! is_array($result)) {
            return false;
        }

        $status = $result['status'] ?? null;
        $code = $result['error_code'] ?? null;

        return $code === 'ERR_INVALID_SESSION'
            || (is_string($status) && str_contains(strtolower($status), 'invalid session key'));
    }

    /**
     * A cached session key, or a freshly minted one.
     *
     * A failed login is never cached — the next request should try again rather than be
     * locked out for the whole TTL.
     *
     * @throws LimeSurveyException
     */
    private function sessionKey(): string
    {
        $key = Cache::get($this->sessionCacheKey());

        if (is_string($key) && $key !== '') {
            return $key;
        }

        // get_session_key is the one method that takes credentials instead of a session key.
        $key = $this->dispatch('get_session_key', [
            (string) config('services.limesurvey.username'),
            (string) config('services.limesurvey.password'),
        ]);

        if (! is_string($key) || $key === '') {
            throw new LimeSurveyException('LimeSurvey refused the RPC credentials.', method: 'get_session_key');
        }

        Cache::put($this->sessionCacheKey(), $key, self::SESSION_TTL);

        return $key;
    }

    /** Keyed by server and user, so a changed .env never reuses another server's session. */
    private function sessionCacheKey(): string
    {
        return 'limesurvey.session.'.sha1($this->endpoint().'|'.config('services.limesurvey.username'));
    }
}
