import { Editor } from '@tiptap/core';
import { describe, expect, it, vi } from 'vite-plus/test';

import { createFullExtensions } from '../extensions/presets';
import { editorSlashItems, filterSlashItems } from '../slashMenu';
import { toolsFor } from '../toolbarProfiles';

const titles = (items: ReturnType<typeof editorSlashItems>) => items.map((item) => item.title);

describe('slash menu items', () => {
  it('offers what the toolbar offers', () => {
    const description = titles(editorSlashItems(toolsFor('description'), vi.fn()));
    const page = titles(editorSlashItems(toolsFor('full'), vi.fn()));

    expect(description).toContain('rich-content.blockquote');
    expect(description).not.toContain('rich-content.insert_table');
    expect(page).toEqual(
      expect.arrayContaining([
        'rich-content.insert_table',
        'rich-content.insert_video',
        'rich-content.insert_horizontal_rule',
      ]),
    );
  });

  it('leaves out media where no dialog can open', () => {
    expect(titles(editorSlashItems(toolsFor('full')))).not.toContain('rich-content.select_image');
  });

  it('finds a block typed without Lithuanian letters', () => {
    const items = [{ title: 'Numeruotas sąrašas', icon: {}, command: vi.fn() }];

    expect(filterSlashItems(items, 'sarasas')).toHaveLength(1);
    expect(filterSlashItems(items, 'lentele')).toHaveLength(0);
  });

  it('replaces the typed query and hands media over to its dialog', () => {
    const open = vi.fn();
    const editor = new Editor({ extensions: createFullExtensions(), content: '<p>/pav</p>' });
    const image = editorSlashItems(toolsFor('full'), open).find(
      (item) => item.title === 'rich-content.select_image',
    )!;

    image.command({ editor, range: { from: 1, to: 5 } });

    expect(editor.getText()).toBe('');
    expect(open).toHaveBeenCalledWith('image');
    editor.destroy();
  });
});
