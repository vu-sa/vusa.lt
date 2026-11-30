import { inject, provide, type InjectionKey } from 'vue';

/** Set by an overlapping avatar stack: a corner badge on each would pile up into noise. */
const AVATAR_STACK_KEY: InjectionKey<true> = Symbol('avatar-stack');

export const provideAvatarStack = () => provide(AVATAR_STACK_KEY, true);

export const useInAvatarStack = () => inject(AVATAR_STACK_KEY, false);
