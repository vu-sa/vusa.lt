import { describe, expect, it } from 'vite-plus/test';

import { selectTriggerVariants } from '../index';

describe('selectTriggerVariants', () => {
  it('defaults to h-10 default size and default border variant', () => {
    const classes = selectTriggerVariants({}).split(' ');

    expect(classes).toContain('h-10');
    // Same hairline as outline buttons, so a field and its adjacent button read as one row.
    expect(classes).toContain('border-border');
    expect(classes).not.toContain('border-input');
  });

  it('fills a field by default, wherever it stands', () => {
    const classes = selectTriggerVariants({}).split(' ');

    expect(classes).toContain('bg-field');
    expect(classes).toContain('border-border');
    expect(classes).toContain('h-10');
  });

  it('supports sm size for compact controls', () => {
    const classes = selectTriggerVariants({ size: 'sm' }).split(' ');

    expect(classes).toContain('h-9');
  });

  it('supports xs size for tight toolbars', () => {
    const classes = selectTriggerVariants({ size: 'xs' }).split(' ');

    expect(classes).toContain('h-8');
  });

  it('mutes the placeholder through the attribute reka sets, as the trigger is a button', () => {
    expect(selectTriggerVariants({}).split(' ')).toContain(
      'data-[placeholder]:text-muted-foreground',
    );
  });
});
