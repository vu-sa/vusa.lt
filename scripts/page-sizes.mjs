import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';

const CLIENT = 'public/build';
const SSR = 'bootstrap/ssr';
const APP = ['resources/js/app.ts', 'resources/css/app.css'];

// What each page needs before it can show, listed because the entries import these parts dynamically.
const PAGES = {
  'Public home': {
    entries: [...APP, 'resources/js/public.ts', 'resources/js/Pages/Public/HomePage.vue'],
    texts: ['lang/php_public_lt.json', 'lang/php_public_en.json'],
    ssr: ['resources/js/ssr.ts', 'resources/js/Pages/Public/HomePage.vue'],
  },
  'Admin home': {
    entries: [
      ...APP,
      'resources/js/admin.ts',
      'resources/js/Components/Layouts/AdminLayout.vue',
      'resources/js/Pages/Admin/ShowAdminHome.vue',
    ],
    texts: ['lang/php_admin_lt.json', 'lang/php_admin_en.json'],
  },
};

/** Files the entries load through static imports; dynamic imports are left out. */
export function filesFor(manifest, entries) {
  const seen = new Set();
  const files = new Set();
  const queue = [...entries];

  while (queue.length) {
    const key = queue.pop();
    if (seen.has(key)) continue;
    seen.add(key);

    const chunk = manifest[key];
    if (!chunk)
      throw new Error(
        `${key} is not in the build manifest; update PAGES in scripts/page-sizes.mjs`,
      );

    files.add(chunk.file);
    chunk.css?.forEach((file) => files.add(file));
    queue.push(...(chunk.imports ?? []));
  }

  return [...files];
}

function gzipSize(directory, files) {
  return files.reduce(
    (total, file) => total + gzipSync(readFileSync(join(directory, file))).length,
    0,
  );
}

export function measure(root) {
  const client = JSON.parse(readFileSync(join(root, CLIENT, 'manifest.json'), 'utf8'));
  const ssr = JSON.parse(readFileSync(join(root, SSR, '.vite/manifest.json'), 'utf8'));

  return Object.fromEntries(
    Object.entries(PAGES).flatMap(([page, { entries, texts, ssr: ssrEntries }]) => {
      const files = filesFor(client, entries);
      const isCss = (file) => file.endsWith('.css');
      const rows = [
        [
          `${page}: JavaScript`,
          gzipSize(
            join(root, CLIENT),
            files.filter((file) => !isCss(file)),
          ),
        ],
        [`${page}: CSS`, gzipSize(join(root, CLIENT), files.filter(isCss))],
        ...texts.map((text) => [
          `${page}: texts (${text.match(/_([a-z]+)\.json$/)[1]})`,
          gzipSize(join(root, CLIENT), [client[text].file]),
        ]),
      ];
      if (ssrEntries) {
        // The SSR manifest names stylesheets that its build never writes.
        const ssrFiles = filesFor(ssr, ssrEntries).filter((file) => !isCss(file));
        rows.push([`${page}: SSR, stays on the server`, gzipSize(join(root, SSR), ssrFiles)]);
      }

      return rows;
    }),
  );
}

export function report(base, head) {
  const kilobytes = (bytes) => `${(bytes / 1000).toFixed(1)} kB`;
  const rows = Object.entries(head).map(([name, size]) => {
    const change = size - base[name];
    const sign = change > 0 ? '+' : change < 0 ? '−' : '';
    const percent = Math.abs((change / base[name]) * 100).toFixed(1);

    return `| ${name} | ${kilobytes(base[name])} | ${kilobytes(size)} | ${sign}${kilobytes(Math.abs(change))} (${sign}${percent}%) |`;
  });

  return [
    '### Home page sizes (gzip)',
    '',
    '| | Base | This PR | Change |',
    '|---|--:|--:|--:|',
    ...rows,
    '',
  ].join('\n');
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const [baseRoot, headRoot] = process.argv.slice(2);
  if (!baseRoot || !headRoot)
    throw new Error('Usage: node scripts/page-sizes.mjs <base root> <head root>');
  console.log(report(measure(baseRoot), measure(headRoot)));
}
