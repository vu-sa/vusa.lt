import type { Editor } from '@tiptap/core';
import { Selection } from '@tiptap/pm/state';

interface BubbleMenuContext {
  editor: Editor;
  from: number;
  to: number;
}

/**
 * The bubble menus are exact complements: whatever the selection, at most one is up.
 * Precedence is image → text selection → link under the cursor → table under the cursor.
 * Keeping every predicate here is what stops them overlapping. The cursor-driven menus
 * also need focus: a collapsed cursor outlives blur, and the menu would linger over the form.
 */
export function shouldShowImageBubbleMenu({ editor }: { editor: Editor }): boolean {
  return editor.isActive('image');
}

export function shouldShowTextBubbleMenu({ editor, from, to }: BubbleMenuContext): boolean {
  return !editor.isActive('image') && from !== to;
}

export function shouldShowLinkBubbleMenu({ editor, from, to }: BubbleMenuContext): boolean {
  return editor.isFocused && !editor.isActive('image') && from === to && editor.isActive('link');
}

export function shouldShowTableBubbleMenu({ editor, from, to }: BubbleMenuContext): boolean {
  return (
    editor.isFocused &&
    !editor.isActive('image') &&
    from === to &&
    !editor.isActive('link') &&
    editor.isActive('table')
  );
}

export const textBubbleClass =
  'z-50 flex items-center gap-0.5 rounded-md border border-border bg-popover p-1 text-foreground shadow-md';

const TEXT_BUBBLE_GAP = 8;

/**
 * The text bubble sits above the selection, but below it on the first line, where "above" is the
 * field's label or the block before it. An offset function, because the plugin reads `placement`
 * once at creation and offsets on every move.
 */
export function textBubbleOffset(editor: Editor) {
  return ({
    rects,
    placement,
  }: {
    rects: { reference: { height: number }; floating: { height: number } };
    placement: string;
  }): number => {
    if (!placement.startsWith('top')) return TEXT_BUBBLE_GAP;

    const { selection, doc } = editor.state;
    const start = editor.view.coordsAtPos(selection.from);
    const end = editor.view.coordsAtPos(selection.to);
    const firstLine = editor.view.coordsAtPos(Selection.atStart(doc).from);
    const onFirstLine = start.top < firstLine.bottom;
    const fitsBelow = end.bottom + TEXT_BUBBLE_GAP + rects.floating.height <= window.innerHeight;

    return onFirstLine && fitsBelow
      ? -(rects.reference.height + rects.floating.height + TEXT_BUBBLE_GAP)
      : TEXT_BUBBLE_GAP;
  };
}

/** Outside the editor's scroll box, which would clip the menu, but still inside the editor so moving focus to it is not a blur. */
export function bubbleMenuParent(editor: Editor): HTMLElement {
  return (
    editor.view.dom.closest<HTMLElement>('.tiptap-editor') ??
    editor.view.dom.parentElement ??
    document.body
  );
}
