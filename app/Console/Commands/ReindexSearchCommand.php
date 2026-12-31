<?php

namespace App\Console\Commands;

use App\Enums\SearchableModelEnum;
use App\Services\Monitoring\MaintenanceRunLog;
use App\Services\Typesense\CollectionSchemaSync;
use App\Services\Typesense\SearchProfiles;
use App\Services\Typesense\StaleSearchDocuments;
use App\Support\Typesense\CollectionSchemaPlan;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Laravel\Scout\Engines\TypesenseEngine;
use RuntimeException;
use Throwable;
use Typesense\Client;
use Typesense\Collection;
use Typesense\Exceptions\ObjectNotFound;

#[Description('Refresh search documents and update Typesense collection schemas in place where possible')]
#[Signature('search:reindex {model? : Searchable model basename} {--dry-run : Preview collection changes} {--fresh : Recreate existing collections} {--maintenance-run= : Dashboard run ID}')]
class ReindexSearchCommand extends Command
{
    public function handle(CollectionSchemaSync $schemas, StaleSearchDocuments $staleDocuments): int
    {
        if (config('app.env') === 'staging' && config('scout.prefix') !== 'staging_') {
            $this->error('Refused: staging Typesense operations require SCOUT_PREFIX=staging_.');

            return self::FAILURE;
        }

        $models = $this->models();
        if ($models === []) {
            $this->error('Unknown searchable model: '.$this->argument('model'));

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $queued = config('scout.queue');
        if (! $dryRun) {
            config(['scout.queue' => false]);
        }

        try {
            $failed = $this->reindex($models, $schemas, $staleDocuments);
            $this->recordProgress('search_settings', count($models), count($models));
        } finally {
            if (! $dryRun) {
                config(['scout.queue' => $queued]);
            }
        }

        return $this->finish($failed, $dryRun);
    }

    /** @return list<class-string> */
    private function models(): array
    {
        $argument = $this->argument('model');
        $models = SearchableModelEnum::getAllModelClasses();

        return array_values(array_filter($models, static fn (string $model): bool => $argument === null || class_basename($model) === $argument));
    }

    private function client(): Client
    {
        $settings = config('scout.typesense.client-settings');

        // typesense-php 6.1 does not apply connection_timeout_seconds to its HTTP client.
        $settings['client'] = new HttpClient([
            'connect_timeout' => (float) ($settings['connection_timeout_seconds'] ?? 2),
            'timeout' => 600,
        ]);
        $settings['num_retries'] = 0;

        return new Client($settings);
    }

    /** @param  list<class-string>  $models */
    private function reindex(array $models, CollectionSchemaSync $schemas, StaleSearchDocuments $staleDocuments): int
    {
        $failed = 0;
        $client = null;

        foreach ($models as $index => $model) {
            $this->recordProgress('collections', $index, count($models));
            try {
                $this->reindexModel($model, $client ??= $this->client(), $schemas, $staleDocuments);
            } catch (Throwable $exception) {
                $failed++;
                report($exception);
                $this->error("Failed to reindex {$model}: ".$exception->getMessage());

                if (! $this->option('fresh')) {
                    $this->line('  If its schema cannot be updated in place, run search:reindex '.class_basename($model).' --fresh.');
                }
            }
        }

        return $failed;
    }

    /** @param  class-string  $modelClass */
    private function reindexModel(string $modelClass, Client $client, CollectionSchemaSync $schemas, StaleSearchDocuments $staleDocuments): void
    {
        $model = new $modelClass;
        if (! ($model->searchableUsing() instanceof TypesenseEngine)) {
            $this->reindexOtherEngine($modelClass);

            return;
        }

        $name = $model->searchableAs();
        $collection = $client->collections[$name];
        $schema = config('scout.typesense.model-settings.'.$modelClass.'.collection-schema');
        $plan = $schemas->plan($schema, $this->retrieve($collection), (bool) $this->option('fresh'));
        $this->info("{$name}: ".$plan->describe().'; import documents and prune stale IDs');

        if ($this->option('dry-run')) {
            return;
        }

        $cacheKey = SearchProfiles::cacheKey(substr($name, strlen(config('scout.prefix', ''))));
        $this->prepareCollection($client, $name, $schema, $plan, $cacheKey);
        $this->import($modelClass);

        // Typesense checks a new required field against every stored document, so stale ones have to go first.
        $pruned = $staleDocuments->prune($collection->documents, $model, $model->getScoutKeyName());
        $this->patchFields($collection, array_values($plan->added));

        $live = $collection->retrieve();
        $verification = $schemas->plan($schema, $live);
        if (! $verification->isUnchanged()) {
            throw new RuntimeException('Schema verification failed: '.$verification->describe());
        }

        Cache::forever($cacheKey, SearchProfiles::VERSION);
        $this->line("  {$live['num_documents']} documents, {$pruned} stale documents pruned");
    }

    /** @return array<string, mixed>|null */
    private function retrieve(Collection $collection): ?array
    {
        try {
            return $collection->retrieve();
        } catch (ObjectNotFound) {
            return null;
        }
    }

    /** @param  array<string, mixed>  $schema */
    private function prepareCollection(Client $client, string $name, array $schema, CollectionSchemaPlan $plan, string $cacheKey): void
    {
        $collection = $client->collections[$name];
        if ($plan->recreateReason !== null) {
            Cache::forget($cacheKey);
            $collection->delete();
        }

        if ($plan->create || $plan->recreateReason !== null) {
            $client->collections->create(['name' => $name, ...$schema]);

            return;
        }

        // A retired required field would reject every imported document, so it is dropped before the import.
        $this->patchFields($collection, [...$this->dropFields($plan->removed + $plan->changed), ...array_values($plan->changed)]);
    }

    /** @param  list<array<string, mixed>>  $fields */
    private function patchFields(Collection $collection, array $fields): void
    {
        if ($fields !== []) {
            $collection->update(['fields' => $fields]);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @return list<array{name: string, drop: true}>
     */
    private function dropFields(array $fields): array
    {
        return array_map(static fn (string $name): array => ['name' => $name, 'drop' => true], array_keys($fields));
    }

    private function import(string $model): void
    {
        if ($this->call('scout:import', ['model' => $model]) !== self::SUCCESS) {
            throw new RuntimeException('Scout import failed for '.$model);
        }
    }

    private function reindexOtherEngine(string $model): void
    {
        $this->info("{$model}: flush and import via Scout");
        if ($this->option('dry-run')) {
            return;
        }

        if ($this->call('scout:flush', ['model' => $model]) !== self::SUCCESS) {
            throw new RuntimeException('Scout flush failed for '.$model);
        }

        $this->import($model);
    }

    private function recordProgress(string $stage, int $completed, int $total): void
    {
        $run = $this->option('maintenance-run');
        if (is_string($run)) {
            app(MaintenanceRunLog::class)->progress($run, $stage, $completed, $total);
        }
    }

    private function finish(int $failed, bool $dryRun): int
    {
        $configExit = self::SUCCESS;
        if (! $dryRun) {
            $this->info('Re-applying Typesense search config (synonyms, curation)...');
            try {
                $configExit = $this->call('typesense:apply-search-config');
            } catch (Throwable $exception) {
                report($exception);
                $this->error($exception->getMessage());
                $configExit = self::FAILURE;
            }
        }

        if ($failed > 0 || $configExit !== self::SUCCESS) {
            $this->error("Reindexing finished with problems ({$failed} model(s) failed).");

            return self::FAILURE;
        }

        $this->info($dryRun ? 'Dry run complete.' : 'Reindexing completed.');

        return self::SUCCESS;
    }
}
