import preview from '#storybook/preview';

import CollectionSkeleton from './Skeletons/CollectionSkeleton.vue';
import FormSkeleton from './Skeletons/FormSkeleton.vue';
import RecordSkeleton from './Skeletons/RecordSkeleton.vue';
import SectionCardSkeleton from './Skeletons/SectionCardSkeleton.vue';

/** Content-shaped loading skeletons for collections, record pages, forms, and section panels. */
const meta = preview.meta({
  title: 'Admin/Patterns/Skeletons',
  component: CollectionSkeleton,
  subcomponents: { RecordSkeleton, FormSkeleton, SectionCardSkeleton },
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  decorators: [() => ({ template: '<div class="mx-auto max-w-4xl bg-background p-6 text-foreground"><story /></div>' })],
  argTypes: {
    viewMode: { control: 'inline-radio', options: ['rows', 'table'] },
    rows: { control: { type: 'range', min: 1, max: 10, step: 1 } },
  },
  args: {
    viewMode: 'rows',
    rows: 5,
  },
});

export default meta;

export const CollectionRows = meta.story();

export const CollectionTable = meta.story({
  args: { viewMode: 'table', rows: 5 },
});

export const RecordPage = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { RecordSkeleton },
    template: '<RecordSkeleton />',
  }),
});

export const FormPage = meta.type<{ args: { fields: number } }>().story({
  argTypes: { fields: { control: { type: 'range', min: 1, max: 8, step: 1 } } },
  args: { fields: 4 },
  parameters: { controls: { include: ['fields'] } },
  render: args => ({
    components: { FormSkeleton },
    setup: () => ({ args }),
    template: '<FormSkeleton :fields="args.fields" />',
  }),
});

export const SectionCardPanel = meta.type<{ args: { items: number } }>().story({
  argTypes: { items: { control: { type: 'range', min: 1, max: 6, step: 1 } } },
  args: { items: 3 },
  parameters: { controls: { include: ['items'] } },
  render: args => ({
    components: { SectionCardSkeleton },
    setup: () => ({ args }),
    template: '<div class="max-w-2xl"><SectionCardSkeleton :items="args.items" /></div>',
  }),
});
