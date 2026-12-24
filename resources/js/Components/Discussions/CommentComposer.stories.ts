import preview from '#storybook/preview';
import { people } from '@/mocks/formFixtures';
import { formStage } from '@/mocks/formStory';

import CommentComposer from './CommentComposer.vue';

/** Comments on records: @ mentions a person, and formatting opens on request. */
const meta = preview.meta({
  title: 'Admin/Text editors/Comment',
  component: CommentComposer,
  globals: { surface: 'admin' },
  decorators: [formStage(), () => ({ template: '<div class="max-w-2xl p-6"><story /></div>' })],
  args: { mentionables: people },
});

export default meta;

export const Default = meta.story();

/** The panel's main composer: one line until it is focused. */
export const Resting = meta.story({ args: { collapsible: true, modes: ['comment', 'topic', 'poll'], images: true } });

export const Editing = meta.story({
  args: { content: '<p>Siūlau klausimą <strong>atidėti</strong> iki kito posėdžio.</p>', showCancel: true, quietMentions: true, submitLabel: 'Išsaugoti' },
});
