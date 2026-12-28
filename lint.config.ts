import type { UserConfig } from 'vite-plus';

const dateFormatting = {
  name: 'date-fns',
  importNames: [
    'format',
    'formatDistance',
    'formatDistanceToNow',
    'formatDistanceStrict',
    'formatRelative',
  ],
  message:
    'Display dates with @/Utils/dateTime or useDateFormatter (Europe/Vilnius). date-fns is for date arithmetic.',
};

const http = 'Use apiRequest / useApi from @/Composables/useApi (.ai/rules/frontend.md).';
const vueUseFetch = { name: '@vueuse/core', importNames: ['useFetch'], message: http };

/** Overrides replace a rule instead of merging it, so every surface repeats the shared ban through here. */
const restrictedImports = ({
  paths = [],
  patterns = [],
}: { paths?: object[]; patterns?: object[] } = {}): ['error', object] => [
  'error',
  { paths: [dateFormatting, vueUseFetch, ...paths], patterns },
];

const noFluent = {
  group: ['~icons/fluent/*'],
  message: 'Admin uses Lucide (@lucide/vue). Fluent is reserved for Public surfaces.',
};

/** Scripts, including `<script>` in Vue files. Templates, Tailwind and import tiers are in eslint.config.mjs. */
export const lint = {
  plugins: ['eslint', 'typescript', 'unicorn', 'oxc', 'import', 'vitest'],
  categories: { correctness: 'error' },
  options: { typeAware: true, reportUnusedDisableDirectives: 'off' },
  ignorePatterns: [
    'vendor/**',
    'public/**',
    'storage/**',
    'storybook-static/**',
    'bootstrap/**',
    'docs/.vitepress/{cache,dist}/**',
    '.worktrees/**',
    '.claude/**',
    '.agents/**',
    'resources/js/ziggy.js',
    'resources/js/Types/{enums.ts,models.d.ts,components.d.ts}',
  ],
  rules: {
    'typescript/no-explicit-any': 'error',
    'typescript/no-floating-promises': 'error',
    'typescript/no-misused-promises': ['error', { checksVoidReturn: false }],
    'typescript/await-thenable': 'error',
    'vitest/expect-expect': ['error', { assertFunctionNames: ['expect', 'expectText'] }],
    // Correct code in this project, or duplicates of the type check.
    'vitest/no-conditional-expect': 'off',
    'vitest/no-conditional-tests': 'off',
    'vitest/require-mock-type-parameters': 'off',
    'vitest/require-to-throw-message': 'off',
    'vitest/valid-expect': 'off',
    'eslint/no-control-regex': 'off',
    'import/namespace': 'off',
    'typescript/no-base-to-string': 'off',
    'typescript/no-meaningless-void-operator': 'off',
    'typescript/no-misused-spread': 'off',
    'typescript/no-redundant-type-constituents': 'off',
    'typescript/no-useless-default-assignment': 'off',
    'typescript/restrict-template-expressions': 'off',
    'typescript/unbound-method': 'off',
    'unicorn/no-useless-fallback-in-spread': 'off',
    'unicorn/no-useless-spread': 'off',
    'eslint/no-unused-vars': [
      'error',
      { args: 'none', varsIgnorePattern: '^_', caughtErrors: 'none', ignoreRestSiblings: true },
    ],
    'eslint/no-restricted-imports': restrictedImports(),
  },
  overrides: [
    {
      files: [
        'resources/js/Pages/Admin/**',
        'resources/js/Features/Admin/**',
        'resources/js/Components/{AdminForms,Search,Pickers,ActivityLog,FileManager}/**',
      ],
      rules: { 'eslint/no-restricted-imports': restrictedImports({ patterns: [noFluent] }) },
    },
    {
      files: ['resources/js/Pages/Admin/**'],
      rules: {
        'eslint/no-restricted-imports': restrictedImports({
          patterns: [
            noFluent,
            {
              group: ['@/Components/ui/card', '@/Components/ui/card/*'],
              message:
                'Use SectionCard from @/Components/Patterns for titled panels, or an entity component. Raw ui/card belongs in Components/**, not in a page.',
            },
          ],
        }),
      },
    },
    {
      files: ['resources/js/{Pages,Components}/Public/**'],
      rules: {
        'eslint/no-restricted-imports': restrictedImports({
          paths: [
            {
              name: '@lucide/vue',
              message:
                'Public uses Fluent (~icons/fluent/*). Lucide is reserved for Admin surfaces.',
            },
            {
              name: '@inertiajs/vue3',
              importNames: ['Head'],
              message:
                'Public <head> comes from PublicController::applyPageHead() (.ai/rules/seo.md).',
            },
          ],
        }),
      },
    },
    {
      files: ['resources/js/**'],
      rules: {
        'eslint/no-restricted-globals': [
          'error',
          { name: 'fetch', message: http },
          { name: 'XMLHttpRequest', message: http },
        ],
        'eslint/no-restricted-properties': [
          'error',
          ...['window', 'globalThis', 'self'].flatMap((object) =>
            ['fetch', 'XMLHttpRequest'].map((property) => ({ object, property, message: http })),
          ),
        ],
      },
    },
    {
      // Typesense, external Iconify, a static docs file and XHR upload progress.
      files: [
        'resources/js/Composables/{apiRequest,useApi,useAdminSearch,usePublicMultiSearch,useDocsUpdateIndicator}.ts',
        'resources/js/Search/core/services/SearchClientFactory.ts',
        'resources/js/Utils/fluentIconCatalogue.ts',
        'resources/js/Components/ui/upload/Upload.vue',
      ],
      rules: { 'eslint/no-restricted-globals': 'off', 'eslint/no-restricted-properties': 'off' },
    },
    {
      files: ['resources/js/Composables/useApi.ts'],
      rules: { 'eslint/no-restricted-imports': 'off' },
    },
    {
      files: [
        '**/__tests__/**',
        '**/*.{test,spec,stories}.*',
        'tests/**',
        'resources/js/{tests,mocks}/**',
      ],
      rules: {
        'eslint/no-restricted-globals': 'off',
        'eslint/no-restricted-properties': 'off',
        'typescript/no-floating-promises': 'off',
        'typescript/no-misused-promises': 'off',
        'typescript/await-thenable': 'off',
        'typescript/no-explicit-any': 'off',
        'eslint/no-restricted-imports': 'off',
        'eslint/no-unsafe-optional-chaining': 'off',
        'typescript/require-array-sort-compare': 'off',
      },
    },
  ],
} satisfies UserConfig['lint'];
