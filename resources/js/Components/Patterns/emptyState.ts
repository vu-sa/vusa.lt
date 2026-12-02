import type { InjectionKey } from 'vue';

/** Set by a shell whose header already holds the one brand action, so an empty section does not add a second. */
export const QUIET_EMPTY_STATE_KEY: InjectionKey<boolean> = Symbol('quiet-empty-state');
