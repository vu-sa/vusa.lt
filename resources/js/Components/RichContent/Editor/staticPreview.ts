import type { InjectionKey } from 'vue';

/** Provided by scaled previews, where a figure counting up from 0 reads as a wrong or missing number. */
export const STATIC_PREVIEW_KEY: InjectionKey<boolean> = Symbol('rc-static-preview');
