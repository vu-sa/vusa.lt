import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { commentHtml } from '@/mocks/editorFixtures';
import { people } from '@/mocks/formFixtures';
import { formStage } from '@/mocks/formStory';

import CommentComposer from './CommentComposer.vue';

/** Comments on records: @ mentions a person, and the text tools appear above the text once it is focused. */
const meta = preview.meta({
  title: 'Admin UI/Text editors/Comment',
  component: CommentComposer,
  globals: { surface: 'admin' },
  decorators: [formStage(), () => ({ template: '<div class="max-w-2xl p-6"><story /></div>' })],
  argTypes: {
    placeholder: { control: 'text' },
    submitLabel: { control: 'text' },
    submitting: { control: 'boolean' },
    collapsible: { control: 'boolean' },
    images: { control: 'boolean' },
    showCancel: { control: 'boolean' },
  },
  args: {
    mentionables: people,
    placeholder: '',
    submitLabel: '',
    submitting: false,
    collapsible: false,
    images: false,
    showCancel: false,
  },
  parameters: {
    controls: {
      include: ['placeholder', 'submitLabel', 'submitting', 'collapsible', 'images', 'showCancel'],
    },
  },
});

export default meta;

export const Default = meta.story();

/** The panel's main composer: one line until it is focused. */
export const Resting = meta.story({
  args: { collapsible: true, modes: ['comment', 'topic', 'poll'], images: true },
});

export const Editing = meta.story({
  args: { content: commentHtml, showCancel: true, quietMentions: true, submitLabel: 'Išsaugoti' },
});

export const WithAvatar = Resting.extend({
  render: (args) => ({
    components: { CommentComposer, UserAvatar },
    setup: () => ({ args, author: people[0] }),
    template: `
      <div class="flex items-start gap-3">
        <div class="mt-1.75 hidden shrink-0 sm:block">
          <UserAvatar :user="author" :size="32" />
        </div>
        <CommentComposer v-bind="args" class="min-w-0 flex-1" />
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByLabelText('Komentaras'));
    await expect(canvas.getByTestId('comment-submit')).toBeVisible();
  },
});
