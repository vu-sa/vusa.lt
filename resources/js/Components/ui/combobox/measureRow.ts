import type { ComponentPublicInstance } from 'vue';

interface RowMeasurer {
  measureElement: (node: Element | null) => void;
}

/** Rows of a virtual list keep the estimated height unless each is measured, so wrapped labels would overlap. */
export const measureRow =
  (virtualizer: RowMeasurer) =>
  (row: Element | ComponentPublicInstance | null): void => {
    const element = row && '$el' in row ? (row.$el as unknown) : row;

    if (element instanceof HTMLElement) {
      virtualizer.measureElement(element);
    }
  };
