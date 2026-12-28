import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  alternatingBandParts,
  publishedCompositionParts,
  publishedCompositionResolved,
  sectionWidthParts,
} from '@/mocks/publicContentFixtures';
import { publicStage } from '@/mocks/publicPageStory';

import SectionDisplay from './RCSection/SectionDisplay.vue';
import RichContentBlock from './RichContentBlock.vue';
import RichContentParser from './RichContentParser.vue';

/**
 * Production composition pipeline: `section` markers wrapping children, automatic band alternation,
 * mixed canvas widths (`prose`/`content`/`wide`/`full`), saved HTML and server-resolved blocks.
 */
const meta = preview.meta({
  title: 'Public/Blocks/Published composition',
  component: RichContentParser,
  subcomponents: { RichContentBlock, SectionDisplay },
  globals: { surface: 'public' },
  decorators: [publicStage()],
  parameters: {
    layout: 'fullscreen',
    desktopFrame: true,
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '720px' } },
  },
  args: {
    content: publishedCompositionParts as never,
    resolved: publishedCompositionResolved,
    html: true,
  },
  render: (args) => ({
    components: { RichContentParser },
    setup: () => ({ args }),
    template: `
      <div class="rc-canvas overflow-x-clip" style="--rc-measure: 44rem">
        <RichContentParser :content="args.content" :resolved="args.resolved" :html="args.html" />
      </div>
    `,
  }),
});

export default meta;

export const FullComposition = meta.story();

/** Wrapping `section` marker containing `prose` saved HTML, `content` card and `wide` image grid. */
export const SectionsAndWidths = meta.story({
  args: {
    content: sectionWidthParts as never,
    resolved: {},
  },
});

/** Automatic band alternation (`canvas` → `tint` → `canvas`), unaffected by an intervening `plain` block. */
export const AlternatingBands = meta.story({
  args: {
    content: alternatingBandParts as never,
    resolved: {},
  },
});

export const Phone = meta.story({ ...phoneStory });
