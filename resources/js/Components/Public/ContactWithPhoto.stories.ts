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
}

const meta = preview.type<{ args: Args }>().meta({
  title: 'Public/Contacts/Contact',
  component: ContactWithPhoto as Component,
  globals: { surface: 'public' },
  decorators: [publicStage()],
  parameters: { controls: { include: ['compact', 'showPhoto', 'showPronouns'] }, docs: { story: { inline: false, height: '480px' } } },
  argTypes: {
    compact: { control: 'boolean' },
    showPhoto: { control: 'boolean' },
    showPronouns: { control: 'boolean' },
  },
  args: { compact: false, showPhoto: true, showPronouns: true },
  render: args => ({
    components: { ContactWithPhoto },
    setup: () => ({ args, contact }),
    template: `
      <div class="w-full max-w-sm border border-border">
        <ContactWithPhoto
          :contact="{
            ...contact,
            profile_photo_path: args.showPhoto ? contact.profile_photo_path : null,
            profile_photo_media: args.showPhoto ? contact.profile_photo_media : null,
            show_pronouns: args.showPronouns,
          }"
          :duties="contact.duties"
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
    await expect(await screen.findByRole('link', { name: 'pirmakursiai@example.test' })).toBeVisible();
    await userEvent.keyboard('{Escape}');
  },
});
export const CompactWithoutPhoto = meta.story({ args: { compact: true, showPhoto: false, showPronouns: false } });
