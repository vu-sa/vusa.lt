import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import LabelledUsersFact from '@/Components/Avatars/LabelledUsersFact.vue';
import PeopleContactList from '@/Components/Avatars/PeopleContactList.vue';
import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import UserPopover from '@/Components/Avatars/UserPopover.vue';
import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';

import { Avatar, AvatarFallback, AvatarImage, type AvatarSize } from '.';

const members = [
  {
    id: 'user-1',
    name: 'Ieva Petrauskaitė',
    email: 'ieva.petrauskaite@mif.stud.vu.lt',
    phone: '+370 612 34567',
    profile_photo_path: '/images/placeholders/foto1.jpg',
  },
  {
    id: 'user-2',
    name: 'Jonas Kazlauskas',
    email: 'jonas.kazlauskas@if.stud.vu.lt',
    phone: null,
    profile_photo_path: null,
  },
  {
    id: 'user-3',
    name: 'Miglė Jankauskaitė',
    email: 'migle.jankauskaite@fsf.stud.vu.lt',
    phone: null,
    profile_photo_path: null,
  },
  {
    id: 'user-4',
    name: 'Lukas Butkus',
    email: 'lukas.butkus@chgf.stud.vu.lt',
    phone: null,
    profile_photo_path: null,
  },
  {
    id: 'user-5',
    name: 'Gabija Žukauskienė',
    email: 'gabija.zukauskiene@mf.stud.vu.lt',
    phone: null,
    profile_photo_path: null,
  },
  {
    id: 'user-6',
    name: 'Matas Stankevičius',
    email: 'matas.stankevicius@tf.stud.vu.lt',
    phone: null,
    profile_photo_path: null,
  },
];

const sizes: AvatarSize[] = ['xxs', 'xs', 'sm', 'default', 'lg', 'xl'];

/**
 * Low-level avatar primitives and member avatar compositions (single avatars, stacked groups, record fact rows, contact lists and profile popovers).
 * Reach for UserAvatar or UsersAvatarGroup instead of assembling AvatarImage and AvatarFallback manually.
 */
const meta = preview.meta({
  title: 'Admin UI/Actions and status/Avatars',
  component: Avatar,
  subcomponents: {
    AvatarFallback,
    AvatarImage,
    LabelledUsersFact,
    PeopleContactList,
    UserAvatar,
    UserPopover,
    UsersAvatarGroup,
  },
  globals: { surface: 'admin' },
  decorators: [formStage()],
  parameters: { controls: { disable: true } },
});

export default meta;

export const Sizes = meta.story({
  render: () => ({
    components: { Avatar, AvatarFallback, AvatarImage, UserAvatar },
    setup: () => ({ sizes, photoUser: members[0]!, initialsUser: members[1]! }),
    template: `
      <div class="space-y-6 bg-background p-6 text-foreground">
        <div class="flex flex-wrap items-end gap-4">
          <div v-for="size in sizes" :key="\`photo-\${size}\`" class="flex flex-col items-center gap-2">
            <UserAvatar :user="photoUser" :size border />
            <span class="text-xs text-muted-foreground">{{ size }}</span>
          </div>
        </div>
        <div class="flex flex-wrap items-end gap-4">
          <div v-for="size in sizes" :key="\`initials-\${size}\`" class="flex flex-col items-center gap-2">
            <UserAvatar :user="initialsUser" :size />
            <span class="text-xs text-muted-foreground">{{ size }}</span>
          </div>
        </div>
      </div>
    `,
  }),
});

export const AvatarGroups = meta.story({
  render: () => ({
    components: { UsersAvatarGroup },
    setup: () => ({ members }),
    template: `
      <div class="space-y-6 bg-background p-6 text-foreground">
        <div class="space-y-1.5">
          <p class="text-xs text-muted-foreground">Statinė grupė</p>
          <UsersAvatarGroup :users="members" :max="4" size="sm" :clickable="false" />
        </div>
        <div class="space-y-1.5">
          <p class="text-xs text-muted-foreground">Išskleidžiama grupė</p>
          <UsersAvatarGroup :users="members" :max="4" size="sm" expandable popover-title="Atstovai" />
        </div>
      </div>
    `,
  }),
});

export const FactsAndContacts = meta.story({
  render: () => ({
    components: { LabelledUsersFact, PeopleContactList },
    setup: () => ({ members }),
    template: `
      <div class="max-w-md space-y-6 bg-background p-6 text-foreground">
        <div class="space-y-3">
          <LabelledUsersFact label="Atstovauja" popover-title="Atstovai" :users="members.slice(0, 1)" />
          <LabelledUsersFact label="Atstovauja" popover-title="Atstovai" :users="members" />
        </div>
        <PeopleContactList :people="members.slice(0, 2)" compact>
          <template #details="{ person }">
            <p class="text-xs text-muted-foreground">{{ person.email }}</p>
          </template>
        </PeopleContactList>
      </div>
    `,
  }),
});

export const UserCard = meta.story({
  parameters: {
    pageProps: {
      auth: {
        ...defaultPageProps().auth!,
        can: {
          ...defaultPageProps().auth!.can,
          index: { ...defaultPageProps().auth!.can.index, user: true },
        },
      },
    },
    apiRoutes: {
      'users.photo': {
        data: {
          image: null,
          current_duty: {
            name: 'Studentų atstovas',
            use_original_duty_name: false,
            institution: 'MIF taryba',
            pronouns: { lt: 'ji/jos', en: 'she/her' },
          },
          current_duties_count: 3,
        },
      },
    },
  },
  render: () => ({
    components: { UserPopover },
    setup: () => ({ user: members[0]! }),
    template: `
      <div class="bg-background p-8 text-foreground">
        <UserPopover :user pressable />
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(within(canvasElement).getByRole('button', { name: /Ieva Petrauskaitė/ }));
    await waitFor(() => expect(screen.getByText('Studentų atstovė')).toBeVisible());
    expect(screen.getByText('+2')).toBeVisible();
    expect(screen.getByText('MIF taryba')).toBeVisible();
    expect(screen.getByText('ieva.petrauskaite@mif.stud.vu.lt')).toBeVisible();
    expect(screen.getByRole('link', { name: /Atidaryti narį/ })).toHaveAttribute(
      'href',
      expect.stringMatching(/users\.show/),
    );
  },
});
