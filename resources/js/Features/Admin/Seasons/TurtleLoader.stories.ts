import { onBeforeUnmount, onMounted, watch } from 'vue';

import preview from '#storybook/preview';

import bladeMarkup from '../../../../views/turtle-loader.blade.php?raw';

/** The loader is Blade (outside the Inertia root); drop Blade comments and inline fallback style. */
const markup = bladeMarkup.replace(/\{\{--[\s\S]*?--\}\}/g, '').replace(/<style>[\s\S]*?<\/style>/, '');

interface LoaderArgs {
  seasonal: boolean;
}

/** Seasonal page-load turtle mascot rendered outside the Inertia root (`turtle-loader.blade.php`). */
const meta = preview.type<{ args: LoaderArgs }>().meta({
  title: 'Admin/Seasons/Turtle loader',
  // Its state lives on <html>, which inline Docs previews share: the turtles came out hidden there.
  tags: ['seasonal', '!autodocs'],
  globals: { surface: 'admin' },
  args: { seasonal: true },
  argTypes: { seasonal: { control: 'boolean', description: 'In season: `data-season-loader` on <html>' } },
  render: args => ({
    setup() {
      onMounted(() => {
        document.documentElement.classList.add('nprogress-busy');
        document.documentElement.toggleAttribute('data-season-loader', args.seasonal);
      });
      watch(() => args.seasonal, (seasonal) => {
        document.documentElement.toggleAttribute('data-season-loader', seasonal);
      });
      onBeforeUnmount(() => {
        document.documentElement.classList.remove('nprogress-busy');
        document.documentElement.removeAttribute('data-season-loader');
      });
      return { markup };
    },
    template: `
      <div class="flex h-64 items-center justify-center bg-background">
        <div class="relative h-[65px] w-[112px] scale-400 [&_.turtle-loader]:static" v-html="markup" />
      </div>
    `,
  }),
});

export default meta;

export const Seasonal = meta.story();

export const SeasonalOnPublicPages = meta.story({
  globals: { surface: 'public' },
});

export const OutOfSeason = meta.story({
  args: { seasonal: false },
});
