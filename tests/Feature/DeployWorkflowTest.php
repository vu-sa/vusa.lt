<?php

use App\Console\Commands\DeploymentRun;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

/**
 * The deploy pipeline's ordering *is* its correctness, and almost none of it is exercised by running
 * the app — a mistake here only shows up as a production outage. These assertions pin the orderings
 * that were each established by a real incident.
 */
$shared = '.github/workflows/deploy-common.yml';

$source = fn (string $workflow): string => file_get_contents(base_path($workflow));

$stepsMatching = function (string $workflow, string $needle) use ($source): array {
    // array_slice drops everything before the first `- name:` — the workflow header and its
    // `workflow_call` inputs. Their prose mentions the same commands the steps run, so without this
    // a documentation comment satisfies an assertion about what the deploy actually does.
    $steps = array_slice(preg_split('/^\s*- name:/m', $source($workflow)), 1);

    return array_values(array_filter(
        $steps,
        fn (string $step): bool => str_contains($step, $needle)
    ));
};

/** Position of a step's `- name:` heading within the workflow file. */
$stepPosition = function (string $workflow, string $stepName) use ($source): int {
    $position = strpos($source($workflow), "- name: {$stepName}");

    expect($position)->not->toBeFalse("workflow has no step named '{$stepName}'");

    return $position;
};

describe('the maintenance window', function () use ($shared, $stepsMatching, $stepPosition): void {
    // The whole point of the pre-flight phase. Extracting vendor and dumping the database were
    // measured at 10-90s and 8-48s of a 1m33s-4m18s production outage, and neither needs the site
    // down: vendor.new is a scratch dir the running app never reads, and deployment:backup dumps
    // with --single-transaction. Moving either back inside the window silently restores the outage.
    it('finishes the slow, side-effect-free work before taking the site down', function () use ($shared, $stepPosition): void {
        expect($stepPosition($shared, 'Pre-flight (site still online)'))
            ->toBeLessThan($stepPosition($shared, 'Enter maintenance mode'));
    });

    it('does the database backup and the vendor extract in that pre-flight step', function () use ($shared, $stepsMatching): void {
        $preflight = $stepsMatching($shared, 'Pre-flight (site still online)');

        expect($preflight)->toHaveCount(1)
            ->and($preflight[0])->toContain('artisan deployment:backup')
            ->and($preflight[0])->toContain('tar -xzf vendor.tar.gz');
    });

    // public/index.php requires this file before vendor/autoload.php, so it takes the site down with
    // no PHP boot — covering the window where the checkout and vendor/ deliberately disagree.
    it('puts the static maintenance page up before the vendor swap', function () use ($shared, $stepsMatching, $stepPosition): void {
        $upload = $stepsMatching($shared, 'scp deployment/maintenance.php');

        expect($upload)->toHaveCount(1)
            ->and($upload[0])->toContain('storage/framework/maintenance.php')
            ->and($stepPosition($shared, 'Enter maintenance mode'))
            ->toBeLessThan($stepPosition($shared, 'Deploy'));
    });
});

describe('the state the server is in before artisan boots', function () use ($shared, $source, $stepsMatching, $stepPosition): void {
    it('uploads recovery before using it and recovers before replacing the prepared vendor', function () use ($shared, $source, $stepPosition): void {
        $steps = collect(Yaml::parse($source($shared))['jobs']['deploy']['steps'])->keyBy('name');
        $preflight = $steps['Pre-flight (site still online)']['run'];
        $deploy = $steps['Deploy']['run'];
        $resume = $steps['Resume deployment']['run'];
        $recover = 'sh storage/framework/recover-vendor.sh';

        expect($steps['Upload build artifacts']['run'])->toContain('scp deployment/recover-vendor.sh')
            ->and($stepPosition($shared, 'Upload build artifacts'))->toBeLessThan($stepPosition($shared, 'Pre-flight (site still online)'))
            ->and($preflight)->toContain($recover, 'rm -rf vendor.new', '> vendor.new/commit')
            ->and($deploy)->toContain('git rev-parse HEAD > storage/framework/vendor-old-commit', 'mv vendor vendor.old')
            ->and($resume)->toContain($recover)
            ->and(strpos($preflight, $recover))->toBeLessThan(strpos($preflight, 'rm -rf vendor.new'))
            ->and(strpos($preflight, $recover))->toBeLessThan(strpos($preflight, 'php artisan'))
            ->and(strpos($preflight, 'tar -xzf vendor.tar.gz'))->toBeLessThan(strpos($preflight, '> vendor.new/commit'))
            ->and(strpos($deploy, 'git rev-parse HEAD > storage/framework/vendor-old-commit'))->toBeLessThan(strpos($deploy, 'mv vendor vendor.old'))
            ->and(strpos($deploy, 'mv vendor vendor.old'))->toBeLessThan(strpos($deploy, 'git checkout --detach'))
            ->and(strpos($resume, $recover))->toBeLessThan(strpos($resume, 'php artisan'));
    });

    // PackageManifest only rebuilds bootstrap/cache/packages.php when the file is missing, so a
    // dropped Composer package stays listed there until something deletes it — and the first artisan
    // boot dies on the missing provider before optimize:clear can run.
    it('clears the cached bootstrap files before artisan boots', function () use ($shared, $source): void {
        $steps = collect(Yaml::parse($source($shared))['jobs']['deploy']['steps'])->keyBy('name');

        foreach (['Deploy', 'Resume deployment'] as $name) {
            $run = $steps[$name]['run'];
            expect($run)->toContain('rm -f bootstrap/cache/*.php')
                ->and(strpos($run, 'rm -f bootstrap/cache/*.php'))->toBeLessThan(strpos($run, 'php artisan'));
        }
    });

    // Every artisan invocation boots the whole framework first, so new app code paired with the old
    // vendor/ fatals during boot, where no deployment step can recover it.
    it('swaps vendor into place before artisan boots', function () use ($shared, $source): void {
        $run = collect(Yaml::parse($source($shared))['jobs']['deploy']['steps'])->firstWhere('id', 'deploy')['run'];

        expect($run)->toContain('mv vendor.new/vendor vendor')
            ->and(strpos($run, 'mv vendor.new/vendor vendor'))
            ->toBeLessThan(strpos($run, 'artisan deployment:run'));
    });

    it('keeps git clean from deleting the archives it just uploaded', function () use ($shared, $stepsMatching): void {
        // The archives sit at the repo root and are not tracked, so a bare `git clean -fd` wipes
        // them — leaving vendor/ unswapped and deployment:deploy-assets with nothing to unpack.
        $steps = $stepsMatching($shared, 'git clean');

        expect($steps)->not->toBeEmpty();

        foreach ($steps as $step) {
            expect($step)->toContain('-e build.tar.gz')
                ->and($step)->toContain('-e docs.tar.gz')
                ->and($step)->toContain('-e vendor.tar.gz')
                ->and($step)->toContain('-e vendor.new');
        }
    });
});

it('recovers a matching vendor and checkout without cleaning untracked files', function (string $head, array $vendors, ?string $expected, bool $interruptedCheckout = false): void {
    $site = sys_get_temp_dir().'/deploy-recovery-'.Str::uuid();
    File::ensureDirectoryExists($site);
    $git = fn (array $arguments): string => trim(Process::path($site)->run(['git', ...$arguments])->throw()->output());

    try {
        $git(['init', '--quiet', '--template=']);
        $commits = [];

        foreach (['old', 'new'] as $release) {
            File::put($site.'/revision', $release);
            $git(['add', 'revision']);
            $git(['-c', 'user.name=Deploy Test', '-c', 'user.email=deploy@example.test', '-c', 'commit.gpgsign=false', 'commit', '-qm', $release]);
            $commits[$release] = $git(['rev-parse', 'HEAD']);
        }

        $git(['checkout', '--detach', '--force', $commits[$head]]);
        if ($interruptedCheckout) {
            File::put($site.'/revision', 'partially written');
        }

        foreach ($vendors as $directory => $release) {
            File::ensureDirectoryExists($site.'/'.$directory);
            File::put($site.'/'.$directory.'/'.($release === 'partial' ? 'partial.php' : 'autoload.php'), $release);
        }

        File::ensureDirectoryExists($site.'/vendor.new');
        File::put($site.'/vendor.new/commit', $commits['new']);
        File::ensureDirectoryExists($site.'/storage/framework');
        File::put($site.'/storage/framework/vendor-old-commit', $commits['old']);
        File::ensureDirectoryExists($site.'/bootstrap/cache');
        File::put($site.'/bootstrap/cache/packages.php', 'stale');
        File::ensureDirectoryExists($site.'/untracked');
        File::put($site.'/untracked/keep', 'keep');

        $result = Process::run(['sh', base_path('deployment/recover-vendor.sh'), $site]);

        expect(File::get($site.'/untracked/keep'))->toBe('keep');

        if ($expected === null) {
            expect($result->failed())->toBeTrue()
                ->and($result->errorOutput())->toContain('Cannot recover vendor')
                ->and(File::exists($site.'/vendor/partial.php'))->toBeTrue();

            return;
        }

        expect($result->successful())->toBeTrue($result->errorOutput())
            ->and(File::get($site.'/revision'))->toBe($expected)
            ->and($git(['rev-parse', 'HEAD']))->toBe($commits[$expected])
            ->and(File::get($site.'/vendor/autoload.php'))->toBe($expected)
            ->and(File::exists($site.'/bootstrap/cache/packages.php'))->toBe(isset($vendors['vendor']) && $vendors['vendor'] !== 'partial');
    } finally {
        File::deleteDirectory($site);
    }
})->with([
    'working vendor' => ['old', ['vendor' => 'old', 'vendor.new/vendor' => 'new'], 'old'],
    'before checkout finishes' => ['old', ['vendor.old' => 'old', 'vendor.new/vendor' => 'new'], 'new', true],
    'after checkout finishes' => ['new', ['vendor.old' => 'old', 'vendor.new/vendor' => 'new'], 'new'],
    'restore old vendor after checkout' => ['new', ['vendor' => 'partial', 'vendor.old' => 'old'], 'old'],
    'nothing usable' => ['new', ['vendor' => 'partial'], null],
]);

describe('the deploy workflows', function () use ($shared, $source): void {
    it('builds client and SSR assets without backend Reverb credentials', function () use ($shared, $source): void {
        $workflow = Yaml::parse($source($shared));
        $build = collect($workflow['jobs']['deploy']['steps'])->firstWhere('name', 'Build frontend assets');

        expect($build['env']['BROADCAST_CONNECTION'])->toBe('log')
            ->and($build['run'])->toContain('npx vp run build')
            ->toContain('npx vp run build:ssr');

        foreach ([
            'VITE_SHAREPOINT_CLIENT_ID' => '${{ secrets.SHAREPOINT_CLIENT_ID }}',
            'VITE_SHAREPOINT_TENANT_ID' => '${{ secrets.SHAREPOINT_TENANT_ID }}',
            'VITE_REVERB_APP_KEY' => '${{ secrets.REVERB_APP_KEY }}',
            'VITE_REVERB_HOST' => '${{ vars.REVERB_HOST }}',
            'VITE_REVERB_PORT' => '${{ vars.REVERB_PORT }}',
            'VITE_REVERB_SCHEME' => '${{ vars.REVERB_SCHEME }}',
        ] as $key => $value) {
            expect($build['env'][$key])->toBe($value);
        }
    });

    // PublicAssetService reads the icon catalogue from bootstrap/icons; left out of the archive, the
    // public menu silently falls back to fetching every icon from a third-party API.
    it('ships the server-side build directories with the client assets', function () use ($shared, $source): void {
        expect($source($shared))->toContain('tar -czf build.tar.gz public/build bootstrap/ssr bootstrap/icons');
    });

    it('share one implementation so they cannot drift', function () use ($shared, $source): void {
        // These two files were ~90 duplicated lines that had already diverged: staging swallowed
        // deploy failures with `|| true`, production never ran git clean, one cleaned up its SSH keys
        // and the other did not.
        foreach (['.github/workflows/deploy.yml', '.github/workflows/deploy-staging.yml'] as $caller) {
            expect($source($caller))->toContain('uses: ./.github/workflows/deploy-common.yml');
        }

        expect($source($shared))->toContain('workflow_call');
    });

    // Production's repo root holds ~1 GB of untracked directories (two copies of the old LimeSurvey
    // install). `git clean -fd` would delete them silently and irreversibly.
    it('never cleans untracked files on production', function () use ($source): void {
        expect($source('.github/workflows/deploy.yml'))->toContain('clean-untracked: false');
    });

    it('deploys staging automatically from dev', function () use ($source): void {
        $staging = $source('.github/workflows/deploy-staging.yml');

        expect($staging)->toContain('workflow_run')
            ->and($staging)->toContain('- dev');
    });

    it('pins manual staging deployments to a green CI commit containing dev', function () use ($source): void {
        $staging = $source('.github/workflows/deploy-staging.yml');

        expect($staging)->toContain('--commit "$sha"')
            // Not `--event push`: CI only pushes on main and dev, so a feature branch's green run is
            // a pull_request one, reported against this same head SHA.
            ->and($staging)->not->toContain('--event push')
            ->and($staging)->toContain('--status success')
            ->and($staging)->toContain('git merge-base --is-ancestor origin/dev "$sha"')
            ->and($staging)->toContain('remote-sha: ${{ needs.resolve.outputs.sha }}')
            ->and($staging)->not->toContain('remote-branch:');
    });

    it('checks out the immutable SHA on the server', function () use ($source): void {
        expect($source('.github/workflows/deploy-common.yml'))
            ->toContain('git checkout --detach --force "${{ inputs.remote-sha }}"')
            ->not->toContain('inputs.remote-branch');
    });

    it('runs full CI once for same-repository dev pull requests and still checks other pull requests', function () use ($source): void {
        $ci = Yaml::parse($source('.github/workflows/ci.yml'));
        $devPr = "github.event_name == 'pull_request' && github.head_ref == 'dev' && github.event.pull_request.head.repo.full_name == github.repository";
        $status = $ci['jobs']['status-check'];
        $mirror = $status['steps'][0];

        foreach ($ci['jobs'] as $name => $job) {
            if (in_array($name, ['changes', 'status-check'], strict: true)) {
                continue;
            }

            expect((array) $job['needs'])->toContain('changes');
        }

        expect($ci['on']['push']['branches'])->toBe(['main', 'dev'])
            ->and(array_key_exists('pull_request', $ci['on']))->toBeTrue()
            ->and($ci['jobs']['changes']['if'])->toBe('${{ github.event_name != \'pull_request\' || github.head_ref != \'dev\' || github.event.pull_request.head.repo.full_name != github.repository }}')
            ->and($status['name'])->toBe('CI Status')
            ->and($status['if'])->toBe('always()')
            ->and($status['permissions']['actions'])->toBe('read')
            ->and($mirror['if'])->toBe('${{ '.$devPr.' }}')
            ->and($mirror['env']['DEV_SHA'])->toBe('${{ github.event.pull_request.head.sha }}')
            ->and($mirror['run'])->toContain('head_sha="$DEV_SHA"')
            ->and($mirror['run'])->toContain('-f event=push')
            ->and($mirror['run'])->toContain('success) exit 0')
            ->and($mirror['run'])->toContain('*) echo "::error::Dev push CI')
            ->and($mirror['run'])->toContain('No completed dev push CI found')
            ->and($status['steps'][1]['if'])->toBe($ci['jobs']['changes']['if']);
    });

    it('runs the full PHP suite in four shards on pull requests and pushes alike', function () use ($source): void {
        $job = Yaml::parse($source('.github/workflows/ci.yml'))['jobs']['php-tests'];
        $run = collect($job['steps'])->firstWhere('name', 'Execute tests with coverage')['run'];

        expect($job['strategy']['matrix']['shard'])->toBe([1, 2, 3, 4])
            ->and($run)->toContain('--ci --shard=${{ matrix.shard }}/4')
            ->not->toContain('--tia');
    });

    it('builds and requires browser tests for CSS-only changes', function () use ($source): void {
        $jobs = Yaml::parse($source('.github/workflows/ci.yml'))['jobs'];
        $filters = Yaml::parse(collect($jobs['changes']['steps'])->firstWhere('id', 'filter')['with']['filters']);
        $browser = $jobs['browser-tests'];
        $status = collect($jobs['status-check']['steps'])->firstWhere('name', 'Set status')['run'];

        expect($filters['css'])->toContain('resources/css/**')
            ->and($jobs['setup']['if'])->toContain("needs.changes.outputs.css == 'true'")
            ->and($browser['if'])->toContain("needs.changes.outputs.css == 'true'")
            ->and($browser['needs'])->toContain('setup')
            ->and($jobs['status-check']['needs'])->toContain('browser-tests')
            ->and($status)->toContain('BROWSER_TESTS_REQUIRED="'.$browser['if'].'"');
    });

    it('only starts automatic deployments after push CI succeeds', function () use ($source): void {
        $staging = Yaml::parse($source('.github/workflows/deploy-staging.yml'));
        $production = Yaml::parse($source('.github/workflows/deploy.yml'));

        foreach ([$staging['jobs']['resolve'], $production['jobs']['deploy']] as $job) {
            expect($job['if'])->toContain("github.event_name == 'workflow_dispatch'")
                ->toContain("github.event.workflow_run.event == 'push'")
                ->toContain("github.event.workflow_run.conclusion == 'success'");
        }
    });

    // GitHub keeps one waiting run per group. At workflow level, a run whose jobs are all skipped
    // still takes that place and cancels the deploy that was waiting in it.
    it('queues only runs that really deploy', function (string $workflow, string $group) use ($source): void {
        $deploy = Yaml::parse($source($workflow));

        expect($deploy)->not->toHaveKey('concurrency')
            ->and($deploy['jobs']['deploy']['concurrency'])->toBe($group);
    })->with([
        'staging' => ['.github/workflows/deploy-staging.yml', 'staging'],
        'production' => ['.github/workflows/deploy.yml', 'production'],
    ]);

    it('reports the CI status from the results of the other jobs', function (array $results, bool $passes, bool $browserRequired = false) use ($source): void {
        $status = Yaml::parse($source('.github/workflows/ci.yml'))['jobs']['status-check'];
        $script = collect($status['steps'])->firstWhere('name', 'Set status')['run'];
        $script = preg_replace('/^BROWSER_TESTS_REQUIRED=.*$/m', 'BROWSER_TESTS_REQUIRED='.($browserRequired ? 'true' : 'false'), $script);

        // Stands in for GitHub's expression rendering, with unnamed jobs skipped.
        $script = (string) preg_replace_callback(
            '/\$\{\{ (?:needs\.([\w-]+)\.result|.*?) \}\}/',
            fn (array $match): string => isset($match[1]) ? ($results[$match[1]] ?? 'skipped') : 'false',
            $script,
        );

        expect(Process::run(['bash', '-c', $script])->successful())->toBe($passes);
    })->with([
        'only skipped jobs' => [['changes' => 'success'], true],
        'a failed advisory job' => [['changes' => 'success', 'js-knip' => 'failure'], true],
        'unformatted files' => [['changes' => 'success', 'format' => 'failure'], false],
        'failed change detection' => [['changes' => 'failure'], false],
        'a failed setup' => [['changes' => 'success', 'setup' => 'failure'], false],
        'CSS-only checks pass' => [['changes' => 'success', 'setup' => 'success', 'browser-tests' => 'success'], true, true],
        'required browser tests skipped' => [['changes' => 'success', 'setup' => 'success'], false, true],
        'a timed-out test job' => [['changes' => 'success', 'php-tests' => 'cancelled'], false],
        'a broken docs build' => [['changes' => 'success', 'docs-build' => 'failure'], false],
    ]);
});

describe('the deployment pipeline order', function (): void {
    $keys = array_keys(DeploymentRun::STEPS);
    $indexOf = fn (string $step): int|false => array_search($step, $keys, strict: true);

    // Search maintenance can take time even when existing collections stay online.
    it('reindexes search only after the site is back online', function () use ($indexOf): void {
        expect($indexOf('search'))->toBeGreaterThan($indexOf('online'));
    });

    it('rewrites staging navigation URLs after the site is back online', function () use ($indexOf): void {
        expect(DeploymentRun::STEPS['rewrite-urls']['command'])->toBe('urls:rewrite-vusa')
            ->and(DeploymentRun::STEPS['rewrite-urls']['stagingOnly'])->toBeTrue()
            ->and($indexOf('rewrite-urls'))->toBeGreaterThan($indexOf('online'));
    });

    it('skips the URL rewrite in a production deployment', function (): void {
        $environment = config('app.env');
        config(['app.env' => 'production']);

        try {
            $this->artisan('deployment:run', ['--dry-run' => true])
                ->expectsOutputToContain('Rewrite navigation URLs for this environment (staging only)')
                ->assertSuccessful();
        } finally {
            config(['app.env' => $environment]);
        }
    });

    // optimize:clear runs cache:clear, and both restart signals are cache keys — restarting before
    // it would wipe the signal and leave workers running the pre-deploy code.
    it('restarts workers after the caches are rebuilt', function () use ($indexOf): void {
        expect($indexOf('workers'))->toBeGreaterThan($indexOf('optimize'))
            ->and($indexOf('reverb'))->toBeGreaterThan($indexOf('optimize'));
    });

    // Nothing else in the pipeline tells queue:work or reverb:start to pick up new code, and the
    // deploy has already moved vendor/ out from under them. Reverb had 53 days of uptime across
    // dozens of deploys before this step existed.
    it('restarts the queue workers and Reverb at all', function (): void {
        expect(DeploymentRun::STEPS['workers']['command'])->toBe('queue:restart')
            ->and(DeploymentRun::STEPS['reverb']['command'])->toBe('reverb:restart');
    });

    // The backup runs in the workflow's pre-flight phase; this step is the safety net for a hand-run
    // `deployment:run`, and --skip-if-recent is what stops it dumping the database a second time.
    it('does not pay for the backup twice', function (): void {
        expect(DeploymentRun::STEPS['backup']['args'])->toHaveKey('--skip-if-recent');
    });

    // A failing health check used to put the site back into maintenance mode while the step was
    // non-critical — so deployment:run returned 0 and the workflow went green with the site down.
    it('fails the deploy when the health check fails', function (): void {
        expect(DeploymentRun::STEPS['health']['critical'])->toBeTrue()
            ->and(file_get_contents(app_path('Console/Commands/DeploymentHealthCheck.php')))
            ->not->toContain("call('down'");
    });

    // A non-critical step inside the outage is a contradiction: its failure is something we shrug
    // at, yet we are holding the site down for it. Optional work belongs after `online`.
    it('keeps optional work out of the maintenance window', function () use ($keys, $indexOf): void {
        foreach (array_slice($keys, 0, $indexOf('online')) as $step) {
            expect(DeploymentRun::STEPS[$step]['critical'])
                ->toBeTrue("step '{$step}' runs during the outage, so it must be critical — or move it after 'online'");
        }
    });
});

/**
 * Every .ts/.vue/.js under resources/js, concatenated. PHP's glob() has no recursive wildcard —
 * `**` matches a single level — so this walks the tree instead.
 */
function frontendSource(): string
{
    static $cache = null;

    return $cache ??= implode("\n", array_map(
        fn (SplFileInfo $file): string => (string) file_get_contents($file->getPathname()),
        array_filter(
            iterator_to_array(new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(resource_path('js'), FilesystemIterator::SKIP_DOTS)
            ), false),
            fn (SplFileInfo $file): bool => in_array($file->getExtension(), ['ts', 'vue', 'js'], true)
        )
    ));
}

describe('environment template hygiene', function (): void {
    // Two VITE_ keys (ARCHYVAS/ATSTOVAI passwords) outlived their last consumer and stayed in both
    // .env.example and the deploy workflow, where they were injected into every build as empty
    // strings. Nothing catches that kind of rot by itself, so this does.
    it('declares no VITE_ variable the frontend does not read', function (): void {
        preg_match_all('/^(VITE_[A-Z0-9_]+)=/m', file_get_contents(base_path('.env.example')), $matches);

        $declared = $matches[1];
        expect($declared)->not->toBeEmpty();

        $frontend = frontendSource();
        $unread = array_values(array_filter(
            $declared,
            fn (string $key): bool => ! str_contains($frontend, "import.meta.env.{$key}")
        ));

        // Asserted as a list so a failure names the dead keys instead of just saying "not found".
        expect($unread)->toBeEmpty();
    });

    it('injects only VITE_ variables the frontend reads', function (): void {
        $workflow = Yaml::parseFile(base_path('.github/workflows/deploy-common.yml'));
        $build = collect($workflow['jobs']['deploy']['steps'])->firstWhere('name', 'Build frontend assets');

        $injected = array_values(array_filter(array_keys($build['env']), fn (string $key): bool => str_starts_with($key, 'VITE_')));
        expect($injected)->not->toBeEmpty();

        $frontend = frontendSource();
        $unread = array_values(array_filter(
            $injected,
            fn (string $key): bool => ! str_contains($frontend, "import.meta.env.{$key}")
        ));

        expect($unread)->toBeEmpty();
    });
});

it('keeps the optional Inertia renderer outside maintenance and skips disabled environments', function (): void {
    $keys = array_keys(DeploymentRun::STEPS);
    expect(array_search('ssr', $keys))->toBeGreaterThan(array_search('online', $keys))
        ->and(DeploymentRun::STEPS['ssr'])->toMatchArray(['command' => 'inertia:stop-ssr', 'critical' => false, 'ssrOnly' => true]);
    config(['inertia.ssr.enabled' => false]);
    $this->artisan('deployment:run', ['--dry-run' => true])
        ->expectsOutputToContain('Restart optional Inertia SSR renderer (SSR disabled)')
        ->assertSuccessful();
});
