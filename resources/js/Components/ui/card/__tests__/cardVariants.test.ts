import { describe, expect, it } from 'vite-plus/test';

import { cardVariants } from '../index';

describe('cardVariants', () => {
  it('defaults to the panel surface', () => {
    const classes = cardVariants({}).split(' ');

    expect(classes).toContain('u-panel');
    expect(classes).toContain('text-card-foreground');
  });

  it('supports surface variant for form aside panels', () => {
    const classes = cardVariants({ variant: 'surface' }).split(' ');

    expect(classes).toContain('u-inset');
    expect(classes).toContain('border-border');
  });

  it('supports interactive variant for clickable cards', () => {
    const classes = cardVariants({ variant: 'interactive' }).split(' ');

    expect(classes).toContain('u-panel');
    expect(classes).toContain('hover:border-(--button-outline-hover-border)');
  });
});
