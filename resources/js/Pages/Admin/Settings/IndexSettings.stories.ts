import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';

import IndexSettings from './IndexSettings.vue';

/**
 * Platform administrators open this directory to reach each group of Mano VU SA and public site settings.
 * Open an individual settings page to change a specific configuration area.
 */
const meta = preview.meta({
  ...adminPage({ routeName: 'settings.index' }),
  title: 'Admin/Settings/Settings page',
  component: IndexSettings as Component,
  globals: { surface: 'admin' },
  args: { canManageKeys: true },
});

export default meta;

export const Default = meta.story();
export const Phone = meta.story({ ...phoneStory });
