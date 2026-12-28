import { describe, expect, it } from 'vite-plus/test';

import { columnWidthRem, tableMinWidth } from '../tableWidth';

describe('columnWidthRem', () => {
  it('reads the numeric width class and falls back to a readable flexible column', () => {
    expect(columnWidthRem('w-36')).toBe(9);
    expect(columnWidthRem('w-24 text-right')).toBe(6);
    expect(columnWidthRem('min-w-36')).toBe(18);
    expect(columnWidthRem()).toBe(18);
  });
});

describe('tableMinWidth', () => {
  it('grows with every column shown, the checkbox and the actions', () => {
    const name = { key: 'name', label: 'Pavadinimas' };
    const created = { key: 'created_at', label: 'Sukurta', class: 'w-36' };

    expect(tableMinWidth([name])).toBe('18rem');
    expect(tableMinWidth([name, created])).toBe('27rem');
    expect(tableMinWidth([name, created], { widths: { created_at: 224, removed: 300 } })).toBe(
      'calc(18rem + 224px)',
    );
    expect(tableMinWidth([name, created], { selectable: true, actionsWidth: '200px' })).toBe(
      'calc(30rem + 200px)',
    );
  });
});
