import preview from '#storybook/preview';

import LastDutyMembers from './LastDutyMembers.vue';

const member = (id: string, name: string) => ({
  id,
  name,
  profile_photo_path: null,
  profile_photo_focal_point: null,
  end_date: '2024-11-04',
});

/**
 * Who held a duty last and until when, wherever a duty nobody holds now is listed.
 * For the people serving now, use the holders popover; for everyone who ever served, the past members list.
 */
const meta = preview.meta({
  title: 'Admin UI/Lists and tables/Last duty members',
  component: LastDutyMembers,
  globals: { surface: 'admin' },
  args: { members: [member('user-1', 'Rokas Urbonas')] },
});

export default meta;

export const Default = meta.story();

/** Four left on the same day: two are named. */
export const SeveralPeople = meta.story({
  args: {
    members: [
      member('user-1', 'Rokas Urbonas'),
      member('user-2', 'Ieva Petrauskaitė'),
      member('user-3', 'Jonas Kazlauskas'),
      member('user-4', 'Ona Onaitė'),
    ],
  },
});

/** In a narrow table cell. */
export const Stacked = meta.story({ tags: ['variant'], args: { stacked: true } });
