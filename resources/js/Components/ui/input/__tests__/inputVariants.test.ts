import { describe, expect, it } from 'vite-plus/test';

import { inputVariants } from '../index';

describe('inputVariants', () => {
  it('defaults to h-10 default size and a border', () => {
    const classes = inputVariants({}).split(' ');

    expect(classes).toContain('h-10');
    // Same hairline as outline buttons, so a field and its adjacent button read as one row.
    expect(classes).toContain('border-border');
    expect(classes).not.toContain('border-input');
    expect(classes).toContain('w-full');
  });

  it('fills a field by default, wherever it stands', () => {
    const classes = inputVariants({}).split(' ');

    expect(classes).toContain('bg-field');
    expect(classes).toContain('border-border');
    expect(classes).toContain('h-10');
  });

  it('supports sm size for compact controls', () => {
    const classes = inputVariants({ size: 'sm' }).split(' ');

    expect(classes).toContain('h-9');
  });

  it('supports xs size for tight toolbars', () => {
    const classes = inputVariants({ size: 'xs' }).split(' ');

    expect(classes).toContain('h-8');
  });
});
