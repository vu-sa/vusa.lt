import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

export { default as Select } from './Select.vue';
export { default as SelectContent } from './SelectContent.vue';
export { default as SelectGroup } from './SelectGroup.vue';
export { default as SelectItem } from './SelectItem.vue';
export { default as SelectItemText } from './SelectItemText.vue';
export { default as SelectLabel } from './SelectLabel.vue';
export { default as SelectScrollDownButton } from './SelectScrollDownButton.vue';
export { default as SelectScrollUpButton } from './SelectScrollUpButton.vue';
export { default as SelectSeparator } from './SelectSeparator.vue';
export { default as SelectTrigger } from './SelectTrigger.vue';
export { default as SelectValue } from './SelectValue.vue';
export { default as SelectVirtualizer } from './SelectVirtualizer.vue';

export const selectTriggerVariants = cva(
  [
    'flex w-fit items-center justify-between gap-2 rounded-md border text-sm whitespace-nowrap transition-[color,background-color,border-color,box-shadow] outline-none',
    'placeholder:text-muted-foreground disabled:u-field-disabled',
    'aria-invalid:border-destructive aria-invalid:ring-destructive/20',
    // truncate, not line-clamp: line-clamp switches the value to a vertical -webkit-box and stacks an icon above its text.
    '*:data-[slot=select-value]:flex *:data-[slot=select-value]:min-w-0 *:data-[slot=select-value]:items-center *:data-[slot=select-value]:gap-2 *:data-[slot=select-value]:truncate',
    '[&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*=\'size-\'])]:size-4 [&_svg:not([class*=\'text-\'])]:text-muted-foreground',
  ],
  {
    variants: {
      variant: {
        default: [
          'border-border bg-field text-foreground',
          'focus-visible:border-brand focus-visible:ring-2 focus-visible:ring-brand/20',
          'data-[state=open]:border-brand data-[state=open]:ring-2 data-[state=open]:ring-brand/20',
        ],
      },
      size: {
        default: 'h-10 px-3.5 py-2 pointer-coarse:min-h-11',
        sm: 'h-9 px-3 py-1 text-xs md:text-sm',
        xs: 'h-8 px-2.5 py-1 text-xs',
      },
    },
    defaultVariants: {
      variant: 'default',
      size: 'default',
    },
  },
);

export type SelectTriggerVariants = VariantProps<typeof selectTriggerVariants>;
