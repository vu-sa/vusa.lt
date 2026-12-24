import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

export { default as Textarea } from './Textarea.vue';

/** The frame; the text area and the strip that resizes it sit inside. */
export const textareaVariants = cva(
  [
    'flex w-full flex-col rounded-md border transition-[color,background-color,border-color,box-shadow]',
    'has-aria-invalid:border-destructive has-aria-invalid:ring-destructive/20',
  ],
  {
    variants: {
      variant: {
        default: [
          'border-border bg-field',
          'focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20',
        ],
      },
    },
    defaultVariants: {
      variant: 'default',
    },
  },
);

export type TextareaVariants = VariantProps<typeof textareaVariants>;
