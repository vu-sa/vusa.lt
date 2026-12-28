import { buttonVariants } from '@/Components/ui/button';

/** Shared by `ui/calendar` and `ui/range-calendar`, so a day and an arrow look the same in both. */
export const calendarArrowClass = buttonVariants({ variant: 'outline', size: 'icon-sm' });

export const calendarHeadCellClass =
  'w-9 text-xs font-normal text-muted-foreground pointer-coarse:w-10';

export const calendarDayClass = [
  buttonVariants({ variant: 'ghost', voice: 'plain' }),
  'size-9 min-h-0 p-0 text-sm font-normal pointer-coarse:size-10 pointer-coarse:min-h-0',
  '[&[data-today]:not([data-selected])]:bg-secondary',
  'data-[outside-view]:text-muted-foreground',
  'data-[disabled]:text-muted-foreground data-[disabled]:opacity-50',
  'data-[unavailable]:text-muted-foreground data-[unavailable]:line-through',
];
