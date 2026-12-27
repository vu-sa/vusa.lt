import path from 'node:path';
import { fileURLToPath } from 'node:url';

import eslint from '@eslint/js';
import tseslint from 'typescript-eslint';
import pluginVue from 'eslint-plugin-vue';
import pluginVueA11y from 'eslint-plugin-vuejs-accessibility';
import importPlugin, { createNodeResolver } from 'eslint-plugin-import-x';
import storybook from 'eslint-plugin-storybook';
import stylistic from '@stylistic/eslint-plugin';
import globals from 'globals';

import { formButtonPlugin } from './scripts/eslint-form-button.mjs';
import { htmlSourcePlugin } from './scripts/eslint-html-source.mjs';
import { inertiaMockPlugin } from './scripts/eslint-inertia-mock.mjs';

const projectRoot = path.dirname(fileURLToPath(import.meta.url));
const sourceResolver = createNodeResolver({
  alias: { '@': [path.resolve(projectRoot, 'resources/js')] },
  extensions: ['.ts', '.tsx', '.vue', '.js', '.jsx', '.mjs', '.json'],
});

export const LEGACY_ADMIN_EXCEPTIONS = [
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

// Shared import restriction fragments — reused in per-surface blocks so the
// global lodash ban is not silently dropped when a later config overrides this rule.
const lodashImportPaths = [
  { name: 'lodash', message: 'Import from "lodash-es" for tree-shaking, or use "@vueuse/core" utilities like useDebounceFn.' },
];
const lodashImportPatterns = [
  { group: ['lodash/*'], message: 'Import from "lodash-es/*" for tree-shaking.' },
];
// Dates render through @/Utils/dateTime (Europe/Vilnius); date-fns stays for arithmetic.
const dateImportPaths = [
  {
    name: 'date-fns',
    importNames: ['format', 'formatDistance', 'formatDistanceToNow', 'formatDistanceStrict', 'formatRelative'],
    message: 'Display dates with @/Utils/dateTime or useDateFormatter (Europe/Vilnius). date-fns is for date arithmetic.',
  },
];
const dateImportPatterns = [
  { group: ['@/Utils/IntlTime'], message: 'IntlTime was removed. Use @/Utils/dateTime or useDateFormatter.' },
];
// Icon sets that have been fully removed from the codebase.
const removedIconPatterns = [
  { group: ['~icons/mdi/*'], message: 'MDI was removed. Use @lucide/vue for admin icons or ~icons/simple-icons/* for brand glyphs.' },
  { group: ['@/Types/Icons/*'], message: 'Legacy default-export barrel was deleted. Use direct imports from @lucide/vue or @/Components/icons.' },
];

const rawHuePattern = /^(?:bg|text|border|ring|fill|stroke|from|via|to|divide|outline|decoration|caret|accent)-(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|white|black)(?:-[\w.]+)?(?:\/[\d.]+)?$/; // eslint-disable-line max-len

// Scale radii resolve through --radius-* (square on public, small in admin); literals bypass it.
const radiusScalePattern = /^rounded(?:-(?:[trbl]|[se]|[tb][lr]|[se][se]))?-(?:none|xs|sm|md|lg|xl|2xl)$/;

function legacyUtility(value) {
  return value.split(/\s+/).map(token => token.replace(/^!/, '').split(':').at(-1)).find(token =>
    rawHuePattern.test(token)
    || (/^rounded(?:-|$)/.test(token) && !radiusScalePattern.test(token))
    || /^(?:shadow|drop-shadow)(?:-(?!none$)[\w-]+)?$/.test(token));
}

/** A see-through fill picked by hand. From 80% up it is a veil over a photo or a sticky bar. */
const oneOffFillPattern = /^bg-(?:card|background|secondary|muted)\/[1-7]\d$/;

function oneOffFill(value) {
  return value.split(/\s+/).find(token => oneOffFillPattern.test(token));
}

/** White and black stay allowed: over a photo they are the photo's contrast, not the theme's. */
function rawHue(value) {
  return value.split(/\s+/).map(token => token.replace(/^!/, '').split(':').at(-1))
    .find(token => rawHuePattern.test(token) && !/-(?:white|black)(?:\/|$)/.test(token));
}

function tinyText(value) {
  return value.split(/\s+/).find((token) => {
    const size = token.match(/(?:^|:)!?text-\[(?:length:)?(\d*\.?\d+)(px|rem)\](?:\/[^!]+)?!?$/);
    return size && Number(size[1]) * (size[2] === 'rem' ? 16 : 1) < 11;
  });
}

function classRule(message, find, { bindings = false } = {}) {
  return {
    meta: {
      type: 'problem',
      schema: [],
      messages: { found: message },
    },
    create(context) {
      function inspect(value, node) {
        const utility = find(value);
        if (utility) {
          context.report({ node, messageId: 'found', data: { utility } });
        }
      }

      const scriptVisitor = {
        Literal(node) {
          if (typeof node.value === 'string') {
            inspect(node.value, node);
          }
        },
        TemplateLiteral(node) {
          if (node.expressions.length === 0) {
            inspect(node.quasis[0]?.value.cooked ?? '', node);
          }
        },
      };

      const templateVisitor = {
        VAttribute(node) {
          if (node.key && (node.key.name === 'class' || node.key.rawName === 'class') && node.value) {
            inspect(node.value.value ?? '', node);
          }
        },
        ...(bindings && {
          'VAttribute[directive=true][key.argument.name="class"] Literal': scriptVisitor.Literal,
        }),
      };

      return context.sourceCode?.parserServices?.defineTemplateBodyVisitor
        ? context.sourceCode.parserServices.defineTemplateBodyVisitor(templateVisitor, scriptVisitor)
        : scriptVisitor;
    },
  };
}

const menuPart = /^(?:DropdownMenu|Select)(?:Item|CheckboxItem|RadioItem|SubTrigger|Label|Content|SubContent)$/;
const overlayPart = /^(?:Popover|HoverCard)Content$/;
const menuLook = /^(?:p|px|py|pr|pt|pb|min-h|font|rounded|shadow|text-(?:2xs|xs|sm|base|lg))(?:-|$)/;
const panelLook = /^(?:rounded|shadow)(?:-|$)/;

/** Rows and panels take their look from `ui/menu`; a caller sets width, height and indent (`pl-*`). */
const menuLookRule = {
  meta: {
    type: 'problem',
    schema: [],
    messages: { found: '"{{utility}}" restyles one menu. Rows and panels share their look in Components/ui/menu (see .ai/rules/css.md).' },
  },
  create(context) {
    function inspect(node, value) {
      let { parent } = node;
      while (parent && parent.type !== 'VElement') {
        parent = parent.parent;
      }
      const name = parent?.rawName ?? '';
      const look = menuPart.test(name) ? menuLook : overlayPart.test(name) ? panelLook : null;
      const utility = look && value.split(/\s+/).find(token => look.test(token.split(':').at(-1)));
      if (utility) {
        context.report({ node, messageId: 'found', data: { utility } });
      }
    }

    return context.sourceCode?.parserServices?.defineTemplateBodyVisitor?.({
      'VAttribute[directive=false][key.name="class"]': node => inspect(node, node.value?.value ?? ''),
      'VAttribute[directive=true][key.argument.name="class"] Literal': node => typeof node.value === 'string' && inspect(node, node.value),
    }) ?? {};
  },
};

export const adminRedesignPlugin = {
  rules: {
    'no-menu-restyle': menuLookRule,
    'no-legacy-utility': classRule('"{{utility}}" is legacy admin styling. Use semantic tokens, hairline surfaces and the radius scale instead.', legacyUtility),
    'no-raw-hue': classRule('"{{utility}}" is a raw palette colour. Use a semantic token: foreground, border, status-*, plot-* or cat-* (see .ai/rules/css.md).', rawHue, { bindings: true }),
    'no-one-off-fill': classRule('"{{utility}}" is a one-off fill. Use a named surface: bg-field, u-control, u-panel or u-inset (see .ai/rules/css.md).', oneOffFill, { bindings: true }),
    'no-tiny-text': classRule('"{{utility}}" is smaller than 11px. Use text-2xs or larger (see .ai/rules/css.md).', tinyText, { bindings: true }),
  },
};

// ESLint server doesn't support 'configs' yet...
export default tseslint.config(
  eslint.configs.recommended,
  tseslint.configs.recommended,
  pluginVue.configs['flat/recommended'],
  pluginVueA11y.configs['flat/recommended'],
  ...storybook.configs['flat/recommended'],
  // Tailwind ESLint plugin disabled - incompatible with Tailwind v4
  // See: https://github.com/francoismassart/eslint-plugin-tailwindcss/issues/325
  // ESLint Stylistic for formatting (semi: true, single quotes, 2 space indent)
  stylistic.configs.customize({
    indent: 2,
    quotes: 'single',
    semi: true,
    jsx: true,
  }),
  {
    ignores: [
      'resources/js/Types/enums.ts',
      'resources/js/Types/models.d.ts',
    ],
  },
  {
    languageOptions: {
      parserOptions: {
        // Project Service disabled - performance bottleneck confirmed
        // Even with all optimizations the Project Service causes 2+ minute timeouts
        ecmaVersion: 'latest',
        sourceType: 'module',
        extraFileExtensions: ['.vue', '.mjs'],
      },
    },
  },
  {
    plugins: {
      'import-x': importPlugin,
    },
    settings: {
      'import-x/resolver-next': [sourceResolver],
    },
  },
  {
    files: ['**/*.{ts,tsx,vue,js,jsx,mjs}'],
    ignores: [
      '**/node_modules/**',
      '**/vendor/**',
      '**/storage/**',
      '**/public/build/**',
      '**/*.min.js',
      '**/coverage/**',
    ],
    languageOptions: {
      globals: {
        ...globals.browser,
      },
      parserOptions: {
        ecmaFeatures: {
          jsx: true,
        },
        parser: tseslint.parser,
        sourceType: 'module',
      },
    },

    rules: {
      // Code quality and conciseness
      'max-len': ['warn', {
        code: 180,
        ignoreUrls: true,
        ignoreStrings: true,
        ignoreTemplateLiterals: true,
        ignoreComments: true,
      }],
      'object-shorthand': ['warn', 'always'],
      'prefer-arrow-callback': ['warn', { allowNamedFunctions: false }],
      'prefer-const': 'warn',
      'prefer-template': 'warn',
      'prefer-destructuring': ['warn', {
        array: false,
        object: true,
      }],
      'prefer-spread': 'warn',
      'prefer-rest-params': 'warn',
      'prefer-regex-literals': 'warn',
      'no-var': 'error',
      'no-lonely-if': 'warn',
      'no-unneeded-ternary': 'warn',
      'no-useless-concat': 'warn',
      'no-useless-return': 'warn',

      // Import organization
      'import-x/order': ['warn', {
        'groups': ['builtin', 'external', 'internal', 'parent', 'sibling', 'index'],
        'newlines-between': 'always',
      }],
      'import-x/newline-after-import': 'warn',
      'import-x/no-duplicates': 'warn',

      // Prevent full lodash imports (use lodash-es or @vueuse/core utilities)
      // Also ban icon sets that have been fully removed from the codebase.
      'no-restricted-imports': ['error', {
        paths: [...lodashImportPaths, ...dateImportPaths],
        patterns: [...lodashImportPatterns, ...removedIconPatterns, ...dateImportPatterns],
      }],

      // TypeScript modern patterns
      '@typescript-eslint/prefer-as-const': 'warn',
      '@typescript-eslint/prefer-function-type': 'warn',
      '@typescript-eslint/no-array-constructor': 'error',
      '@typescript-eslint/no-explicit-any': 'error',
      '@typescript-eslint/no-unused-vars': 'off', // Handled by TypeScript LSP
      '@typescript-eslint/consistent-type-definitions': ['warn', 'interface'],
      '@typescript-eslint/consistent-type-imports': ['warn', {
        prefer: 'type-imports',
        fixStyle: 'separate-type-imports',
      }],
      '@typescript-eslint/no-import-type-side-effects': 'warn',
      '@typescript-eslint/ban-ts-comment': ['warn', {
        'ts-expect-error': 'allow-with-description',
        'ts-ignore': true,
        'ts-nocheck': true,
        'ts-check': false,
      }],

      // Vue.js best practices
      'vue/max-attributes-per-line': 'off', // Handled by Stylistic
      'vue/component-name-in-template-casing': ['warn', 'PascalCase'],
      'vue/define-props-declaration': ['warn', 'type-based'],
      'vue/define-emits-declaration': ['warn', 'type-based'],
      'vue/v-bind-style': ['warn', 'shorthand', { sameNameShorthand: 'always' }],
      'vue/v-on-style': ['warn', 'shorthand'],
      'vue/prefer-separate-static-class': 'off', // To follow guidelines in CLAUDE.md
      'vue/prefer-true-attribute-shorthand': 'warn',
      'vue/no-useless-v-bind': 'warn',
      'vue/no-useless-mustaches': 'warn',
      'vue/no-useless-concat': 'warn',

      // Modern Vue 3 patterns
      'vue/no-deprecated-scope-attribute': 'error',
      'vue/no-deprecated-slot-attribute': 'error',
      'vue/no-deprecated-slot-scope-attribute': 'error',
      'vue/prefer-import-from-vue': 'warn',
      'vue/prefer-prop-type-boolean-first': 'warn',
      'vue/require-explicit-emits': 'warn',
      'vue/no-empty-component-block': 'warn',
      'vue/block-order': ['warn', {
        order: ['template', 'script', 'style'],
      }],
      'vue/component-api-style': ['warn', ['script-setup']],
      'vue/html-button-has-type': 'warn',
      'vue/no-boolean-default': 'warn',
      'vue/no-duplicate-attr-inheritance': 'warn',
      'vue/no-empty-pattern': 'warn',
      'vue/no-multiple-objects-in-class': 'warn',
      'vue/no-static-inline-styles': 'warn',
      'vue/no-template-target-blank': 'warn',
      'vue/no-this-in-before-route-enter': 'warn',
      'vue/no-undef-components': 'off', // Too aggressive with component auto-imports
      'vue/no-undef-properties': 'off', // Too aggressive with computed/props
      'vue/no-unused-properties': 'off', // Too aggressive with template usage
      'vue/padding-line-between-blocks': 'warn',

      // Vue template formatting
      // NOTE: vue/html-indent is needed because @stylistic/indent only handles <script>,
      // not <template> blocks. Without this, content broken to new lines lands at column 0.
      'vue/html-indent': ['warn', 2, {
        alignAttributesVertically: false,
      }],
      'vue/html-closing-bracket-newline': 'off',
      'vue/first-attribute-linebreak': 'off',

      // Project-specific overrides
      'no-undef': 'off', // Namespaces shown as undefined

      // Accessibility - disabled for ShadcnVue compatibility
      'vuejs-accessibility/label-has-for': 'off',
      'vuejs-accessibility/form-control-has-label': 'off',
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
    ignores: ['**/__tests__/**', '**/*.stories.*'],
    plugins: { 'html-source': htmlSourcePlugin, 'form-button': formButtonPlugin },
    rules: {
      'vue/no-v-html': 'off',
      'html-source/require-comment': 'error',
      'form-button/require-type': 'error',
      'vue/no-restricted-v-bind': ['error', {
        element: '/^checkbox$/i',
        argument: 'checked',
        message: 'Use v-model on Checkbox: reka-ui exposes only modelValue, so :checked does nothing.',
      }],
      // One look and a 24-hour clock everywhere (.ai/rules/pickers.md).
      'vue/no-restricted-static-attribute': ['error', ...['date', 'time', 'datetime-local'].map(value => ({
        key: 'type',
        value,
        message: 'Use DatePicker, DateTimePicker or TimePicker.',
      }))],
    },
  },
  {
    files: ['resources/js/**/*.{vue,ts,tsx,js,jsx}'],
    ignores: ['**/__tests__/**', '**/*.{test,spec,stories}.{ts,tsx,js,jsx}', 'resources/js/tests/**', 'resources/js/mocks/**'],
    rules: {
      'import-x/no-restricted-paths': ['error', {
        basePath: projectRoot,
        zones: [
          {
            target: ['Components', 'Composables', 'Constants', 'Utils', 'Types', 'Search', 'Features']
              .map(folder => `resources/js/${folder}`),
            from: 'resources/js/Pages',
            message: 'Shared source cannot depend on page modules. Move the shared contract or implementation below Pages.',
          },
          {
            target: 'resources/js/Search',
            from: 'resources/js/Components',
            message: 'Search/ is the non-UI search core. Move what it needs from components into Search/, Utils/ or Constants/.',
          },
          {
            target: ['resources/js/Composables', 'resources/js/Utils'],
            from: 'resources/js/Components',
            except: ['./icons'],
            message: 'Composables and utils hold logic only. A composable written for one component lives next to it.',
          },
          {
            target: ['resources/js/Components/Brand', 'resources/js/Components/Shared'],
            from: ['resources/js/Components/!(ui|Brand|Shared|icons)/**', 'resources/js/Components/*.{vue,ts}'],
            message: 'Brand/ and Shared/ build only on ui/ and each other; both surfaces import them.',
          },
          {
            target: 'resources/js/Components/Patterns',
            from: ['resources/js/Components/!(ui|Brand|Shared|Patterns|icons)/**', 'resources/js/Components/*.{vue,ts}'],
            message: 'Patterns are generic; they build only on ui/, Brand/ and Shared/. Pass domain pieces in through props or slots.',
          },
          {
            target: 'resources/js/Components/ui',
            from: 'resources/js/Components',
            except: ['ui'],
            message: 'UI primitives cannot depend on higher component tiers, features or pages.',
          },
          {
            target: ['Components', 'Composables', 'Constants', 'Utils', 'Types', 'Search'].map(folder => `resources/js/${folder}`),
            from: 'resources/js/Features',
            // Their indexes are seams into the shell (lazy exports only).
            except: ['./Admin/Seasons/index.ts', './Admin/Appearance/index.ts'],
            message: 'Features sit above components and below pages. Move what shared code needs from a feature into Components/ or lower.',
          },
          {
            // The winter season stays in its own folder: the rest of the app reaches it only through its index.
            target: [
              ...['Components', 'Composables', 'Constants', 'Utils', 'Types', 'Search'].map(folder => `resources/js/${folder}`),
              'resources/js/Features/!(Admin)/**',
              'resources/js/Features/Admin/!(Seasons)/**',
              'resources/js/Pages/!(Admin)/**',
              'resources/js/Pages/Admin/!(Season)/**',
              'resources/js/Pages/Admin/*.{vue,ts}',
              'resources/js/*.ts',
            ],
            from: 'resources/js/Features/Admin/Seasons',
            except: ['./index.ts'],
            message: 'Import the season only through @/Features/Admin/Seasons (its index.ts), so it stays out of shared code and bundles.',
          },
          {
            target: ['resources/js/Components/Public', 'resources/js/Pages/Public'],
            from: ['resources/js/Components/!(Public|ui|Brand|Shared|RichContent|icons)/**', 'resources/js/Components/*.{vue,ts}', 'resources/js/Features/Admin/**'],
            message: 'Public surfaces build on ui/, Brand/, Shared/ and Public/. Move what both surfaces need into Brand/ or Shared/.',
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
            message: 'Admin builds on ui/, Brand/ and Shared/, not on the public surface. Move what both need into Brand/ or Shared/.',
          },
        ],
      }],
    },
  },

  // Admin surfaces must use Lucide; Fluent is for Public only.
  {
    files: [
      'resources/js/Pages/Admin/**/*.{vue,ts}',
      'resources/js/Features/Admin/**/*.{vue,ts}',
      'resources/js/Components/AdminForms/**/*.{vue,ts}',
      'resources/js/Components/{Search,Pickers,ActivityLog,FileManager}/**/*.{vue,ts}',
    ],
    rules: {
      'no-restricted-imports': ['error', {
        paths: [...lodashImportPaths, ...dateImportPaths],
        patterns: [
          ...lodashImportPatterns,
          ...removedIconPatterns,
          ...dateImportPatterns,
          { group: ['~icons/fluent/*'], message: 'Admin uses Lucide (@lucide/vue). Fluent is reserved for Public surfaces.' },
        ],
      }],
    },
  },

  // Pages compose; they don't hand-roll card chrome. See resources/js/Components/CLAUDE.md.
  // Scoped to Pages only — Components/** and Features/** legitimately build on ui/card.
  {
    files: ['resources/js/Pages/Admin/**/*.{vue,ts}'],
    rules: {
      // NOTE: no-restricted-imports fully overrides rather than merges, so the
      // lodash and Fluent-icon entries from the block above must be repeated here.
      // An error since no admin page imports ui/card any more.
      'no-restricted-imports': ['error', {
        paths: [...lodashImportPaths, ...dateImportPaths],
        patterns: [
          ...lodashImportPatterns,
          ...removedIconPatterns,
          ...dateImportPatterns,
          { group: ['~icons/fluent/*'], message: 'Admin uses Lucide (@lucide/vue). Fluent is reserved for Public surfaces.' },
          {
            group: ['@/Components/ui/card', '@/Components/ui/card/*'],
            message: 'Use SectionCard from @/Components/Patterns for titled panels, or an entity component. Raw ui/card belongs in Components/**, not in a page.',
          },
        ],
      }],
    },
  },

  // Public surfaces must use Fluent; Lucide is for Admin only. Head metadata is server-owned:
  // a client <Head> overrides it after hydration, and that is what Google indexes.
  {
    files: [
      'resources/js/Pages/Public/**/*.{vue,ts}',
      'resources/js/Components/Public/**/*.{vue,ts}',
    ],
    rules: {
      'no-restricted-imports': ['error', {
        paths: [
          ...lodashImportPaths,
          ...dateImportPaths,
          { name: '@lucide/vue', message: 'Public uses Fluent (~icons/fluent/*) for a more stylized look. Lucide is reserved for Admin surfaces.' },
          { name: '@inertiajs/vue3', importNames: ['Head'], message: 'Public <head> comes from PublicController::applyPageHead() (.ai/rules/seo.md).' },
        ],
        patterns: [...lodashImportPatterns, ...removedIconPatterns, ...dateImportPatterns],
      }],
    },
  },

  {
    files: ['resources/js/**/*.{vue,ts,tsx,js,jsx}'],
    ignores: ['resources/js/Composables/useAtLeast.ts', 'resources/js/Composables/useIsMobile.ts'],
    plugins: {
      viewport: {
        rules: {
          'shared-width-query': {
            meta: { schema: [], messages: { shared: 'Use useAtLeast, useBelow, or useIsMobile for viewport width.' } },
            create(context) {
              return {
                'CallExpression[callee.name="useMediaQuery"], CallExpression[callee.property.name="useMediaQuery"]'(node) {
                  const query = node.arguments[0];
                  const hasWidth = query?.type === 'Literal' && typeof query.value === 'string' && query.value.includes('width');
                  const hasWidthInTemplate = query?.type === 'TemplateLiteral'
                    && query.quasis.some(part => part.value.cooked?.includes('width'));
                  if (hasWidth || hasWidthInTemplate) context.report({ node, messageId: 'shared' });
                },
              };
            },
          },
        },
      },
    },
    rules: { 'viewport/shared-width-query': 'error' },
  },

  // One HTTP convention (.ai/rules/frontend.md); blocking via eslint.boundaries.config.mjs.
  {
    files: ['resources/js/**/*.{vue,ts,tsx,js,jsx}'],
    ignores: [
      '**/__tests__/**',
      '**/*.{test,spec,stories}.{ts,tsx,js,jsx}',
      'resources/js/tests/**',
      'resources/js/mocks/**',
      'resources/js/Composables/apiRequest.ts',
      'resources/js/Composables/useApi.ts',
      // Typesense, external Iconify, a static docs file and XHR upload progress.
      'resources/js/Composables/useAdminSearch.ts',
      'resources/js/Composables/usePublicMultiSearch.ts',
      'resources/js/Search/core/services/SearchClientFactory.ts',
      'resources/js/Utils/fluentIconCatalogue.ts',
      'resources/js/Composables/useDocsUpdateIndicator.ts',
      'resources/js/Components/ui/upload/Upload.vue',
    ],
    rules: {
      'no-restricted-globals': ['error', { name: 'fetch', message: 'Use apiRequest / useApi from @/Composables/useApi (.ai/rules/frontend.md).' }, { name: 'XMLHttpRequest', message: 'Use apiRequest / useApi from @/Composables/useApi (.ai/rules/frontend.md).' }],
      'no-restricted-syntax': ['error', {
        selector: 'ImportDeclaration[source.value=\'@vueuse/core\'] > ImportSpecifier[imported.name=\'useFetch\']',
        message: 'Use useApi / apiRequest from @/Composables/useApi (.ai/rules/frontend.md).',
      }, {
        selector: 'MemberExpression[object.name=/^(window|globalThis|self)$/][property.name=/^(fetch|XMLHttpRequest)$/]',
        message: 'Use apiRequest / useApi from @/Composables/useApi (.ai/rules/frontend.md).',
      }, {
        selector: 'NewExpression[callee.name=\'Date\'][arguments.length=1] MemberExpression Identifier[name=/^(form|draft)$/]',
        message: 'new Date() reads a stored time in the browser\'s zone. Use parseDate, toPickerDate or fromNaiveDateTimeString from @/Utils/dateTime.',
      }],
    },
  },

  // Size signals, the frontend counterpart of phpmd: warnings to split on touch, never a block.
  {
    files: ['resources/js/**/*.{vue,ts}'],
    ignores: ['resources/js/Components/ui/**'],
    rules: {
      'complexity': ['warn', 15],
      'max-depth': ['warn', 4],
      'max-lines': ['warn', { max: 500, skipBlankLines: true, skipComments: true }],
    },
  },

  // Shadcn UI primitives and Inertia page routes use single-word filenames by design (Button, Index, etc.).
  {
    files: [
      'resources/js/Components/ui/**/*.{vue,ts}',
      'resources/js/Pages/**/*.{vue,ts}',
    ],
    rules: {
      'vue/multi-word-component-names': 'off',
    },
  },
);
