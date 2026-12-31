import { describe, expect, it } from 'vite-plus/test';

import { cn } from '@/Utils/Shadcn/utils';

import { buttonVariants } from '..';

describe('buttonVariants', () => {
  it('defaults brand actions to uppercase and other actions to sentence case', () => {
    expect(buttonVariants({ variant: 'brand' }).split(' ')).toEqual(
      expect.arrayContaining(['uppercase', 'tracking-wide']),
    );

    for (const variant of ['default', 'outline', 'ghost', 'secondary', 'destructive'] as const) {
      const classes = buttonVariants({ variant }).split(' ');
      expect(classes).toContain('normal-case');
      expect(classes).not.toContain('uppercase');
    }
  });

  it('honors an explicit voice on any variant', () => {
    expect(buttonVariants({ variant: 'outline', voice: 'brand' }).split(' ')).toContain(
      'uppercase',
    );
    expect(buttonVariants({ variant: 'brand', voice: 'sentence' }).split(' ')).toContain(
      'normal-case',
    );
    expect(buttonVariants({ variant: 'ghost', voice: 'plain' }).split(' ')).toContain(
      'font-medium',
    );
    expect(buttonVariants({ variant: 'link', voice: 'brand' }).split(' ')).toContain('uppercase');
    expect(buttonVariants({ variant: 'link' }).split(' ')).toContain('font-medium');
  });

  it('makes every voice 40px at the default size, and 44px on touch', () => {
    expect(buttonVariants({ voice: 'sentence' }).split(' ')).toEqual(
      expect.arrayContaining(['min-h-10', 'h-auto', 'text-sm', 'pointer-coarse:min-h-11']),
    );
    expect(buttonVariants({ variant: 'brand' }).split(' ')).toEqual(
      expect.arrayContaining(['h-10', 'text-xs', 'pointer-coarse:min-h-11']),
    );
  });

  it('keeps a link free of the button box at every size', () => {
    for (const size of ['default', 'sm', 'lg'] as const) {
      const classes = cn(buttonVariants({ variant: 'link', size })).split(' ');

      expect(classes).toEqual(expect.arrayContaining(['h-auto', 'px-0']));
      expect(classes).not.toContain('px-4');
    }
  });

  it('makes a picker trigger read as a field', () => {
    const classes = buttonVariants({ variant: 'field' }).split(' ');

    expect(classes).toEqual(
      expect.arrayContaining(['bg-field', 'h-10', 'justify-between', 'font-normal', 'normal-case']),
    );
  });

  it('steps the text down with the size, except for uppercase brand labels', () => {
    expect(cn(buttonVariants({ size: 'sm' })).split(' ')).toContain('text-[13px]');
    expect(cn(buttonVariants({ variant: 'brand', size: 'sm' })).split(' ')).toContain('text-xs');
  });

  it('grows the label with the box on touch', () => {
    for (const size of ['xs', 'sm', 'default'] as const) {
      expect(cn(buttonVariants({ variant: 'brand', size })).split(' ')).toContain(
        'pointer-coarse:text-sm',
      );
    }
    // A field keeps the 16px that text inputs have on phones.
    expect(buttonVariants({ variant: 'field' })).not.toContain('pointer-coarse:text-sm');
  });

  it("lets a caller's padding win on touch too", () => {
    const classes = cn(buttonVariants({ size: 'sm' }), 'size-8 p-0').split(' ');

    expect(classes).toContain('p-0');
    expect(classes.filter((name) => /(^|:)px-/.test(name))).toEqual([]);
  });

  it('leaves an explicit size alone', () => {
    expect(buttonVariants({ voice: 'sentence', size: 'sm' })).not.toContain('min-h-10');
    expect(buttonVariants({ variant: 'brand' })).not.toContain('min-h-10');
  });

  it('uses a translucent ink tint on ghost hover so it works on tinted backgrounds', () => {
    const classes = buttonVariants({ variant: 'ghost' }).split(' ');

    expect(classes).toContain('hover:bg-foreground/[0.07]');
    expect(classes).toContain('hover:backdrop-blur-sm');
    expect(classes).not.toContain('hover:bg-accent');
  });
});
