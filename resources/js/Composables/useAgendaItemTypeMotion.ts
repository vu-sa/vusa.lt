import { usePreferredReducedMotion } from '@vueuse/core';
import { nextTick } from 'vue';

import { EASE } from './useLiveRowMotion';

const MOVE_MS = 450;
const ROW_STEP_MS = 40;
const closed = {
  height: '0px',
  marginBlockStart: '0px',
  marginBlockEnd: '0px',
  opacity: 0,
  overflow: 'clip',
};

/** Finds where the chosen type is shown from now on; it moves there from the tapped button. */
type Destination = () => HTMLElement | null | undefined;

const isOnScreen = ({ top, bottom }: DOMRect) => bottom > 0 && top < window.innerHeight;

/**
 * Plays what choosing an item's type changes: the choice moves to where the type is shown, parts of `content`
 * that left close and new ones open. Call it from the tap itself, before Vue redraws; a colleague's change stays still.
 */
export function useAgendaItemTypeMotion(
  content: () => HTMLElement | null | undefined,
  destination?: Destination,
) {
  const reducedMotion = usePreferredReducedMotion();

  return async (
    button: HTMLElement | null,
    focus?: () => HTMLElement | null | undefined,
  ): Promise<void> => {
    const root = content();
    const moves =
      reducedMotion.value !== 'reduce' && typeof Element.prototype.animate === 'function';
    const from = button?.getBoundingClientRect();
    const before =
      root && moves
        ? [...root.children].map((element) => ({
            element: element as HTMLElement,
            height: (element as HTMLElement).offsetHeight,
          }))
        : [];

    await nextTick();
    focus?.()?.focus({ preventScroll: true });
    if (!root || !moves) return;

    const old = new Set(before.map(({ element }) => element));
    const added = ([...root.children] as HTMLElement[])
      .filter((element) => !old.has(element))
      .map((element) => ({ element, height: element.offsetHeight }));

    let previous: Element | null = null;
    for (const { element, height } of before) {
      if (element.isConnected) previous = element;
      if (element.isConnected || !height) continue;
      const ghost = element.cloneNode(true) as HTMLElement;
      [ghost, ...ghost.querySelectorAll('[id], [data-testid]')].forEach((node) =>
        ['id', 'data-testid'].forEach((name) => node.removeAttribute(name)),
      );
      ghost.setAttribute('aria-hidden', 'true');
      ghost.inert = true;
      // Where it stood: what replaces it opens below.
      root.insertBefore(ghost, previous ? previous.nextSibling : root.firstChild);
      previous = ghost;
      ghost
        .animate(
          [
            { height: `${height}px`, opacity: 1, overflow: 'clip' },
            { ...closed, opacity: 0, offset: 1 },
          ],
          { duration: MOVE_MS * 0.7, easing: EASE },
        )
        .finished.catch(() => {})
        .finally(() => ghost.remove());
    }

    for (const { element, height } of added) {
      element.animate([closed, { height: `${height}px`, opacity: 1, overflow: 'clip' }], {
        duration: MOVE_MS,
        easing: EASE,
      });
      element.querySelectorAll('[data-row]').forEach((row, index) => {
        row.animate(
          [
            { opacity: 0, translate: '0 0.5rem' },
            { opacity: 1, translate: '0 0' },
          ],
          {
            duration: MOVE_MS * 0.6,
            delay: MOVE_MS * 0.3 + index * ROW_STEP_MS,
            easing: EASE,
            fill: 'backwards',
          },
        );
      });
    }

    const target = destination?.();
    const to = target?.getBoundingClientRect();
    if (target && from && to && isOnScreen(to)) {
      const front = { position: 'relative', zIndex: 1 };
      target.animate(
        [
          { ...front, translate: `${from.left - to.left}px ${from.top - to.top}px`, opacity: 0.4 },
          { ...front, translate: '0 0', opacity: 1 },
        ],
        { duration: MOVE_MS, easing: EASE },
      );
    }
  };
}
