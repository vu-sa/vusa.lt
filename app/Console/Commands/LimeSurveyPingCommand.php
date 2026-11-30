<?php

namespace App\Console\Commands;

use App\Services\LimeSurvey\LimeSurveyClient;
use App\Services\LimeSurvey\LimeSurveyException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Smoke test for the LimeSurvey connection.
 *
 * Answers, in one command, the three things that usually go wrong before any survey code
 * is worth debugging: are the credentials right, is the RPC interface switched on in
 * LimeSurvey's Global settings -> Interfaces, and can this container reach the host.
 */
#[Description('Check that the LimeSurvey RemoteControl API is reachable and the credentials work')]
#[Signature('limesurvey:ping')]
class LimeSurveyPingCommand extends Command
{
    public function handle(LimeSurveyClient $client): int
    {
        if (! $client->isConfigured()) {
            $this->error('LimeSurvey is not configured.');
            $this->line('Set LIMESURVEY_ENABLED, LIMESURVEY_URL, LIMESURVEY_RPC_USER and LIMESURVEY_RPC_PASSWORD in .env.');

            return self::FAILURE;
        }

        $this->line('Endpoint: '.$client->endpoint());

        try {
            $surveys = $client->listSurveys();
        } catch (LimeSurveyException $exception) {
            $this->error($exception->getMessage());
            $this->line('Check that Global settings -> Interfaces -> RPC interface is JSON-RPC and the login is right.');

            return self::FAILURE;
        }

        $this->info(sprintf('Connected. %d survey(s) visible to this user.', count($surveys)));

        if ($surveys !== []) {
            $this->table(
                ['sid', 'title', 'active', 'expires'],
                array_map(fn (array $s): array => [
                    $s['sid'] ?? '?',
                    $s['surveyls_title'] ?? '?',
                    $s['active'] ?? '?',
                    $s['expires'] ?? '-',
                ], array_slice($surveys, 0, 20)),
            );
        }

        return self::SUCCESS;
    }
}
