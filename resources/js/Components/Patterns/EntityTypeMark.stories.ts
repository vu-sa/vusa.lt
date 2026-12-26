import preview from '#storybook/preview';
import { entityTypeRegistry } from '@/Constants/entityTypes';

import EntityTypeMark from './EntityTypeMark.vue';

const entityTypes = Object.keys(entityTypeRegistry);

/**
 * Use the icon and category tint to show what kind of record a title, row or search result refers to.
 * Use StatusBadge to show its current state.
 */
const meta = preview.meta({
  title: 'Admin UI/Foundations/Entity type mark',
  component: EntityTypeMark,
  globals: { surface: 'admin' },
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
