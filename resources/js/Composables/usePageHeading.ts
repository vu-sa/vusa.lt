import {
  computed,
  inject,
  provide,
  toValue,
  type ComputedRef,
  type InjectionKey,
  type MaybeRefOrGetter,
} from 'vue';

const pageHasHeadingKey: InjectionKey<ComputedRef<boolean>> = Symbol('pageHasHeading');

/** Declare that the page renders its own <h1>, so content blocks don't add a second one. */
export function providePageHeading(hasHeading: MaybeRefOrGetter<boolean> = true): void {
  provide(
    pageHasHeadingKey,
    computed(() => toValue(hasHeading)),
  );
}

/** Level 1 unless the page above already rendered an <h1>. */
export function useBlockHeadingLevel(): ComputedRef<1 | 2> {
  const pageHasHeading = inject(pageHasHeadingKey, null);

  return computed(() => (pageHasHeading?.value ? 2 : 1));
}

const sectionLevelKey: InjectionKey<ComputedRef<number | null>> = Symbol('sectionLevel');

/** Declare the level of a titled section's heading (null without one) to the blocks inside it. */
export function provideSectionLevel(level: MaybeRefOrGetter<number | null>): void {
  provide(
    sectionLevelKey,
    computed(() => toValue(level)),
  );
}

/** Tag for a block title with no level of its own: h2, or one below the section it stands in. */
export function useBlockTitleTag(): ComputedRef<'h2' | 'h3' | 'h4'> {
  const sectionLevel = inject(sectionLevelKey, null);

  return computed(() => `h${Math.min(4, (sectionLevel?.value ?? 1) + 1)}` as 'h2' | 'h3' | 'h4');
}
