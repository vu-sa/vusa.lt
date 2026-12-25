import { Node } from '@tiptap/core';

/**
 * Lets the wrapper elements our own output contains through the content check. Their extensions have no
 * rule for them, so without this any saved HTML with a table or a video opened locked as unsupported.
 */
export const StoredHtmlWrappers = Node.create({
  name: 'storedHtmlWrappers',
  parseHTML() {
    return [
      { tag: 'tbody', skip: true },
      { tag: 'thead', skip: true },
      { tag: 'div[data-youtube-video]', skip: true },
      { tag: 'colgroup', ignore: true },
      { tag: 'source', ignore: true },
    ];
  },
});
