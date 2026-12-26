import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';

import ShowAdministration from './ShowAdministration.vue';

/**
 * Full directory of every Mano VU SA workspace, section and tool the signed-in member may open, with live search.
 * Use the command palette for quick keyboard jumping across records and pages.
 */
const meta = preview.meta({
  ...adminPage({ routeName: 'administration' }),
  title: 'Admin/System/Administration',
  component: ShowAdministration as Component,
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({
  parameters: {
    pageProps: { adminNavigation: { workspaces: [] } },
  },
});
export const Phone = meta.story({ ...phoneStory });
