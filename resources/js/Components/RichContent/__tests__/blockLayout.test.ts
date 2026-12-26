import { describe, expect, it } from 'vitest';

import { resolveBands } from '../bandLayout';
import { blockLayoutClasses } from '../blockLayout';

describe('blockLayoutClasses', () => {
  it('maps the registry default width to the matching rc-canvas column class', () => {
    // hero defaults to `full` and is selfSpaced, so both classes should be present.
    expect(blockLayoutClasses({ type: 'hero' })).toEqual(['rc-full', 'rc-flush']);
  });

  it('emits no width class for the default prose column', () => {
    expect(blockLayoutClasses({ type: 'tiptap' })).toEqual([]);
  });

  it('lets options.width override the registry default', () => {
    expect(blockLayoutClasses({ type: 'hero', options: { width: 'content' } })).toEqual(['rc-content']);
  });

  it('keeps a form centered at any width', () => {
    expect(blockLayoutClasses({ type: 'form' })).toEqual(['rc-centered']);
    expect(blockLayoutClasses({ type: 'form', options: { width: 'content' } })).toEqual(['rc-content', 'rc-centered']);
  });

  it('falls back to tiptap for an unknown type', () => {
    expect(blockLayoutClasses({ type: 'does-not-exist' })).toEqual([]);
  });

  it('is flush only where the block itself makes the gap', () => {
    const [first, second] = [{ type: 'link-list' }, { type: 'process-steps', options: { width: 'full' } }];
    const bands = resolveBands([first, second]);

    expect(blockLayoutClasses(first, bands.get(first))).toEqual(['rc-full', 'rc-flush']);
    // The second band is tinted, so the text beside it needs room before the tint starts.
    expect(blockLayoutClasses(second, bands.get(second))).toEqual(['rc-full', 'rc-flush', 'rc-ground']);
    // A bordered panel and a flow variant have no outer padding of their own.
    expect(blockLayoutClasses({ type: 'process-steps' })).toEqual(['rc-wide']);
    expect(blockLayoutClasses({ type: 'spotify-embed' })).toEqual([]);
    expect(blockLayoutClasses({ type: 'link-list', options: { presentation: 'plain', plainPadding: 'compact' } })).toContain('rc-flush');
  });

  it('keeps the ordinary flow between blocks inside a section', () => {
    const section = { type: 'section', options: { wraps: 'following' } };
    const grid = { type: 'content-grid' };

    expect(blockLayoutClasses(grid, resolveBands([section, grid]).get(grid))).toEqual(['rc-wide']);
  });

  it('omits rc-flush for types that are not bands', () => {
    expect(blockLayoutClasses({ type: 'image-grid' })).toEqual(['rc-wide']);
  });

  it('adds selected vertical spacing for every block type', () => {
    expect(blockLayoutClasses({ type: 'image-grid', options: { verticalSpacing: 'compact' } })).toEqual(['rc-wide', 'py-8']);
    expect(blockLayoutClasses({ type: 'hero', options: { verticalSpacing: 'default' } })).toEqual(expect.arrayContaining(['rc-flush', 'py-16']));
  });
});
