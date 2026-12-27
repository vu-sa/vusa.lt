import type { InjectionKey, Ref } from 'vue';

export const previewNewTabKey: InjectionKey<Readonly<Ref<boolean>>> = Symbol('previewNewTab');
