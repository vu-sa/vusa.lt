import {
  inject,
  onBeforeUnmount,
  provide,
  shallowRef,
  type InjectionKey,
  type ShallowRef,
} from 'vue';

interface SheetSubview {
  /** Where the open sub-view teleports; outside the sheet's form, so it can't submit it. */
  host: Readonly<ShallowRef<HTMLElement | null>>;
  /** Called on Escape while a sub-view is open. */
  close: ShallowRef<(() => void) | null>;
}

const SheetSubviewKey: InjectionKey<SheetSubview> = Symbol('sheet-subview');

/** Lets a picker replace the sheet's content instead of opening a dialog over it. */
export function provideSheetSubview(host: SheetSubview['host']) {
  const subview: SheetSubview = { host, close: shallowRef(null) };
  provide(SheetSubviewKey, subview);

  return subview;
}

/** The surrounding sheet's place for a sub-view, or null outside a sheet. */
export function useSheetSubview() {
  const subview = inject(SheetSubviewKey, null);
  if (!subview) return null;

  let own: (() => void) | null = null;
  const release = () => {
    if (subview.close.value === own) subview.close.value = null;
    own = null;
  };
  onBeforeUnmount(release);

  return {
    host: subview.host,
    show: (close: () => void) => {
      own = close;
      subview.close.value = close;
    },
    release,
  };
}
