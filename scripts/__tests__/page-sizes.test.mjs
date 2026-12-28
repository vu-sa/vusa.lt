import { describe, expect, it } from 'vite-plus/test';

import { filesFor, report } from '../page-sizes.mjs';

describe('filesFor', () => {
  const manifest = {
    'page.vue': {
      file: 'page.js',
      css: ['page.css'],
      imports: ['shared.js'],
      dynamicImports: ['lazy.js'],
    },
    'shared.js': { file: 'shared.js', css: ['page.css'], imports: ['page.vue'] },
    'lazy.js': { file: 'lazy.js' },
  };

  it('follows static imports once and leaves out dynamic ones', () => {
    expect(filesFor(manifest, ['page.vue']).sort()).toEqual(['page.css', 'page.js', 'shared.js']);
  });

  it('names an entry that is gone from the build', () => {
    expect(() => filesFor(manifest, ['renamed.vue'])).toThrow(
      'renamed.vue is not in the build manifest',
    );
  });
});

describe('report', () => {
  it('shows the direction and share of each change', () => {
    const table = report(
      { smaller: 2000, larger: 1000, same: 500 },
      { smaller: 1500, larger: 1100, same: 500 },
    );

    expect(table).toContain('| smaller | 2.0 kB | 1.5 kB | −0.5 kB (−25.0%) |');
    expect(table).toContain('| larger | 1.0 kB | 1.1 kB | +0.1 kB (+10.0%) |');
    expect(table).toContain('| same | 0.5 kB | 0.5 kB | 0.0 kB (0.0%) |');
  });
});
