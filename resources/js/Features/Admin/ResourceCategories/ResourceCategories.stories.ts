import { ref } from 'vue';

import preview from '#storybook/preview';

import ResourceCategorySheetForm from './ResourceCategorySheetForm.vue';

/** Slide-over sheet form for creating and editing reservation resource categories. */
const meta = preview.meta({
  title: 'Admin/Forms/ResourceCategories',
  component: ResourceCategorySheetForm,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  args: {
    open: true,
    category: null,
  },
  render: args => ({
    components: { ResourceCategorySheetForm },
    setup() {
      const open = ref(args.open);

      return { args, open };
    },
    template: '<ResourceCategorySheetForm v-model:open="open" :category="args.category" />',
  }),
});

export default meta;

export const Create = meta.story();

export const Edit = meta.story({
  args: {
    category: {
      id: 4,
      name: { lt: 'Projektoriai', en: 'Projectors' },
      description: { lt: 'Projektoriai renginiams ir paskaitoms.', en: 'Projectors for events and lectures.' },
      icon: 'video-24-regular',
    },
  },
});
