import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { spyOn } from 'storybook/test';
import { computed, defineComponent, h, onBeforeUnmount, type Component } from 'vue';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { ADVENT_ANCHORS } from '@/Features/Admin/Seasons';
import { usePage } from '@/mocks/inertia.storybook';

export interface RecordStoryArgs {
  /** The Advent winter sky the admin shell puts behind every page. */
  winter: boolean;
  snowfall: 0 | 1 | 2 | 3;
  cloudCover: number;
  /** What the viewer may do: an editor gets the action bar, a reader only the record. */
  access: 'editor' | 'reader';
  /** Swaps in a title that runs past its three-line clamp. */
  longTitle: boolean;
  highContrast: boolean;
  state: string;
}

export type RecordStory = StoryObj<RecordStoryArgs>;

const LONG_TITLE = 'Vilniaus universiteto Matematikos ir informatikos fakulteto bei Filosofijos fakulteto tarpkryptinių studijų programų komiteto posėdžio klausimas dėl studijų tvarkos aprašo pakeitimų ir naujų pasirenkamųjų dalykų tvirtinimo kitiems mokslo metams';

const defaults = usePage();

/** Panels fetch on their own (comments, files); an empty answer keeps a story free of error states. */
const emptyResponse = () => Promise.resolve(new Response(
  JSON.stringify({
    success: true,
    data: [],
    meta: { capabilities: { layout: 'comments', topics: false, polls: true, images: false }, me: { duties: [], default_dutiable_id: null } },
  }),
  { status: 200, headers: { 'Content-Type': 'application/json' } },
));

const Stage = defineComponent({
  props: { winter: Boolean, snowfall: { type: Number, default: 0 }, cloudCover: { type: Number, default: 60 }, highContrast: Boolean },
  setup(props, { slots }) {
    usePage.mockImplementation(() => ({
      ...defaults,
      url: '/mano',
      props: { ...defaults.props, season: props.winter ? { key: 'advent', year: 2026, treeLocked: false } : null },
    }));

    const root = document.documentElement;
    root.classList.toggle('a11y-contrast', props.highContrast);
    const fetchSpy = spyOn(window, 'fetch').mockImplementation(emptyResponse);
    createUIPreferencesProvider();
    localStorage.removeItem('show-meeting-tab');

    onBeforeUnmount(() => {
      root.classList.remove('a11y-contrast');
      fetchSpy.mockRestore();
      usePage.mockImplementation(() => defaults);
    });

    // The shell's stacking context and page measure, so the sky sits behind the record as in the app.
    return () => h('div', { class: 'relative isolate min-h-screen bg-background text-foreground' }, [
      props.winter
        ? h(ADVENT_ANCHORS['winter-sky'], {
            preview: {
              city: 'vilnius', snow: props.snowfall as RecordStoryArgs['snowfall'], condition: props.snowfall > 0 ? 'snow' : 'cloudy',
              cloudCover: props.cloudCover, wind: 4, isDay: true, temperature: -4,
            },
          })
        : null,
      h('div', { class: 'relative mx-auto w-full max-w-7xl px-4 pt-4 pb-24 sm:px-6 md:pt-6 lg:px-8' }, slots.default?.()),
    ]);
  },
});

interface RecordStoryOptions {
  /** The record's states, offered as a control: `{ value: label }`. */
  states?: Record<string, string>;
  props: (args: RecordStoryArgs, title: (short: string) => string) => Record<string, unknown>;
}

/** Shared meta for a record page. The story file spells out `title` itself, as Storybook indexes it statically. */
export function recordPageMeta(page: Component, { states, props }: RecordStoryOptions): Meta<RecordStoryArgs> {
  const stateKeys = Object.keys(states ?? {});

  return {
    globals: { surface: 'admin' },
    parameters: { layout: 'fullscreen', controls: { expanded: true } },
    args: { winter: true, snowfall: 1, cloudCover: 60, access: 'editor', longTitle: false, highContrast: false, state: stateKeys[0] ?? 'default' },
    argTypes: {
      state: stateKeys.length > 1
        ? { control: 'select', options: stateKeys, name: 'Record state', table: { category: 'Record' } }
        : { table: { disable: true } },
      access: { control: 'inline-radio', options: ['editor', 'reader'], name: 'Viewer', table: { category: 'Record' } },
      longTitle: { control: 'boolean', name: 'Long title', table: { category: 'Record' } },
      winter: { control: 'boolean', name: 'Winter background', table: { category: 'Appearance' } },
      snowfall: { control: 'inline-radio', options: [0, 1, 2, 3], name: 'Snowfall', if: { arg: 'winter' }, table: { category: 'Appearance' } },
      cloudCover: { control: { type: 'range', min: 0, max: 100, step: 5 }, name: 'Cloud cover', if: { arg: 'winter' }, table: { category: 'Appearance' } },
      highContrast: { control: 'boolean', name: 'High contrast', table: { category: 'Appearance' } },
    },
    render: args => ({
      setup() {
        // Remounted per change: pages read several props once, at setup.
        const key = computed(() => JSON.stringify(args));
        const title = (short: string) => (args.longTitle ? LONG_TITLE : short);

        return () => h(Stage, { key: key.value, winter: args.winter, snowfall: args.snowfall, cloudCover: args.cloudCover, highContrast: args.highContrast }, {
          default: () => h(page, props(args, title)),
        });
      },
    }),
  };
}

export const isEditor = (args: RecordStoryArgs) => args.access === 'editor';
