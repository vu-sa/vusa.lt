import type { UserConfig } from 'vite-plus';

const routes = 'php artisan ziggy:generate resources/js/ziggy.js';

/** Run with `vp run <task>`; extra arguments go to the last command. `dev` and `build` live in package.json for Laravel tooling. */
export const run: UserConfig['run'] = {
  // Routes, translations and types come from PHP, which the cache cannot see.
  cache: false,
  tasks: {
    'build:ssr': [routes, 'vp build --ssr'],
    test: 'vp test run --project unit --project component',
    // Runs nothing until a test is picked; Storybook has its own test panel.
    'test:ui':
      'vp test --ui --standalone --watch --no-open --project unit --project component --api.host 0.0.0.0 --api.port 51204 --api.strictPort --api.allowExec',
    'test:storybook': 'vp test run --project storybook',
    coverage:
      'vp test run --coverage --project unit --project component --reporter=default --reporter=junit --outputFile=test-results.junit.xml --coverage.reporter=text-summary --coverage.reporter=lcov --coverage.reporter=clover',
    typecheck: 'node scripts/typecheck-ratchet.mjs',
    'typecheck:all': 'tsc -p tsconfig.vue.json --runExternalCode --noEmit',
    'typecheck:baseline': 'node scripts/typecheck-ratchet.mjs --update',
    // One command, so paths and `--fix` reach both linters.
    lint: `sh -c 'vp lint --no-error-on-unmatched-pattern "$@" && eslint --no-warn-ignored --no-error-on-unmatched-pattern "$@"' lint`,
    storybook: 'STORYBOOK=true storybook dev -p 6006 --host 0.0.0.0',
    'storybook:build': 'STORYBOOK=true storybook build',
    // Builds, then serves the dashboard until stopped. A recording is ~450 MB, so only the last one stays.
    devtools: [routes, 'rm -rf node_modules/.rolldown', 'VITE_DEVTOOLS=1 vp build'],
    'docs:dev': 'vitepress dev docs --port 8081',
    'docs:build': 'vitepress build docs',
    'docs:pdf': ['node docs/pdf/build.ts', 'node docs/pdf/build-release.ts'],
    'docs:screenshots':
      'DOCS_SCREENSHOTS=1 vendor/bin/pest tests/Browser --parallel --compact; mkdir -p docs/public/screenshots && cp -r tests/Browser/Screenshots/docs/. docs/public/screenshots/',
  },
};
