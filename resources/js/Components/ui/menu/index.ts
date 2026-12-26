/** What every menu, select, combobox, popover and hover card shares. A caller sets width, never the look. */

/** Grows from its trigger; the primitive adds its own `origin-*`. */
export const overlayMotionClass = [
  'ease-out data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-97 data-[state=open]:duration-120',
  'data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=closed]:duration-80',
  'data-[state=open]:data-[side=bottom]:slide-in-from-top-1 data-[state=open]:data-[side=top]:slide-in-from-bottom-1',
  'data-[state=open]:data-[side=left]:slide-in-from-right-1 data-[state=open]:data-[side=right]:slide-in-from-left-1',
].join(' ');

export const overlayPanelClass = 'z-50 rounded-lg border border-border bg-popover text-popover-foreground shadow-(--overlay-shadow) outline-hidden';

export const menuRowClass = [
  'relative flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm outline-hidden select-none',
  'pointer-coarse:min-h-(--menu-row-touch)',
  'data-[highlighted]:bg-(--menu-highlight) data-[state=open]:bg-(--menu-highlight)',
  'data-[disabled]:pointer-events-none data-[disabled]:opacity-50',
  '[&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*=\'size-\'])]:size-4',
  '[&_svg:not([class*=\'text-\'])]:text-muted-foreground data-[highlighted]:[&_svg:not([class*=\'text-\'])]:text-foreground',
  // The page you are on: red or amber means "current", never "pointed at".
  'aria-[current]:text-brand aria-[current]:[&_svg]:!text-brand',
].join(' ');

export const menuLabelClass = 'px-2 py-1.5 text-xs font-medium text-muted-foreground';

export const menuSeparatorClass = '-mx-1 my-1 h-px bg-border';
