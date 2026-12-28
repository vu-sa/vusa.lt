import preview from '#storybook/preview';

import DocsLink from './DocsLink.vue';

/** A way from a screen to the guide page about the same job. One per screen, beside the title or in an empty state. */
const meta = preview.meta({
  title: 'Admin UI/Foundations/Docs link',
  component: DocsLink,
  globals: { surface: 'admin' },
  args: { href: '/gidas/darbu-eigos/pareigu-perdavimas' },
});

export default meta;

export const Default = meta.story();
