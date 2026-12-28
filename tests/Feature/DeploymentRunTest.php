<?php

use App\Console\Commands\DeploymentRun;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Support\Facades\Storage;

/**
 * @param  array<string, int|Throwable>  $results
 * @return ArrayObject<int, string>
 */
function fakeDeploymentSteps(array $results): ArrayObject
{
    $calls = new ArrayObject;

    foreach (DeploymentRun::STEPS as $step) {
        $name = $step['command'];
        $options = collect($step['args'] ?? [])->keys()->map(fn (string $option): string => ' {'.$option.'=}')->implode('');
        app(Kernel::class)->registerCommand(new ClosureCommand($name.$options, function () use ($calls, $name, $results): int {
            $calls->append($name);
            $result = $results[$name] ?? 0;

            return $result instanceof Throwable ? throw $result : $result;
        }));
    }

    return $calls;
}

beforeEach(fn () => Storage::fake('local'));

it('stays in maintenance when code and schema may not match', function (string $command, int|Throwable $result): void {
    $calls = fakeDeploymentSteps([$command => $result]);

    $this->artisan('deployment:run')->expectsOutputToContain('was not brought back up')->assertFailed();

    expect($calls->getArrayCopy())->toContain($command)->not->toContain('up');
})->with([
    'backup' => ['deployment:backup', 1],
    'assets' => ['deployment:deploy-assets', 1],
    'migrations' => ['migrate', 1],
    'a PHP error in a migration' => ['migrate', new TypeError('Broken migration')],
    'permissions' => ['permissions:sync', 1],
]);

it('refuses an unknown step without forgetting where the last run failed', function (): void {
    fakeDeploymentSteps(['migrate' => 1]);
    $this->artisan('deployment:run')->assertFailed();

    $calls = fakeDeploymentSteps([]);
    $this->artisan('deployment:resume', ['--from' => 'migrte'])->assertFailed();
    expect($calls->getArrayCopy())->toBeEmpty();

    $this->artisan('deployment:resume')->assertSuccessful();
});

it('comes back online when a later step fails', function (): void {
    $calls = fakeDeploymentSteps(['optimize' => 1]);

    $this->artisan('deployment:run')->assertFailed();

    expect($calls->getArrayCopy())->toContain('up')->not->toContain('queue:restart');
});

it('brings the site up when the resumed migration succeeds', function (): void {
    fakeDeploymentSteps(['migrate' => 1]);
    $this->artisan('deployment:run')->assertFailed();

    $calls = fakeDeploymentSteps([]);
    $this->artisan('deployment:resume')->assertSuccessful();

    expect($calls->getArrayCopy())->toContain('migrate', 'up')->not->toContain('down', 'deployment:deploy-assets');
});
