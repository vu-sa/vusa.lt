import { expect, userEvent, within } from 'storybook/test';
import { computed, onBeforeUnmount } from 'vue';

import preview from '#storybook/preview';
import { trans } from '@/mocks/i18n';
import { inDocsFrame } from '@/mocks/overlayStory';
import { stubHttpFailure } from '@/mocks/publicContentFixtures';
import { withPageProps } from '@/mocks/withPageProps';

import BlockPreviewRenderer from './Editor/BlockPreviewRenderer.vue';
import { resolveBands } from './bandLayout';
import { contentSamples } from './Types/samples';

const pageProps = {
  app: { subdomain: 'www', name: 'VU SA', url: 'http://www.vusa.test', path: 'lt' },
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

type BlockProps = Omit<InstanceType<typeof BlockPreviewRenderer>['$props'], 'element'>;

/**
 * RichContent page blocks rendered through `BlockPreviewRenderer` using the same fixtures as the
 * admin block picker (`Types/samples.ts`). Use `Playground` to inspect any individual block type
 * via Controls, or `AllBlocks` to review every block in one scroll across both themes.
 */
const meta = preview.type<{ args: { blockType: string } }>().meta({
  title: 'Public/Blocks/Catalog',
  component: BlockPreviewRenderer as new () => { $props: BlockProps },
  globals: { surface: 'public' },
  decorators: [withPageProps(pageProps)],
  argTypes: {
    blockType: { control: 'select', options: blockTypes, description: 'RichContent block type from Types/samples.ts' },
  },
  args: {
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
  parameters: { controls: { disable: true, include: [] } },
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
  parameters: { controls: { disable: true, include: [] } },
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
  parameters: { controls: { disable: true, include: [] } },
  render: () => renderBlock('event-list', (() => {
    const sample = contentSamples['event-list']!();
    const resolved = sample.resolved as { groups: { items: unknown[] }[]; items: unknown[] };

    return {
      options: { ...sample.options, groupBy: 'none' },
      resolved: { ...resolved, groups: [], items: resolved.groups.flatMap(group => group.items) },
    };
  })()),
});

export const EventListEmpty = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => renderBlock('event-list', {
    resolved: { type: 'event-list', groups: [], items: [], meta: { total: 0, truncated: false, style: 'cards' } },
  }),
});

export const InstitutionListEmpty = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => renderBlock('institution-list', {
    resolved: { type: 'institution-list', items: [], meta: { total: 0 } },
  }),
});

export const InstitutionListUnresolved = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => renderBlock('institution-list', { resolved: undefined }),
});

/** The form's own title above its fields, off unless the author turns it on. */
export const FormWithTitle = meta.story({
  tags: ['variant'],
  parameters: { controls: { disable: true, include: [] } },
  render: () => renderBlock('form', { options: { formId: 'sample', showTitle: true } }),
});

/** An embedded form past its closing time shows its message instead of the fields. */
export const FormClosed = meta.story({
  tags: ['variant'],
  parameters: { controls: { disable: true, include: [] } },
  render: () => renderBlock('form', {
    resolved: { type: 'form', status: 'closed', form: { name: 'Pasiūlyk idėją', closed_message: 'Ačiū už idėjas! Rezultatus skelbsime sausį.' } },
  }),
});

/** Already-submitted text box read from visitor storage after mount. */
export const TextBoxSubmitted = meta.story({
  parameters: {
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '240px' } },
  },
  render: () => ({
    components: { BlockPreviewRenderer },
    setup() {
      const sample = contentSamples['text-box']!();
      const storageKey = 'text_box_submitted_901';
      localStorage.setItem(storageKey, '1');
      onBeforeUnmount(() => {
        localStorage.removeItem(storageKey);
      });

      const element = { id: 901, type: 'text-box', json_content: sample.json_content, options: sample.options ?? null };

      return { element };
    },
    template: `
      <div class="rc-canvas" style="--rc-measure: 44rem">
        <BlockPreviewRenderer :element="element" />
      </div>
    `,
  }),
});

/** Failed text box submission showing the error copy returned on an HTTP exception. */
export const TextBoxFailed = meta.story({
  parameters: {
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '320px' } },
  },
  render: () => ({
    components: { BlockPreviewRenderer },
    setup() {
      const sample = contentSamples['text-box']!();
      localStorage.removeItem('text_box_submitted_902');
      const restoreHttp = stubHttpFailure();
      onBeforeUnmount(() => {
        restoreHttp();
      });

      const element = { id: 902, type: 'text-box', json_content: sample.json_content, options: sample.options ?? null };

      return { element };
    },
    template: `
      <div class="rc-canvas" style="--rc-measure: 44rem">
        <BlockPreviewRenderer :element="element" />
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.type(await canvas.findByPlaceholderText('Įrašyk savo pasiūlymą...'), 'Siūlau pratęsti skaityklos darbo laiką per sesiją.');
    await userEvent.click(await canvas.findByRole('button', { name: 'Pateikti' }));
    await expect(await canvas.findByText('Atsakymo pateikti nepavyko. Bandyk dar kartą.')).toBeVisible();
  },
});

/** Text box with no placeholder falls back to its localized accessible label. */
export const TextBoxWithoutPlaceholder = meta.story({
  parameters: {
    controls: { disable: true, include: [] },
    docs: { story: { inline: false, height: '280px' } },
  },
  render: () => ({
    components: { BlockPreviewRenderer },
    setup() {
      const sample = contentSamples['text-box']!();
      localStorage.removeItem('text_box_submitted_903');
      const options = Object.fromEntries(Object.entries(sample.options ?? {}).filter(([key]) => key !== 'placeholder'));
      const element = { id: 903, type: 'text-box', json_content: sample.json_content, options };

      return { element };
    },
    template: `
      <div class="rc-canvas" style="--rc-measure: 44rem">
        <BlockPreviewRenderer :element="element" />
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const textbox = await within(canvasElement).findByRole('textbox', { name: trans('rich-content.text_box_label') });
    await expect(textbox).toBeVisible();
    await expect(textbox).toHaveAttribute('placeholder', '');
  },
});

/** Panelled `content-grid` with 1px hairline dividers instead of boxed cards. */
export const ContentGridWithDividers = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => renderBlock('content-grid', (() => {
    const sample = contentSamples['content-grid']!();

    return { options: { ...sample.options, dividers: true } };
  })()),
});

/** Every RichContent block in one scroll — catches visual drift across neighbours. */
export const AllBlocks = meta.story({
  parameters: { controls: { disable: true, include: [] } },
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

      const bands = resolveBands(blocks.map(block => block.element));

      return { blocks, bands };
    },
    template: `
      <div class="flex flex-col gap-16">
        <section v-for="block in blocks" :key="block.key">
          <p class="u-eyebrow mb-3">{{ block.label }}</p>
          <div class="rc-canvas border-t border-border pt-6" style="--rc-measure: 44rem">
            <BlockPreviewRenderer :element="block.element" :resolved="block.resolved" :band="bands.get(block.element)" />
          </div>
        </section>
      </div>
    `,
  }),
});
