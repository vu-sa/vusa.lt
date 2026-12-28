import { Editor } from '@tiptap/core';
import { describe, expect, it } from 'vite-plus/test';

import { createMarksExtensions } from '../extensions/presets';
import { Typography } from '../extensions/Typography';

/** Types one character at a time through ProseMirror's own input handling, as input rules need. */
function type(text: string, lang: string): string {
  const editor = new Editor({
    extensions: [...createMarksExtensions(), Typography.configure({ lang: () => lang })],
  });
  for (const char of text) {
    const { from, to } = editor.state.selection;
    const handled = editor.view.someProp('handleTextInput', (handler) =>
      handler(editor.view, from, to, char, () => editor.state.tr.insertText(char, from, to)),
    );
    if (!handled) editor.view.dispatch(editor.state.tr.insertText(char, from, to));
  }
  const result = editor.getText();
  editor.destroy();
  return result;
}

describe('typography while typing', () => {
  it("uses the quotation marks of the text's language", () => {
    expect(type('Sako "labas" (ir "ate")', 'lt')).toBe('Sako „labas“ (ir „ate“)');
    expect(type('Say "hello"', 'en')).toBe('Say “hello”');
  });

  it('turns a spaced double hyphen into a dash and leaves others alone', () => {
    expect(type('Vilnius -- Kaunas', 'lt')).toBe('Vilnius – Kaunas');
    expect(type('npm run--x', 'lt')).toBe('npm run--x');
  });
});
