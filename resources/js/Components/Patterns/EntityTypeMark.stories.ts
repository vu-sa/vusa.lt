import preview from '#storybook/preview';
import { entityTypeRegistry } from '@/Constants/entityTypes';

import EntityTypeMark from './EntityTypeMark.vue';

const entityTypes = Object.keys(entityTypeRegistry);

/**
 * Icon + categorical tint mark for every Mano VU SA entity type.
 * Use Controls on `Default` to inspect sizes and `iconOnly` mode, or browse the full `Registry`.
 */
const meta = preview.meta({
  title: 'Admin/Patterns/EntityTypeMark',
  component: EntityTypeMark,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  argTypes: {
    type: { control: 'select', options: entityTypes },
    size: { control: 'inline-radio', options: ['sm', 'md', 'lg', 'xl'] },
    iconOnly: { control: 'boolean' },
    label: { control: 'text' },
  },
  args: {
    type: 'meeting',
    size: 'sm',
    iconOnly: false,
  },
});

export default meta;

export const Default = meta.story();

export const Registry = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { EntityTypeMark },
    setup() {
      const definitions = Object.values(entityTypeRegistry);

      return { definitions };
    },
    template: `
      <div class="grid gap-x-8 gap-y-3 bg-background p-6 text-foreground sm:grid-cols-2 lg:grid-cols-3">
        <EntityTypeMark
          v-for="definition in definitions"
          :key="definition.type"
          :type="definition.type"
        />
      </div>
    `,
  }),
});
