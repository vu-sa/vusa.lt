import type { ComputedRef, InjectionKey } from 'vue';

/** Set by the panel when the discussion can only be read, so every comment drops its actions. */
export const DISCUSSION_READ_ONLY: InjectionKey<ComputedRef<boolean>> =
  Symbol('discussion read only');
