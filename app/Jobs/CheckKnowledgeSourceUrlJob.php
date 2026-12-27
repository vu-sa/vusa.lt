<?php

namespace App\Jobs;

use App\Models\KnowledgeItemSource;
use App\Services\Learning\SourceUrlChecker;
use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckKnowledgeSourceUrlJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $timeout = 85;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public bool $deleteWhenMissingModels = true;

    private ?string $sourceUrl = null;

    public function __construct(public KnowledgeItemSource $source)
    {
        $this->sourceUrl = $source->url;
    }

    public function uniqueId(): string
    {
        return $this->source->getKey().':'.hash('sha256', (string) $this->sourceUrl);
    }

    public function uniqueFor(): int
    {
        $delay = $this->delay instanceof DateTimeInterface
            ? $this->delay->getTimestamp() - now()->timestamp
            : (int) $this->delay;

        return 900 + max(0, $delay);
    }

    public function handle(SourceUrlChecker $checker): void
    {
        if ($this->sourceUrl === null || $this->source->url === $this->sourceUrl) {
            $checker->check($this->source);
        }
    }
}
