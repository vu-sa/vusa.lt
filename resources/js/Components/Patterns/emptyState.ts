import type { InjectionKey, Ref } from 'vue';

/** Set by a shell whose header already holds the one brand action, so an empty section does not add a second. */
export const QUIET_EMPTY_STATE_KEY: InjectionKey<Readonly<Ref<boolean>>> =
  Symbol('quiet-empty-state');

/** Set by a page whose list stands right under its h1, so an empty list does not skip a heading level. */
export const EMPTY_STATE_HEADING_KEY: InjectionKey<'h2' | 'h3'> = Symbol('empty-state-heading');
