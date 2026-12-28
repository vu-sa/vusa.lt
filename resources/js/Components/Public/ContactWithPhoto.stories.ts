import { expect, screen, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { contact } from '@/mocks/publicDirectoryFixtures';
import { publicStage } from '@/mocks/publicPageStory';

import ContactWithPhoto from './ContactWithPhoto.vue';

interface Args {
  compact: boolean;
  showPhoto: boolean;
  showPronouns: boolean;
  showDetails: boolean;
}

const contactWithDetails = {
  ...contact,
  phone: '+370 000 00000',
  facebook_url: 'https://www.facebook.com/nora.melyne',
  duties: contact.duties.map((duty, index) =>
    index === 0
      ? {
          ...duty,
          description: '<p>Padeda suplanuoti atsiskaitymus ir rasti studijų informaciją.</p>',
          contact_tenant: 'VU SA MIF',
        }
      : duty,
  ),
};

/**
 * Use this contact block beside a person's duties on the public site when readers need direct contact details, with a portrait where available.
 */
const meta = preview.type<{ args: Args }>().meta({
  title: 'Public/Contacts/Contact',
  component: ContactWithPhoto as Component,
  globals: { surface: 'public' },
  decorators: [publicStage()],
  parameters: {
    controls: { include: ['compact', 'showPhoto', 'showPronouns'] },
    docs: { story: { inline: false, height: '480px' } },
  },
  argTypes: {
    compact: { control: 'boolean' },
    showPhoto: { control: 'boolean' },
    showPronouns: { control: 'boolean' },
  },
  args: { compact: false, showPhoto: true, showPronouns: true, showDetails: false },
  render: (args) => ({
    components: { ContactWithPhoto },
    setup: () => ({ args, contact, contactWithDetails }),
    template: `
      <div class="w-full max-w-sm border border-border">
        <ContactWithPhoto
          :contact="{
            ...(args.showDetails ? contactWithDetails : contact),
            profile_photo_path: args.showPhoto ? contact.profile_photo_path : null,
            profile_photo_media: args.showPhoto ? contact.profile_photo_media : null,
            show_pronouns: args.showPronouns,
          }"
          :duties="(args.showDetails ? contactWithDetails : contact).duties"
          :compact="args.compact"
        />
      </div>
    `,
  }),
});

export default meta;

export const WithPhoto = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: /^\+1/ }));
    await expect(
      await screen.findByRole('link', { name: 'pirmakursiai@example.test' }),
    ).toBeVisible();
    await userEvent.keyboard('{Escape}');
  },
});
export const CompactWithoutPhoto = meta.story({
  args: { compact: true, showPhoto: false, showPronouns: false },
});
export const ContactDetails = meta.story({ args: { showDetails: true } });
