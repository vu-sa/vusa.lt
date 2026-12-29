import path from 'node:path';
import { fileURLToPath } from 'node:url';

import tsParser from '@typescript-eslint/parser';
import tailwind from 'eslint-plugin-better-tailwindcss';
import importPlugin, { createNodeResolver } from 'eslint-plugin-import-x';
import storybook from 'eslint-plugin-storybook';
import pluginVue from 'eslint-plugin-vue';
import pluginVueA11y from 'eslint-plugin-vuejs-accessibility';
import { defineConfig, globalIgnores } from 'eslint/config';
import vueParser from 'vue-eslint-parser';

import { adminRedesignPlugin } from './scripts/eslint-admin-styling.mjs';
import { formButtonPlugin } from './scripts/eslint-form-button.mjs';
import { htmlSourcePlugin } from './scripts/eslint-html-source.mjs';
import { inertiaMockPlugin } from './scripts/eslint-inertia-mock.mjs';

const projectRoot = path.dirname(fileURLToPath(import.meta.url));
const tests = ['**/__tests__/**', '**/*.{test,spec,stories}.*', 'resources/js/{tests,mocks}/**'];

/** Names, file types, keys and units that read the same in both languages. */
const UNTRANSLATED_WORDS = [
  ...['Facebook', 'Instagram', 'Spotify', 'Mixcloud', 'Microsoft', 'GitHub', 'Google Calendar'],
  ...['Outlook', 'Start FM', 'START FM', 'VU SA', 'vusa\\.lt', 'vardas@vu\\.lt'],
  ...['PDF', 'DOCX', 'PPTX', 'XLSX', 'JPG', 'PNG', 'WebP', 'URL', 'MB', 'px', 'LT', 'EN'],
  ...['esc', 'Shift', 'Home', 'PgUp', 'PgDn'],
];

const LEGACY_ADMIN_EXCEPTIONS = [
  'resources/js/Pages/Admin/Dashboard/Components/CoordinatorSkeleton.vue',
];

const LEGACY_ADMIN_COMPONENT_EXCEPTIONS = [
  'resources/js/Components/FileUpload/FileUploadArea.vue', // Circular upload spinner.
  'resources/js/Components/FileUpload/ImageUpload.vue', // Shadows separate controls from the image.
  'resources/js/Components/Graphs/GanttLegendModal.vue', // Round legend markers.
  'resources/js/Components/Graphs/InstitutionGraph.vue', // Round markers and graph shadows.
  'resources/js/Components/Patterns/TurtleMascot.vue', // Part of the mascot artwork.
  'resources/js/Components/Statistics/charts/RateProfile.vue', // Round chart markers.
  'resources/js/Components/Statistics/charts/SeatArc.vue', // Round seat markers.
  'resources/js/Components/StructureGraph/NodeDetails.vue', // Shadow separates graph details from the canvas.
  'resources/js/Components/StructureGraph/StructureGraphWrapper.vue', // Fixed dark modal scrim.
  'resources/js/Features/Admin/Appearance/BackgroundPicker.vue', // Pill shapes in the background preview.
  'resources/js/Features/Admin/Appearance/PictureChoice.vue', // Round picture selection badge.
  'resources/js/Features/Admin/Knowledge/WikiGraph.vue', // Round graph markers.
  'resources/js/Features/Admin/Knowledge/WikiLinkList.vue', // Shadow on link results.
  'resources/js/Features/Admin/VisakStatistics/MeetingRhythmPanel.vue', // Round chart markers.
  'resources/js/Features/Admin/VisakStatistics/SeatsPanel.vue', // Round seat indicators.
];

/** What Oxlint cannot do: Vue templates, Tailwind classes, import tiers and project rules. Scripts are in lint.config.ts. */
export default defineConfig(
  globalIgnores([
    '*',
    '!resources',
    'resources/js/ziggy.js',
    'resources/js/Types/{enums.ts,models.d.ts,components.d.ts}',
  ]),
  { linterOptions: { reportUnusedDisableDirectives: 'error' } },
  pluginVue.configs['flat/essential'],
  pluginVueA11y.configs['flat/recommended'],
  storybook.configs['flat/recommended'],
  { files: ['**/*.ts'], languageOptions: { parser: tsParser } },
  {
    files: ['**/*.vue'],
    languageOptions: {
      parser: vueParser,
      parserOptions: { parser: tsParser, ecmaFeatures: { jsx: true } },
    },
  },
  {
    // Single-word names are the convention for ui/ primitives and pages.
    rules: {
      'vue/multi-word-component-names': 'off',
      // Reads `value as string | undefined` as a Vue 2 filter.
      'vue/no-deprecated-filter': 'off',
    },
  },
  {
    // A focusable region with arrow keys, and a wrapper delegating to its links. A comment above the root would add a second root.
    files: [
      'resources/js/Components/ui/carousel/Carousel.vue',
      'resources/js/Features/Admin/Knowledge/WikiLinkPreview.vue',
    ],
    rules: {
      'vuejs-accessibility/no-static-element-interactions': 'off',
      'vuejs-accessibility/click-events-have-key-events': 'off',
    },
  },
  {
    files: ['resources/js/**/*.vue'],
    plugins: { 'better-tailwindcss': tailwind },
    settings: { 'better-tailwindcss': { entryPoint: 'resources/css/app.css' } },
    rules: {
      'better-tailwindcss/no-conflicting-classes': 'error',
      'better-tailwindcss/no-duplicate-classes': 'error',
      'vue/block-order': ['error', { order: ['template', 'script', 'style'] }],
      'vue/component-api-style': ['error', ['script-setup']],
      'vue/no-template-target-blank': ['error', { allowReferrer: true }],
      // Reads Inertia's <Link> as the HTML <link> element.
      'vuejs-accessibility/aria-unsupported-elements': 'off',
      // Labels come from the shadcn-vue field components, which these cannot see through.
      'vuejs-accessibility/form-control-has-label': 'off',
      'vuejs-accessibility/label-has-for': 'off',
    },
  },

  {
    files: ['resources/js/Pages/Admin/**/*.{vue,ts}'],
    ignores: LEGACY_ADMIN_EXCEPTIONS,
    plugins: { 'admin-redesign': adminRedesignPlugin },
    rules: { 'admin-redesign/no-legacy-utility': 'error' },
  },
  {
    files: ['resources/js/{Components,Features/Admin,Pages/Admin}/**/*.vue'],
    ignores: [
      'resources/js/Components/{ui,Public,RichContent,Brand,TipTap,CommandPalette,Shared}/**',
      'resources/js/Components/Patterns/Skeletons/**',
      'resources/js/Components/AdminForms/SEOPreview.vue',
      'resources/js/Features/Admin/Seasons/**',
      'resources/js/**/*Skeleton.vue',
    ],
    plugins: { 'admin-redesign': adminRedesignPlugin },
    rules: { 'admin-redesign/no-one-off-fill': 'error' },
  },
  {
    files: ['resources/js/{Components,Features/Admin,Pages/Admin}/**/*.vue'],
    ignores: ['resources/js/Components/{ui,Public}/**'],
    plugins: { 'admin-redesign': adminRedesignPlugin },
    rules: { 'admin-redesign/no-menu-restyle': 'error' },
  },
  {
    files: ['resources/js/{Components,Features,Pages}/**/*.{vue,ts}'],
    ignores: ['**/__tests__/**', '**/*.stories.*'],
    plugins: { 'admin-redesign': adminRedesignPlugin },
    rules: { 'admin-redesign/no-raw-hue': 'error' },
  },
  {
    files: ['resources/js/{Components,Features/Admin}/**/*.{vue,ts}'],
    ignores: [
      'resources/js/Components/{Public,RichContent,TipTap}/**',
      'resources/js/Components/ui/**',
      '!resources/js/Components/ui/control/**',
      'resources/js/Features/Admin/Seasons/**',
      '**/__tests__/**',
      '**/*.stories.*',
      ...LEGACY_ADMIN_COMPONENT_EXCEPTIONS,
    ],
    plugins: { 'admin-redesign': adminRedesignPlugin },
    rules: { 'admin-redesign/no-legacy-utility': 'error' },
  },
  {
    files: ['resources/js/{Components,Features,Pages}/**/*.vue'],
    plugins: { 'admin-redesign': adminRedesignPlugin },
    rules: { 'admin-redesign/no-tiny-text': 'error' },
  },
  {
    files: ['resources/js/**/*.{test,spec}.ts'],
    plugins: { 'inertia-mock': inertiaMockPlugin },
    rules: { 'inertia-mock/require-shared-factory': 'error' },
  },
  {
    files: ['resources/js/**/*.vue'],
    ignores: tests,
    plugins: { 'html-source': htmlSourcePlugin, 'form-button': formButtonPlugin },
    rules: {
      'html-source/require-comment': 'error',
      'form-button/require-type': 'error',
      'vue/no-restricted-v-bind': [
        'error',
        {
          element: '/^checkbox$/i',
          argument: 'checked',
          message:
            'Use v-model on Checkbox: reka-ui exposes only modelValue, so :checked does nothing.',
        },
      ],
      // One look and a 24-hour clock everywhere (.ai/rules/pickers.md).
      'vue/no-restricted-static-attribute': [
        'error',
        ...['date', 'time', 'datetime-local'].map((value) => ({
          key: 'type',
          value,
          message: 'Use DatePicker, DateTimePicker or TimePicker.',
        })),
      ],
    },
  },
  {
    files: ['resources/js/**/*.vue'],
    // The two parts are shown in Storybook only.
    ignores: [...tests, 'resources/js/Components/Shared/{DesignTokens,BeatMonitor}.vue'],
    rules: {
      'vue/no-unused-emit-declarations': 'error',
      'vue/no-unused-properties': 'error',
      'vue/no-bare-strings-in-template': [
        'error',
        // The last pattern lets through anything without letters: numbers, arrows, punctuation.
        { allowlist: [`/\\b(?:${UNTRANSLATED_WORDS.join('|')})\\b/`, '/[^\\p{L}]+/u'] },
      ],
    },
  },
  {
    // Every block display and editor takes the same props; an undeclared one would land in the HTML.
    files: [
      'resources/js/Components/RichContent/**/*.vue',
      'resources/js/Components/Public/{NewsElement,FullWidth/EventCalendarElement}.vue',
    ],
    rules: { 'vue/no-unused-properties': 'off' },
  },
  {
    files: ['resources/js/**/*.{vue,ts}'],
    ignores: tests,
    plugins: { 'import-x': importPlugin },
    settings: {
      'import-x/resolver-next': [
        createNodeResolver({
          alias: { '@': [path.resolve(projectRoot, 'resources/js')] },
          extensions: ['.ts', '.vue', '.js', '.mjs', '.json'],
        }),
      ],
    },
    rules: {
      'import-x/no-restricted-paths': [
        'error',
        {
          basePath: projectRoot,
          zones: [
            {
              target: [
                'Components',
                'Composables',
                'Constants',
                'Utils',
                'Types',
                'Search',
                'Features',
              ].map((folder) => `resources/js/${folder}`),
              from: 'resources/js/Pages',
              message:
                'Shared source cannot depend on page modules. Move the shared contract or implementation below Pages.',
            },
            {
              target: 'resources/js/Search',
              from: 'resources/js/Components',
              message:
                'Search/ is the non-UI search core. Move what it needs from components into Search/, Utils/ or Constants/.',
            },
            {
              target: ['resources/js/Composables', 'resources/js/Utils'],
              from: 'resources/js/Components',
              except: ['./icons'],
              message:
                'Composables and utils hold logic only. A composable written for one component lives next to it.',
            },
            {
              target: ['resources/js/Components/Brand', 'resources/js/Components/Shared'],
              from: [
                'resources/js/Components/!(ui|Brand|Shared|icons)/**',
                'resources/js/Components/*.{vue,ts}',
              ],
              message:
                'Brand/ and Shared/ build only on ui/ and each other; both surfaces import them.',
            },
            {
              target: 'resources/js/Components/Patterns',
              from: [
                'resources/js/Components/!(ui|Brand|Shared|Patterns|icons)/**',
                'resources/js/Components/*.{vue,ts}',
              ],
              message:
                'Patterns are generic; they build only on ui/, Brand/ and Shared/. Pass domain pieces in through props or slots.',
            },
            {
              target: 'resources/js/Components/ui',
              from: 'resources/js/Components',
              except: ['ui'],
              message: 'UI primitives cannot depend on higher component tiers, features or pages.',
            },
            {
              target: ['Components', 'Composables', 'Constants', 'Utils', 'Types', 'Search'].map(
                (folder) => `resources/js/${folder}`,
              ),
              from: 'resources/js/Features',
              // Their indexes are seams into the shell (lazy exports only).
              except: ['./Admin/Seasons/index.ts', './Admin/Appearance/index.ts'],
              message:
                'Features sit above components and below pages. Move what shared code needs from a feature into Components/ or lower.',
            },
            {
              // The winter season stays in its own folder: the rest of the app reaches it only through its index.
              target: [
                ...['Components', 'Composables', 'Constants', 'Utils', 'Types', 'Search'].map(
                  (folder) => `resources/js/${folder}`,
                ),
                'resources/js/Features/!(Admin)/**',
                'resources/js/Features/Admin/!(Seasons)/**',
                'resources/js/Pages/!(Admin)/**',
                'resources/js/Pages/Admin/!(Season)/**',
                'resources/js/Pages/Admin/*.{vue,ts}',
                'resources/js/*.ts',
              ],
              from: 'resources/js/Features/Admin/Seasons',
              except: ['./index.ts'],
              message:
                'Import the season only through @/Features/Admin/Seasons (its index.ts), so it stays out of shared code and bundles.',
            },
            {
              target: ['resources/js/Components/Public', 'resources/js/Pages/Public'],
              from: [
                'resources/js/Components/!(Public|ui|Brand|Shared|RichContent|icons)/**',
                'resources/js/Components/*.{vue,ts}',
                'resources/js/Features/Admin/**',
              ],
              message:
                'Public surfaces build on ui/, Brand/, Shared/ and Public/. Move what both surfaces need into Brand/ or Shared/.',
            },
            {
              // RichContent renders public blocks inside the editor; NavigationBuilder, QuickLinks and
              // Occupancy preview the public site on purpose.
              target: [
                'resources/js/Pages/Admin',
                'resources/js/Features/Admin/!(NavigationBuilder|QuickLinks|Occupancy)/**',
                'resources/js/Components/!(Public|ui|Brand|Shared|RichContent|Home)/**',
                'resources/js/Components/Home/!(SiteContentLists).vue',
                'resources/js/Components/*.{vue,ts}',
              ],
              from: 'resources/js/Components/Public',
              message:
                'Admin builds on ui/, Brand/ and Shared/, not on the public surface. Move what both need into Brand/ or Shared/.',
            },
          ],
        },
      ],
    },
  },
  {
    files: ['resources/js/**/*.{vue,ts}'],
    ignores: [...tests, 'resources/js/Composables/{useAtLeast,useIsMobile}.ts'],
    rules: {
      'no-restricted-syntax': [
        'error',
        {
          selector:
            'CallExpression[callee.name="useMediaQuery"] > .arguments:first-child:matches(Literal[value=/width/], TemplateLiteral:has(TemplateElement[value.cooked=/width/]))',
          message: 'Use useAtLeast, useBelow, or useIsMobile for viewport width.',
        },
        {
          selector:
            'NewExpression[callee.name="Date"][arguments.length=1] MemberExpression Identifier[name=/^(form|draft)$/]',
          message:
            "new Date() reads a stored time in the browser's zone. Use parseDate, toPickerDate or fromNaiveDateTimeString from @/Utils/dateTime.",
        },
      ],
    },
  },
);
