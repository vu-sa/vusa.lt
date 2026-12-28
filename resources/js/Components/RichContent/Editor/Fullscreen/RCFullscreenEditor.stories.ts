import { useManualRefHistory } from '@vueuse/core';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { reactive, ref, watch, type Component } from 'vue';

import preview from '#storybook/preview';
import { content, longContent } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { trans } from '@/mocks/i18n';
import { OverlayTrigger, inDocsFrame, openOverlay } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import RCFullscreenEditor from './RCFullscreenEditor.vue';

const documents = {
  Empty: [],
  'One block': content.parts,
  'Many blocks': longContent.parts,
  'Recovered draft': [
    ...content.parts,
    { key: 'recovered-block', type: 'text-box', json_content: {}, options: null },
  ],
};

/** The page as readers see it, edited in place. It opens from the content list of a news item or page. */
const meta = preview.type<{ args: { document: keyof typeof documents } }>().meta({
  ...sheetForm(),
  title: 'Admin UI/Text editors/Full-screen editor',
  component: RCFullscreenEditor as Component,
  globals: { surface: 'admin' },
  parameters: {
    a11y: { test: 'error' },
    controls: { include: ['document'] },
    docs: { story: { inline: false, height: '720px' } },
  },
  argTypes: { document: { control: 'inline-radio', options: Object.keys(documents) } },
  args: { document: 'Many blocks' },
  render: (args) => ({
    components: { OverlayTrigger, RCFullscreenEditor },
    setup() {
      const contents = ref<unknown[]>([]);
      const { commit, undo, redo, canUndo, canRedo, clear } = useManualRefHistory(contents, {
        clone: true,
      });
      const history = reactive({ commit, undo, redo, canUndo, canRedo });
      const load = () => {
        contents.value = structuredClone(documents[args.document]);
        commit();
        clear();
      };
      watch(() => args.document, load);

      return { contents, history, load };
    },
    template: `
      <OverlayTrigger label="Redaguoti turinį" v-slot="{ open, setOpen }" @click.capture="load">
        <RCFullscreenEditor v-if="open" v-model:contents="contents" :tenant-id="1" :history @close="setOpen(false)" />
      </OverlayTrigger>`,
  }),
  play: openOverlay,
});

export default meta;

export const ManyBlocks = meta.story();

export const Empty = meta.story({ args: { document: 'Empty' } });

export const Phone = meta.story({ ...phoneStory });

export const RecoveredDraft = meta.story({
  tags: ['variant'],
  args: { document: 'Recovered draft' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    await openOverlay({ canvasElement });
    const message = trans('forms.validation.content.retired_block');
    const warning = await screen.findByText(message);
    const block = warning.closest<HTMLElement>('[data-rc-block-key]')!;
    await userEvent.click(within(block).getByTitle(trans('rich-content.block_settings')));
    await userEvent.click(await screen.findByTitle(trans('rich-content.delete_block')));
    await waitFor(() => expect(screen.queryByText(message)).not.toBeInTheDocument());
  },
});
