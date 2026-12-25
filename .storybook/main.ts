import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { defineMain } from '@storybook/vue3-vite/node';

/**
 * Absolute path to the project root. Aliases must be real filesystem paths:
 * Vite's dependency optimizer reads aliased bare-import targets (e.g. the
 * `@inertiajs/vue3` mock) off disk, so a root-relative "/resources/js/..."
 * value is resolved against the filesystem root and fails with ENOENT.
 */
const projectRoot = fileURLToPath(new URL('..', import.meta.url));

export default defineMain({
  stories: [
    '../resources/js/**/*.stories.@(js|jsx|mjs|ts|tsx)',
  ],
  addons: [
    '@storybook/addon-a11y',
    '@storybook/addon-docs',
    '@storybook/addon-vitest',
  ],
  // Only what stories use: all of public/ would copy the linked uploads (12 GB locally) into every build.
  staticDirs: [
    { from: '../public/images', to: '/images' },
    { from: '../public/logos', to: '/logos' },
    { from: '../node_modules/@fontsource-variable/atkinson-hyperlegible-next/files', to: '/atkinson' },
  ],
  framework: {
    name: '@storybook/vue3-vite',
    options: {},
  },
  // Every story paints its own ground, so Storybook's background button would do nothing.
  features: { backgrounds: false },
  core: {
    disableTelemetry: true,
  },
  tags: {
    // Advent seasonal stories stay tested and one click away in the sidebar filter menu.
    'seasonal': {
      defaultFilterSelection: 'exclude',
    },
    // Dark-mode axe/contrast checks run in `npm run test:storybook`; humans use the Theme toolbar.
    'dark-check': {
      hideFromSidebar: true,
      hideFromAutodocs: true,
      hideFromFilterPanel: true,
    },
  },
  // Storybook 11 reads the sidebar order here; `options.storySort` in preview.ts is ignored.
  storySorts: [{
    order: [
      'Shared',
      ['Brand', '*'],
      'Public',
      ['Design tokens', 'Base', 'Chrome', 'Pages', 'News', 'Calendar', 'Contacts', 'Meetings', 'Goals', 'Registrations', 'Search', 'Blocks', '*'],
      'Admin',
      ['Design tokens', 'Surface', 'Shell', 'Appearance', 'Pages', 'Collections', 'Action window', 'Patterns', 'Forms', ['Building blocks', 'Types and categories', 'Content', 'People', 'Representation', 'Reservations', 'Learning', 'Other', 'Settings'], 'Text editors', 'Statistics', ['Pages', 'Embedded', 'Representation metrics', 'Charts', 'Building blocks', 'Style options'], 'Features', 'Record pages', 'Processes', 'Seasons', '*'],
    ],
  }],
  typescript: {
    check: false,
  },

  async viteFinal(config) {
    const { mergeConfig } = await import('vite');

    // Aliased mocks must stay source modules: the app's vite.config pre-bundles these packages, and
    // pre-bundled, the mocks froze the translations (new keys showed raw) and became a second
    // usePage that stories' mockImplementation never reached.
    const mocked = ['laravel-vue-i18n', '@inertiajs/vue3'];
    const merged = mergeConfig(config, {
      resolve: {
        alias: {
          // Before `@`, which would match it first: a story must not open the real websocket.
          '@/echo': path.resolve(projectRoot, 'resources/js/mocks/echo.ts'),
          '@': path.resolve(projectRoot, 'resources/js'),
          '#storybook/preview': path.resolve(projectRoot, '.storybook/preview.ts'),
          'ziggy-js': path.resolve(projectRoot, 'vendor/tightenco/ziggy/dist'),
          '@inertiajs/vue3': path.resolve(projectRoot, 'resources/js/mocks/inertia.storybook.ts'),
          // `import { trans as $t }` shadows preview.ts's global `$t`; unaliased, stories render raw keys.
          'laravel-vue-i18n': path.resolve(projectRoot, 'resources/js/mocks/i18n.ts'),
        },
      },
      optimizeDeps: { exclude: mocked },
      // builder-vite sets its own server options, so the app config's watch list never reaches
      // it; without this it watches every worktree's vendor/ and runs out of inotify watches.
      server: {
        watch: {
          ignored: ['**/.worktrees/**', '**/vendor/**', '**/storage/**', '**/public/**', '**/docs/**', '**/bootstrap/cache/**'],
        },
      },
    });
    merged.optimizeDeps = {
      ...merged.optimizeDeps,
      include: (merged.optimizeDeps?.include ?? []).filter((name: string) => !mocked.includes(name)),
    };

    return merged;
  },
});
