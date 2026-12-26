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
