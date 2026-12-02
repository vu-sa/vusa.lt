import preview from '#storybook/preview';

import RuledGrid from './RuledGrid.vue';

/**
 * Hairline-divided grid shared by both surfaces. Switch Surface in the toolbar to compare
 * sharp public edges against softly cornered admin contexts.
 */
const meta = preview.meta({
  title: 'Shared/Brand/RuledGrid',
  component: RuledGrid,
  parameters: { a11y: { test: 'error' } },
  argTypes: {
    align: { control: 'inline-radio', options: ['start', 'center'] },
    topRule: { control: 'inline-radio', options: ['none', 'cells', 'full'] },
  },
  args: {
    columns: { base: 2, sm: 3, lg: 5 },
    align: 'center',
    topRule: 'full',
  },
});

export default meta;

const renderCells = (count: number) => (args: Record<string, unknown>) => ({
  components: { RuledGrid },
  setup: () => ({ args, cells: Array.from({ length: count }, (_, index) => index + 1) }),
  template: '<RuledGrid v-bind="args"><div v-for="cell in cells" :key="cell" class="p-5">Cell {{ cell }}</div></RuledGrid>',
});

export const FullRows = meta.story({
  render: renderCells(10),
});

export const PartialLastRow = meta.story({
  render: renderCells(7),
});

export const ContentWidthTopRule = meta.story({
  args: { columns: { base: 2 }, align: 'start', topRule: 'cells' },
  render: renderCells(3),
});

export const RecordFacts = meta.story({
  args: { columns: { base: 1, sm: 2, lg: 3, xl: 5 }, align: 'start', topRule: 'none' },
  globals: { surface: 'admin' },
  render: renderCells(5),
});
