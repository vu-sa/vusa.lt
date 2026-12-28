/**
 * Custom Vite plugin for split i18n translation compilation
 *
 * Compiles PHP translation files from separate directories (admin, public, shared)
 * into separate JSON files that can be loaded independently by each entry point.
 *
 * This allows the public bundle to only include shared+public translations,
 * while the admin bundle gets shared+admin translations.
 *
 * Uses php-parser for robust PHP parsing (same as laravel-vue-i18n).
 */

import { existsSync, readdirSync, readFileSync, writeFileSync } from 'fs';
import { basename, extname, join, resolve } from 'path';

import { Engine, type Node } from 'php-parser';
import type { Plugin } from 'vite-plus';

export interface I18nSplitOptions {
  /** Base language directory path */
  langPath?: string;
  /** Languages to compile */
  languages?: string[];
  /** Throw on an unreadable or unparsable file instead of warning; a build must not ship without its keys. */
  strict?: boolean;
}

interface ParsedTranslations {
  [key: string]: string;
}

type ParsedValue = string | null | ParsedValue[] | { [key: string]: ParsedValue };

interface PhpNode extends Node {
  kind: string;
  children?: unknown[];
  expr?: unknown;
  items?: unknown[];
  key?: unknown;
  left?: unknown;
  name?: unknown;
  right?: unknown;
  value?: unknown;
}

// PHP parser engine
const phpParser = new Engine({});

function isPhpNode(value: unknown): value is PhpNode {
  return typeof value === 'object' && value !== null && 'kind' in value;
}

/**
 * Parse a PHP array item recursively
 */
function parsePhpItem(expr: unknown): ParsedValue {
  if (!isPhpNode(expr)) return null;

  if (expr.kind === 'string' && typeof expr.value === 'string') {
    return expr.value;
  }

  if (expr.kind === 'nullkeyword') {
    return null;
  }

  if (expr.kind === 'array') {
    const items = expr.items ?? [];
    const values = items.map((item) => parsePhpItem(item));

    if (items.every((item) => isPhpNode(item) && item.key !== null)) {
      return values.reduce<Record<string, ParsedValue>>((result, value) => {
        if (typeof value === 'object' && value !== null && !Array.isArray(value)) {
          Object.assign(result, value);
        }

        return result;
      }, {});
    }

    return values;
  }

  if (expr.kind === 'bin') {
    const left = parsePhpItem(expr.left);
    const right = parsePhpItem(expr.right);

    return `${typeof left === 'string' ? left : ''}${typeof right === 'string' ? right : ''}`;
  }

  if (isPhpNode(expr.key)) {
    const key =
      typeof expr.key.value === 'string'
        ? expr.key.value
        : typeof expr.key.name === 'string'
          ? expr.key.name
          : null;

    if (key === null) {
      return null;
    }

    return { [key]: parsePhpItem(expr.value) };
  }

  if (expr.value) {
    return parsePhpItem(expr.value);
  }

  return null;
}

/**
 * Convert nested object to dot notation
 */
function convertToDotNotation(obj: unknown, prefix = ''): ParsedTranslations {
  const result: ParsedTranslations = {};

  if (obj === null || obj === undefined) {
    return result;
  }

  for (const [key, value] of Object.entries(obj)) {
    const fullKey = prefix ? `${prefix}.${key}` : key;

    if (typeof value === 'string') {
      result[fullKey] = value;
    } else if (typeof value === 'object' && value !== null) {
      Object.assign(result, convertToDotNotation(value, fullKey));
    }
  }

  return result;
}

/**
 * Parse PHP translation file content
 */
function parsePhpContent(content: string, strict: boolean): ParsedTranslations {
  try {
    const ast = phpParser.parseCode(content, 'translation.php');
    const returnStatement = ast.children.find(
      (child): child is PhpNode => isPhpNode(child) && child.kind === 'return',
    );

    if (
      !returnStatement ||
      !isPhpNode(returnStatement.expr) ||
      returnStatement.expr.kind !== 'array'
    ) {
      return {};
    }

    const parsed = parsePhpItem(returnStatement.expr);
    return convertToDotNotation(parsed);
  } catch (error) {
    if (strict) throw error;
    console.warn('[i18n-split] Failed to parse PHP:', error);
    return {};
  }
}

/**
 * Read and parse all PHP translation files from a directory
 * Returns translations in dot notation format
 */
function parseTranslationsFromDir(
  dirPath: string,
  locale: string,
  strict: boolean,
): ParsedTranslations {
  const result: ParsedTranslations = {};
  const localePath = join(dirPath, locale);

  if (!existsSync(localePath)) {
    return result;
  }

  try {
    const files = readdirSync(localePath).filter((file) => extname(file) === '.php');

    for (const file of files) {
      const filePath = join(localePath, file);
      const namespace = basename(file, '.php');

      try {
        const content = readFileSync(filePath, 'utf-8');
        const parsed = parsePhpContent(content, strict);

        // Add namespace prefix to all keys
        for (const [key, value] of Object.entries(parsed)) {
          result[`${namespace}.${key}`] = value;
        }
      } catch (parseError) {
        if (strict)
          throw new Error(`[i18n-split] Failed to parse ${filePath}`, { cause: parseError });
        console.warn(`[i18n-split] Warning: Failed to parse ${filePath}:`, parseError);
      }
    }
  } catch (readError) {
    if (strict) throw readError;
    console.warn(`[i18n-split] Warning: Failed to read directory ${localePath}:`, readError);
  }

  return result;
}

/** Sentence keys of one scope, kept flat in `lang/<scope>/<locale>.json`. */
function parseJsonTranslations(
  dirPath: string,
  locale: string,
  strict: boolean,
): ParsedTranslations {
  const filePath = join(dirPath, `${locale}.json`);

  if (!existsSync(filePath)) {
    return {};
  }

  try {
    return JSON.parse(readFileSync(filePath, 'utf-8')) as ParsedTranslations;
  } catch (parseError) {
    if (strict) throw new Error(`[i18n-split] Failed to parse ${filePath}`, { cause: parseError });
    console.warn(`[i18n-split] Warning: Failed to parse ${filePath}:`, parseError);
    return {};
  }
}

/**
 * Merge multiple translation objects
 */
function mergeTranslations(...sources: ParsedTranslations[]): ParsedTranslations {
  const result: ParsedTranslations = {};

  for (const source of sources) {
    Object.assign(result, source);
  }

  return result;
}

export function generateI18nTranslationFiles(
  rootDir: string,
  options: I18nSplitOptions = {},
): void {
  const langPath = options.langPath || 'lang';
  const languages = options.languages || ['lt', 'en'];
  const langDir = resolve(rootDir, langPath);
  const strict = options.strict ?? false;

  for (const lang of languages) {
    const [sharedTranslations, adminTranslations, publicTranslations] = [
      'shared',
      'admin',
      'public',
    ].map((scope) => {
      const dir = join(langDir, scope);

      return mergeTranslations(
        parseJsonTranslations(dir, lang, strict),
        parseTranslationsFromDir(dir, lang, strict),
      );
    }) as [ParsedTranslations, ParsedTranslations, ParsedTranslations];

    const adminCombined = mergeTranslations(sharedTranslations, adminTranslations);
    writeFileSync(
      join(langDir, `php_admin_${lang}.json`),
      JSON.stringify(adminCombined, null, 2),
      'utf-8',
    );

    const publicCombined = mergeTranslations(sharedTranslations, publicTranslations);
    writeFileSync(
      join(langDir, `php_public_${lang}.json`),
      JSON.stringify(publicCombined, null, 2),
      'utf-8',
    );

    console.log(`[i18n-split] Generated translations for ${lang}:`);
    console.log(`  - php_admin_${lang}.json (${Object.keys(adminCombined).length} keys)`);
    console.log(`  - php_public_${lang}.json (${Object.keys(publicCombined).length} keys)`);
  }
}

export default function i18nSplit(options: I18nSplitOptions = {}): Plugin {
  const langPath = options.langPath || 'lang';

  let rootDir: string;
  let isBuild = false;

  const generateTranslationFiles = () =>
    generateI18nTranslationFiles(rootDir, { strict: isBuild, ...options });

  return {
    name: 'vite-plugin-i18n-split',

    configResolved(config) {
      rootDir = config.root;
      isBuild = config.command === 'build';
    },

    buildStart() {
      generateTranslationFiles();
    },

    configureServer(server) {
      const langDir = resolve(rootDir, langPath);

      // Watch for changes in translation files
      const watchDirs = [join(langDir, 'admin'), join(langDir, 'public'), join(langDir, 'shared')];

      for (const dir of watchDirs) {
        if (existsSync(dir)) {
          server.watcher.add(dir);
        }
      }

      server.watcher.on('change', (file) => {
        if (
          ['.php', '.json'].includes(extname(file)) &&
          watchDirs.some((dir) => file.startsWith(dir))
        ) {
          console.log(`[i18n-split] Translation file changed: ${file}`);
          generateTranslationFiles();
        }
      });

      // Generate on server start
      generateTranslationFiles();
    },
  };
}
