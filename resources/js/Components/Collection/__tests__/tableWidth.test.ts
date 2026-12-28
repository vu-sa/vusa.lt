import { describe, expect, it } from 'vite-plus/test';

import { columnWidthRem, rebalancedWidths, tableMinWidth } from '../tableWidth';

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

describe('rebalancedWidths', () => {
  const start = [
    { id: 'title', width: 600, natural: 600 },
    { id: 'tenant', width: 100, natural: 100 },
    { id: 'status', width: 300, natural: 300 },
  ];

  it('shares the space a narrower column frees among the columns after it', () => {
    expect(rebalancedWidths(start, 'title', 400, 1000)).toEqual({
      title: 400,
      tenant: 150,
      status: 450,
    });
    expect(rebalancedWidths(start, 'tenant', 80, 1000)).toEqual({
      title: 600,
      tenant: 80,
      status: 320,
    });
  });

  it('gives the space of the last column to those before it', () => {
    const widths = rebalancedWidths(start, 'status', 230, 1000);

    expect(widths.status).toBe(230);
    expect(widths.title! + widths.tenant!).toBe(770);
  });

  it('leaves the others alone when a wider column makes the table scroll', () => {
    expect(rebalancedWidths(start, 'tenant', 180, 1000)).toEqual({
      title: 600,
      tenant: 180,
      status: 300,
    });
  });

  it('takes back what the others have above their natural width before scrolling', () => {
    const widened = start.map((column) =>
      column.id === 'title' ? { ...column, width: 400 } : { ...column, width: column.width * 1.5 },
    );

    expect(rebalancedWidths(widened, 'title', 600, 1000)).toEqual({
      title: 600,
      tenant: 100,
      status: 300,
    });
    expect(rebalancedWidths(widened, 'title', 700, 1000)).toEqual({
      title: 700,
      tenant: 100,
      status: 300,
    });
  });
});
