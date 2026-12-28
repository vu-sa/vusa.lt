import { useEventListener, useResizeObserver } from '@vueuse/core';
import { ref, type Ref } from 'vue';

const CELL_PADDING_PX = 32;
const STUCK =
  'backdrop-blur-md [.a11y-contrast_&]:bg-background before:absolute before:inset-y-0 before:left-0 before:w-px before:bg-border';

/**
 * The actions column of a fixed-layout table: as wide as its widest buttons, which the layout cannot
 * work out itself, and frosted only while rows slide beneath it. Its edge is a pseudo element, because
 * `border-collapse` leaves a sticky cell's own border behind when it scrolls.
 */
export function useActionsColumn(scroller: Ref<HTMLElement | null>) {
  /** Bind to the `w-max` element around each row's buttons. */
  const actionGroups = ref<HTMLElement[]>([]);
  const actionsWidth = ref('11rem');
  const hasHiddenColumns = ref(false);

  useResizeObserver(actionGroups, () => {
    const widest = Math.max(0, ...actionGroups.value.map((group) => group.offsetWidth));
    if (widest > 0) {
      actionsWidth.value = `max(7rem, ${widest + CELL_PADDING_PX}px)`;
    }
  });

  function measureScroll(): void {
    const element = scroller.value;
    hasHiddenColumns.value =
      element !== null && element.scrollLeft + element.clientWidth < element.scrollWidth - 1;
  }

  useEventListener(scroller, 'scroll', measureScroll, { passive: true });
  // The table inside grows when a column is turned on, while the scroller around it keeps its size.
  useResizeObserver(
    () => [scroller.value, scroller.value?.firstElementChild as HTMLElement | null],
    measureScroll,
  );

  const headClass = () => [
    'sticky right-0 z-10 whitespace-nowrap text-right',
    hasHiddenColumns.value && ['bg-background/70', STUCK],
  ];
  const cellClass = () => [
    'sticky right-0 z-10 whitespace-nowrap text-right transition-colors',
    hasHiddenColumns.value && [
      'bg-background/70 group-hover:bg-secondary/70 group-data-[state=selected]:bg-secondary/70',
      STUCK,
    ],
  ];

  return { actionGroups, actionsWidth, hasHiddenColumns, measureScroll, headClass, cellClass };
}
