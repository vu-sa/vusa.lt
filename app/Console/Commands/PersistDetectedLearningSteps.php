<?php

namespace App\Console\Commands;

use App\Services\Learning\PersistDetectedLearningProgress;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Persist detected system learning-step completions so activitylog pruning never reopens them')]
#[Signature('learning:persist-detected-steps')]
class PersistDetectedLearningSteps extends Command
{
    public function handle(PersistDetectedLearningProgress $persister): int
    {
        $persisted = $persister->execute();

        $this->info("Persisted {$persisted} detected learning step completion(s).");

        return self::SUCCESS;
    }
}
