import { Editor } from '@tiptap/core';
import { describe, it, expect, vi } from 'vite-plus/test';

import {
  shouldShowImageBubbleMenu,
  shouldShowLinkBubbleMenu,
  shouldShowTableBubbleMenu,
  shouldShowTextBubbleMenu,
  textBubbleOffset,
} from '../bubbleMenuVisibility';
import { createMarksExtensions } from '../extensions/presets';

function editorWith(active: string[] = [], isFocused = true): Editor {
  return { isFocused, isActive: (name: string) => active.includes(name) } as unknown as Editor;
}

const menus = (editor: Editor, from: number, to: number) => [
  shouldShowImageBubbleMenu({ editor }),
  shouldShowTextBubbleMenu({ editor, from, to }),
  shouldShowLinkBubbleMenu({ editor, from, to }),
  shouldShowTableBubbleMenu({ editor, from, to }),
];

describe('bubble menu visibility', () => {
  it('shows the text menu for a real text selection', () => {
    expect(shouldShowTextBubbleMenu({ editor: editorWith(), from: 3, to: 9 })).toBe(true);
  });

  it('leaves the text menu hidden for a collapsed cursor', () => {
    expect(shouldShowTextBubbleMenu({ editor: editorWith(), from: 5, to: 5 })).toBe(false);
  });

  // Regression: selecting an image used to raise the text menu (bold/italic/link),
  // none of which do anything to an image.
  it('hands a selected image over to the image menu', () => {
    const editor = editorWith(['image']);

    expect(shouldShowTextBubbleMenu({ editor, from: 4, to: 5 })).toBe(false);
    expect(shouldShowImageBubbleMenu({ editor })).toBe(true);
  });

  it('offers link actions only while the cursor rests in a link', () => {
    expect(shouldShowLinkBubbleMenu({ editor: editorWith(['link']), from: 4, to: 4 })).toBe(true);
    expect(shouldShowLinkBubbleMenu({ editor: editorWith(['link']), from: 2, to: 6 })).toBe(false);
    expect(shouldShowLinkBubbleMenu({ editor: editorWith([]), from: 4, to: 4 })).toBe(false);
  });

  it('offers table actions only while the cursor rests in a table', () => {
    expect(shouldShowTableBubbleMenu({ editor: editorWith(['table']), from: 4, to: 4 })).toBe(true);
    expect(shouldShowTableBubbleMenu({ editor: editorWith([]), from: 4, to: 4 })).toBe(false);
  });

  // A collapsed cursor survives blur; without this the menu lingered over the rest of the form.
  it('drops cursor menus once the editor loses focus', () => {
    expect(shouldShowLinkBubbleMenu({ editor: editorWith(['link'], false), from: 4, to: 4 })).toBe(
      false,
    );
    expect(
      shouldShowTableBubbleMenu({ editor: editorWith(['table'], false), from: 4, to: 4 }),
    ).toBe(false);
  });

  it('never raises two menus at once', () => {
    const states = [
      [],
      ['paragraph'],
      ['image'],
      ['link'],
      ['table'],
      ['link', 'table'],
      ['image', 'table'],
    ];

    for (const active of states) {
      for (const [from, to] of [
        [4, 4],
        [1, 6],
      ]) {
        const shown = menus(editorWith(active), from, to).filter(Boolean);
        expect(shown.length, `${active.join('+') || 'none'} ${from}-${to}`).toBeLessThanOrEqual(1);
      }
    }
  });
});

describe('text bubble placement', () => {
  const lines = new Editor({
    extensions: createMarksExtensions(),
    content: '<p>Pirma</p><p>Antra</p>',
  });
  // jsdom has no layout: each paragraph is a 20px line, starting 100px down the window.
  lines.view.coordsAtPos = (pos: number) => {
    const top = pos <= 6 ? 100 : 120;
    return { top, bottom: top + 20, left: 0, right: 0 };
  };
  const offsetAt = (from: number, placement = 'top') => {
    lines.commands.setTextSelection({ from, to: from + 2 });
    return textBubbleOffset(lines)({
      rects: { reference: { height: 20 }, floating: { height: 40 } },
      placement,
    });
  };

  it('opens below a selection on the first line and above any other', () => {
    expect(offsetAt(1)).toBe(-(20 + 40 + 8));
    expect(offsetAt(9)).toBe(8);
  });

  it('stays above the first line when there is no room below, and keeps a flipped menu where it is', () => {
    expect(offsetAt(1, 'bottom')).toBe(8);

    vi.stubGlobal('innerHeight', 150);
    expect(offsetAt(1)).toBe(8);
    vi.unstubAllGlobals();
  });
});
