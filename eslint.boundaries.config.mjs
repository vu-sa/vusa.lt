// The full config with every rule but the blocking ones switched off, so CI can block on them
// while the rest of `npm run lint` still carries legacy findings.
import config from './eslint.config.mjs';

const BLOCKING_RULES = new Set([
  'import-x/no-restricted-paths',
  'html-source/require-comment',
  // Without it, eslint-disable comments inside templates are ignored.
  'vue/comment-directive',
  'vue/no-restricted-static-attribute',
  'vue/no-restricted-v-bind',
  'no-restricted-globals',
  'no-restricted-imports',
  'no-restricted-syntax',
  'viewport/shared-width-query',
  'admin-redesign/no-menu-restyle',
  'admin-redesign/no-legacy-utility',
  'admin-redesign/no-raw-hue',
  'admin-redesign/no-one-off-fill',
  'admin-redesign/no-tiny-text',
  'form-button/require-type',
  'inertia-mock/require-shared-factory',
]);

export default config.map(block => (block.rules
  ? { ...block, rules: Object.fromEntries(Object.entries(block.rules).filter(([name]) => BLOCKING_RULES.has(name))) }
  : block));
