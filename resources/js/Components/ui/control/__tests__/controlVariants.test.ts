import { describe, expect, it } from 'vite-plus/test';

import { controlVariants, searchFieldClass } from '../index';

describe('controlVariants', () => {
  it('takes the same surface as an outline button, so hover follows the site', () => {
    const classes = controlVariants({}).split(' ');

    expect(classes).toContain('u-control');
    expect(classes).not.toContain('hover:text-brand');
  });

  it('keeps the brand for a control that is on', () => {
    const classes = controlVariants({ active: true }).split(' ');

    expect(classes).toContain('border-brand');
    expect(classes).not.toContain('u-control');
  });

  it('fills the search field like any other field', () => {
    expect(searchFieldClass.split(' ')).toContain('bg-field');
  });
});
