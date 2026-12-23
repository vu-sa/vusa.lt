import { computed } from 'vue';

import preview from '#storybook/preview';
import { withPageProps } from '@/mocks/withPageProps';

import BlockPreviewRenderer from './Editor/BlockPreviewRenderer.vue';
import { contentSamples } from './Types/samples';

const pageProps = {
  app: { locale: 'lt', subdomain: 'www', name: 'VU SA', url: 'http://www.vusa.test', path: 'lt' },
  auth: { user: null, can: {} },
  tenant: { alias: 'vusa', shortname: 'VU SA' },
  flash: {},
  errors: {},
};

const blockTypes = Object.keys(contentSamples);

function renderBlock(type: string, overrides: Record<string, unknown> = {}) {
  const sample = { ...contentSamples[type]!(), ...overrides };

  return {
    components: { BlockPreviewRenderer },
    setup() {
      const element = { id: 1, type, json_content: sample.json_content, options: sample.options ?? null };
      const { resolved } = sample;

      return { element, resolved };
    },
    template: `
      <div class="rc-canvas" style="--rc-measure: 44rem">
        <BlockPreviewRenderer :element="element" :resolved="resolved" />
      </div>
    `,
  };
}

/**
 * RichContent page blocks rendered through `BlockPreviewRenderer` using the same fixtures as the
 * admin block picker (`Types/samples.ts`). Use `Playground` to inspect any individual block type
 * via Controls, or `AllBlocks` to review every block in one scroll across both themes.
 */
const meta = preview.type<{ args: { blockType: string } }>().meta({
  title: 'Public/Blocks/Catalog',
  component: BlockPreviewRenderer,
  globals: { surface: 'public' },
  decorators: [withPageProps(pageProps)],
  argTypes: {
    blockType: { control: 'select', options: blockTypes, description: 'RichContent block type from Types/samples.ts' },
  },
  args: {
    element: { id: 1, type: 'hero-carousel', json_content: [], options: null } as never,
    blockType: 'hero-carousel',
  },
});

export default meta;

/** Pick any block type from the Controls panel to inspect it in isolation. */
export const Playground = meta.story({
  parameters: { controls: { include: ['blockType'] } },
  render: args => ({
    components: { BlockPreviewRenderer },
    setup() {
      const resolvedSample = computed(() => {
        const sample = contentSamples[args.blockType]!();

        return {
          element: { id: 1, type: args.blockType, json_content: sample.json_content, options: sample.options ?? null },
          resolved: sample.resolved,
        };
      });

      return { resolvedSample };
    },
    template: `
      <div class="rc-canvas" style="--rc-measure: 44rem">
        <BlockPreviewRenderer :element="resolvedSample.element" :resolved="resolvedSample.resolved" />
      </div>
    `,
  }),
});

/** Single-slide hero carousel drops carousel chrome and renders as a static band. */
export const HeroCarouselSingleSlide = meta.story({
  render: () => renderBlock('hero-carousel', (() => {
    const sample = contentSamples['hero-carousel']!();
    return {
      ...sample,
      json_content: [sample.json_content[0]!],
    };
  })()),
});

/** Scannable `list` style event rows: ruled date block, title, and metadata on one line. */
export const EventListRows = meta.story({
  render: () => renderBlock('event-list', (() => {
    const sample = contentSamples['event-list']!();
    const resolved = sample.resolved as { groups: { items: unknown[] }[]; items: unknown[]; meta: Record<string, unknown> };

    return {
      options: { ...sample.options, style: 'list' },
      resolved: { ...resolved, groups: [], items: resolved.groups.flatMap(g => g.items), meta: { ...resolved.meta, style: 'list' } },
    };
  })()),
});

export const EventListCards = meta.story({
  render: () => renderBlock('event-list'),
});

/** Panelled `content-grid` with 1px hairline dividers instead of boxed cards. */
export const ContentGridWithDividers = meta.story({
  render: () => renderBlock('content-grid', (() => {
    const sample = contentSamples['content-grid']!();

    return { options: { ...sample.options, dividers: true, padding: 'none' } };
  })()),
});

/** Every RichContent block in one scroll — catches visual drift across neighbours. */
export const AllBlocks = meta.story({
  render: () => ({
    components: { BlockPreviewRenderer },
    setup() {
      const blocks = blockTypes.map((type, index) => {
        const sample = contentSamples[type]!();

        return {
          key: `${type}-${index}`,
          label: type,
          element: { id: index + 1, type, json_content: sample.json_content, options: sample.options ?? null },
          resolved: sample.resolved,
        };
      });

      return { blocks };
    },
    template: `
      <div class="flex flex-col gap-16">
        <section v-for="block in blocks" :key="block.key">
          <p class="u-eyebrow mb-3">{{ block.label }}</p>
          <div class="rc-canvas border-t border-border pt-6" style="--rc-measure: 44rem">
            <BlockPreviewRenderer :element="block.element" :resolved="block.resolved" />
          </div>
        </section>
      </div>
    `,
  }),
});
