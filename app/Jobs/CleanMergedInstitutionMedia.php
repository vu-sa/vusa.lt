<?php

namespace App\Jobs;

use App\Models\Institution;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CleanMergedInstitutionMedia implements ShouldQueue
{
    use Queueable;

    /** @param list<int> $mediaIds */
    public function __construct(public string $sourceId, public array $mediaIds) {}

    public function handle(): void
    {
        $source = new Institution;
        $source->id = $this->sourceId;
        $source->media()->whereKey($this->mediaIds)->get()->each->delete();
    }
}
