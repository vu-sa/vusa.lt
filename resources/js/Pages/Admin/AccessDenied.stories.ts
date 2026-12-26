import type { Component } from 'vue';

import preview from '#storybook/preview';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';

import AccessDenied from './AccessDenied.vue';

/**
 * Direct 403 error page inside Mano VU SA explaining which permission is missing and where to ask for access.
 * Inertia navigation denials redirect back with an error toast instead of rendering this page.
 */
const meta = preview.meta({
  ...adminPage(),
  title: 'Admin/System/Access denied',
  component: AccessDenied as Component,
  globals: { surface: 'admin' },
  args: {
    permission: 'meetings.update.padalinys',
    action: 'Redaguoti',
    resource: 'Posėdžiai',
    message: null,
  },
});

export default meta;

export const Default = meta.story();

export const CustomMessage = meta.story({
  args: {
    permission: null,
    action: null,
    resource: null,
    message: 'Šią nustatymų skiltį gali pasiekti tik sistemos administratoriai.',
  },
});

export const Phone = meta.story({ ...phoneStory });
