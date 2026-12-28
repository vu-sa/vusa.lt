import { reactive } from 'vue';

import type { TooltipEntry } from '../types';

/** One tooltip per chart; `mark()` gives an element its hover and tap handlers. */
export function useMarkTooltip() {
  const tooltip = reactive({
    visible: false,
    x: 0,
    y: 0,
    title: '',
    subtitle: undefined as string | undefined,
    entries: [] as TooltipEntry[],
  });

  const mark = (title: string, subtitle?: string, entries: TooltipEntry[] = []) => {
    const show = (event: PointerEvent) =>
      Object.assign(tooltip, {
        visible: true,
        x: event.clientX,
        y: event.clientY,
        title,
        subtitle,
        entries,
      });

    return {
      pointerenter: show,
      pointermove: show,
      pointerdown: show,
      pointerleave: () => Object.assign(tooltip, { visible: false }),
    };
  };

  return { tooltip, mark };
}
