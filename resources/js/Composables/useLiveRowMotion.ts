import { usePreferredReducedMotion } from '@vueuse/core';
import { getCurrentInstance, onBeforeUpdate, onUpdated } from 'vue';

/** Shared by the pages where records are filled in. */
export const EASE = 'cubic-bezier(0.2, 0, 0, 1)';
const MOVE_MS = 450;
const PART_MS = 1600;

interface RowSnapshot {
  element: HTMLElement;
  parent: HTMLElement | null;
  next: Element | null;
  top: number;
  left: number;
  height: number;
  parts: Map<string, string>;
}

const partsOf = (row: HTMLElement) => [...row.querySelectorAll<HTMLElement>('[data-live-part]')];
// A badge holds the row's number, which shifts with every row above; only its colour says something.
const look = (part: HTMLElement) =>
  part.dataset.livePart === 'badge' ? part.className : `${part.className}|${part.textContent}`;
const closed = {
  height: '0px',
  paddingTop: '0px',
  paddingBottom: '0px',
  opacity: 0,
  overflow: 'clip',
};

/** `text` is marked over like with a pen, a `badge` pops, anything else rises into place. */
function playPart(part: HTMLElement): void {
  const kind = part.dataset.livePart?.split(':')[0];
  if (kind === 'text') {
    const ink = 'color-mix(in oklab, var(--foreground) 20%, transparent)';
    const pen = {
      backgroundImage: `linear-gradient(${ink}, ${ink})`,
      backgroundRepeat: 'no-repeat',
    };
    part.animate(
      [
        { ...pen, backgroundSize: '0% 100%', backgroundPosition: 'left' },
        { ...pen, backgroundSize: '100% 100%', backgroundPosition: 'left', offset: 0.3 },
        { ...pen, backgroundSize: '100% 100%', backgroundPosition: 'right', offset: 0.7 },
        { ...pen, backgroundSize: '0% 100%', backgroundPosition: 'right' },
      ],
      { duration: PART_MS, delay: 150, easing: EASE },
    );
  } else if (kind === 'badge') {
    part.animate([{ scale: 1 }, { scale: 1.3, offset: 0.35 }, { scale: 1 }], {
      duration: 500,
      delay: 100,
      easing: 'ease-out',
    });
  } else {
    part.animate(
      [
        { opacity: 0, translate: '0 0.6em' },
        { opacity: 1, translate: '0 0' },
      ],
      { duration: MOVE_MS, easing: EASE },
    );
  }
}

/**
 * Shows how rows marked `data-row-key` got to where a colleague's change put them: new ones open, removed
 * ones close, moved ones slide (also between lists), and only the `data-live-part`s that differ are played.
 * Runs when `changedIds` is replaced, so the reader's own edits stay instant.
 */
export function useLiveRowMotion(changedIds: () => ReadonlySet<string> | undefined): void {
  const instance = getCurrentInstance()!;
  const reducedMotion = usePreferredReducedMotion();
  let seen = changedIds();
  let before: Map<string, RowSnapshot> | null = null;

  const rows = (): HTMLElement[] => {
    const root = instance.proxy?.$el as Node | undefined;

    return root instanceof HTMLElement
      ? [...root.querySelectorAll<HTMLElement>('[data-row-key]')]
      : [];
  };

  onBeforeUpdate(() => {
    const isLive = changedIds() !== seen;
    seen = changedIds();
    before = null;
    if (
      !isLive ||
      reducedMotion.value === 'reduce' ||
      typeof Element.prototype.animate !== 'function'
    )
      return;

    before = new Map(
      rows().map((element) => {
        const { top, left, height } = element.getBoundingClientRect();

        return [
          element.dataset.rowKey!,
          {
            element,
            parent: element.parentElement,
            next: element.nextElementSibling,
            top,
            left,
            height,
            parts: new Map(partsOf(element).map((part) => [part.dataset.livePart!, look(part)])),
          },
        ];
      }),
    );
  });

  onUpdated(() => {
    if (!before) return;
    const old = before;
    before = null;
    const now = rows();
    const keys = new Set(now.map((row) => row.dataset.rowKey!));

    for (const [key, row] of old) {
      if (keys.has(key) || !row.parent?.isConnected) continue;
      const ghost = row.element.cloneNode(true) as HTMLElement;
      ghost.removeAttribute('data-row-key');
      ghost.setAttribute('aria-hidden', 'true');
      ghost.inert = true;
      row.parent.insertBefore(ghost, row.next?.parentElement === row.parent ? row.next : null);
      ghost
        .animate(
          [
            { height: `${row.height}px`, opacity: 1, overflow: 'clip' },
            { height: `${row.height}px`, opacity: 0.35, overflow: 'clip', offset: 0.4 },
            closed,
          ],
          { duration: MOVE_MS * 1.4, easing: EASE },
        )
        .finished.catch(() => {})
        .finally(() => ghost.remove());
    }

    for (const row of now) {
      if (old.has(row.dataset.rowKey!)) continue;
      row.animate([closed, { height: `${row.offsetHeight}px`, opacity: 1, overflow: 'clip' }], {
        duration: MOVE_MS,
        easing: EASE,
      });
    }

    // Measured after the rows above took their starting height, so rows they only push along are not moved twice.
    const moves = now.flatMap((row) => {
      const from = old.get(row.dataset.rowKey!);
      if (!from) return [];
      const { top, left } = row.getBoundingClientRect();

      return [{ row, from, x: from.left - left, y: from.top - top }];
    });
    for (const { row, from, x, y } of moves) {
      if (Math.abs(x) > 1 || Math.abs(y) > 1) {
        // The row that moved passes over the ones it only pushes along.
        const lift = changedIds()?.has(row.dataset.rowKey!)
          ? { position: 'relative', zIndex: 1 }
          : null;
        const ground = lift ? { ...lift, backgroundColor: 'var(--background)' } : {};
        row.animate(
          [
            { ...ground, transform: `translate(${x}px, ${y}px)` },
            ...(lift ? [{ ...ground, offset: 0.5 }] : []),
            { ...lift, transform: 'none' },
          ],
          { duration: MOVE_MS * 1.3, easing: EASE },
        );
      }
      for (const part of partsOf(row)) {
        if (from.parts.get(part.dataset.livePart!) !== look(part)) playPart(part);
      }
    }
  });
}
