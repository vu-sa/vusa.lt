import { Loader2 } from '@lucide/vue';

import preview from '#storybook/preview';

import LoadMoreButton from './LoadMoreButton.vue';

interface LoadMoreArgs {
  hasMore: boolean;
  loading: boolean;
  label?: string;
  voice: 'brand' | 'sentence';
}

/**
 * Shared button placed at the foot of incrementally loaded lists on both vusa.lt and Mano VU SA.
 * Pass a custom spinner in the `#spinner` slot; when `hasMore` is false the component renders nothing.
 */
const meta = preview.type<{ args: LoadMoreArgs }>().meta({
  title: 'Shared/Controls/Load more button',
  component: LoadMoreButton,
  argTypes: {
    hasMore: { control: 'boolean' },
    loading: { control: 'boolean' },
    label: { control: 'text' },
    voice: { control: 'inline-radio', options: ['brand', 'sentence'] },
  },
  args: {
    hasMore: true,
    loading: false,
    label: undefined,
    voice: 'brand',
  },
  parameters: { controls: { include: ['hasMore', 'loading', 'label', 'voice'] } },
  render: (args) => ({
    components: { Loader2, LoadMoreButton },
    setup: () => ({ args }),
    template: `
      <div class="bg-background p-6">
        <LoadMoreButton :has-more="args.hasMore" :loading="args.loading" :label="args.label" :voice="args.voice">
          <template #spinner>
            <Loader2 class="size-4 animate-spin" aria-hidden="true" />
          </template>
        </LoadMoreButton>
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const Loading = meta.story({
  args: { loading: true },
});

export const SentenceVoice = meta.story({
  args: {
    voice: 'sentence',
    label: 'Rodyti daugiau posėdžių',
  },
});
