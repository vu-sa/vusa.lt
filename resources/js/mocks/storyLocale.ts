import { ref } from 'vue';

export type StoryLocale = 'lt' | 'en';

/** The language stories render in; Storybook's Language toolbar sets it, Vitest leaves it Lithuanian. */
export const storyLocale = ref<StoryLocale>('lt');

export const otherStoryLocale = (): StoryLocale => (storyLocale.value === 'lt' ? 'en' : 'lt');
