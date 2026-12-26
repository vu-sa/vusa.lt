import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { publicPage } from '@/mocks/publicPageStory';

import NotFound from './NotFound.vue';

/**
 * Fallback 404 page shown when a visitor reaches an unavailable Inertia page on vusa.lt.
 * Use AccessDenied for authenticated 403 permission errors inside Mano VU SA.
 */
const meta = preview.meta({
  ...publicPage({ component: 'NotFound', path: 'lt/nerasta', otherLangURL: '/en/not-found' }),
  title: 'Public/Pages/Not found',
  component: NotFound as Component,
  globals: { surface: 'public' },
});

export default meta;

export const Default = meta.story();
export const Phone = meta.story({ ...phoneStory });
