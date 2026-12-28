import type { UserConfig } from 'vite-plus';

export const fmt: UserConfig['fmt'] = {
  singleQuote: true,
  printWidth: 100,
  sortPackageJson: false,
  sortImports: {},
  sortTailwindcss: {
    stylesheet: 'resources/css/app.css',
    attributes: [':class'],
    functions: ['cn', 'cva'],
  },
  ignorePatterns: [
    // PHP tools own these; the rest is vendored, built or generated.
    'package-lock.json',
    'composer.json',
    'database/data/**',
    'resources/views/**',
    'vendor/**',
    'public/**',
    'bootstrap/**',
    'storage/**',
    '.worktrees/**',
    'resources/js/ziggy.js',
    'resources/js/Types/{enums.ts,models.d.ts,components.d.ts}',
    'resources/js/Types/typecheck-baseline.json',
    // Laravel Boost rewrites these on every update.
    '.mcp.json',
    'boost.json',
    'AGENTS.md',
    'GEMINI.md',
    // Table padding counts against the agents' context budget (RuleGlobsTest).
    '.ai/**',
    '**/CLAUDE.md',
    '.{agents,claude}/skills/**',
  ],
};
