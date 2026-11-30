import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { onBeforeUnmount, onMounted } from 'vue';

import bladeMarkup from '../../../../views/turtle-loader.blade.php?raw';

/** The loader is Blade (it lives outside the Inertia root); drop the Blade comments and the inline fallback style. */
const markup = bladeMarkup.replace(/\{\{--[\s\S]*?--\}\}/g, '').replace(/<style>[\s\S]*?<\/style>/, '');

interface LoaderArgs { seasonal: boolean }

const meta: Meta<LoaderArgs> = {
  title: 'Seasons/Turtle loader',
  globals: { surface: 'admin' },
  args: { seasonal: true },
  argTypes: { seasonal: { control: 'boolean', description: 'In season: `data-season-loader` on <html>' } },
  render: args => ({
    setup() {
      // The real signals: Inertia's busy class, and the server's seasonal attribute.
      onMounted(() => {
        document.documentElement.classList.add('nprogress-busy');
        document.documentElement.toggleAttribute('data-season-loader', args.seasonal);
      });
      onBeforeUnmount(() => {
        document.documentElement.classList.remove('nprogress-busy');
        document.documentElement.removeAttribute('data-season-loader');
      });
      return { markup };
    },
    // Shown four times larger in the middle of the canvas; on a page it walks in the top-right corner.
    template: `
      <div class="flex h-64 items-center justify-center bg-background">
        <div class="relative h-[65px] w-[112px] scale-400 [&_.turtle-loader]:static" v-html="markup" />
      </div>
    `,
  }),
};

export default meta;
type Story = StoryObj<LoaderArgs>;

export const Seasonal: Story = {};
export const SeasonalDark: Story = { globals: { surface: 'admin', theme: 'dark' } };
export const SeasonalOnPublicPages: Story = { globals: { surface: 'public' } };
export const OutOfSeason: Story = { args: { seasonal: false } };
