import { expect, userEvent, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { personPhotoRoutes, personPhotos } from '@/mocks/personPhotoFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import type { ImageData } from '@/Types/media';

import PersonPhotoField from './PersonPhotoField.vue';

/** One photo of a person: an upload, or one of the photos they already have. */
const meta = preview.meta({
  title: 'Admin UI/Form fields/Person photo field',
  component: PersonPhotoField,
  decorators: [formStage({ apiRoutes: personPhotoRoutes })],
  globals: { surface: 'admin' },
  args: { userId: 'user-1', image: personPhotos[0] },
  render: (args) => ({
    components: { PersonPhotoField },
    setup: () => ({ args, image: ref<ImageData | null>(args.image ?? null) }),
    template:
      '<div class="max-w-sm p-4"><PersonPhotoField v-model:image="image" :user-id="args.userId" /></div>',
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { image: null } });

export const Choosing = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const toggle = await canvas.findByRole('button', { name: 'Pasirinkti iš nuotraukų' });
    await userEvent.click(toggle);
    const choices = canvas.getAllByRole('button', { name: /^Pasirinkti nuotrauką/ });
    await expect(choices).toHaveLength(2);

    await userEvent.click(choices[1]!);
    await expect(toggle.isConnected).toBe(false);
    await expect(canvasElement.querySelector('img')).toHaveAttribute('src', personPhotos[2]!.url);
    await userEvent.click(await canvas.findByRole('button', { name: 'Pasirinkti iš nuotraukų' }));
  },
});

export const Phone = Choosing.extend({ ...phoneStory });
