import { onBeforeUnmount, onMounted, watch } from 'vue';

import preview from '#storybook/preview';

import bladeMarkup from '../../../views/turtle-loader.blade.php?raw';

/** The loader is Blade (outside the Inertia root); drop Blade comments and inline fallback style. */
const markup = bladeMarkup
  .replace(/\{\{--[\s\S]*?--\}\}/g, '')
  .replace(/<style>[\s\S]*?<\/style>/, '');

interface LoaderArgs {
  seasonal: boolean;
  enlarged: boolean;
}

/** Page-load turtle, wearing a hat in season, rendered outside the Inertia root (`turtle-loader.blade.php`). */
const meta = preview.type<{ args: LoaderArgs }>().meta({
  title: 'Shared/Brand/Turtle loader',
  // Its state lives on <html>, which inline Docs previews share: the turtles came out hidden there.
  tags: ['!autodocs'],
  args: { seasonal: false, enlarged: true },
  argTypes: {
    seasonal: { control: 'boolean', description: 'In season: `data-season-loader` on <html>' },
    enlarged: { control: 'boolean' },
  },
  render: (args) => ({
    setup() {
      onMounted(() => {
        document.documentElement.classList.add('nprogress-busy');
        document.documentElement.toggleAttribute('data-season-loader', args.seasonal);
      });
      watch(
        () => args.seasonal,
        (seasonal) => {
          document.documentElement.toggleAttribute('data-season-loader', seasonal);
        },
      );
      onBeforeUnmount(() => {
        document.documentElement.classList.remove('nprogress-busy');
        document.documentElement.removeAttribute('data-season-loader');
      });
      return { args, markup };
    },
    template: `
      <div class="flex h-64 items-center justify-center bg-background">
        <div class="[&_.turtle-loader]:static" :class="{ 'scale-400': args.enlarged }" v-html="markup" />
      </div>
    `,
  }),
});

export default meta;

export const Default = meta.story();

export const ActualSize = meta.story({
  args: { enlarged: false },
});

export const Seasonal = meta.story({
  tags: ['seasonal'],
  args: { seasonal: true },
});
