import {
  computed,
  defineComponent,
  h,
  inject,
  onBeforeUnmount,
  type Component,
  type InjectionKey,
  type PropType,
} from 'vue';

import { createActionWindowProvider } from '@/Composables/useActionWindow';
import { globalProgress } from '@/Composables/useTutorialProgress';
import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { stubApi, type ApiRoutes } from '@/mocks/emptyApi';
import { usePage } from '@/mocks/inertia.storybook';

export interface RecordStoryArgs {
  /** Who is looking: by default an editor, who gets the action bar, or a reader, who gets only the record. */
  access: string;
  /** Swaps in a title that runs past its three-line clamp. */
  longTitle: boolean;
  highContrast: boolean;
  state: string;
  /** The open tab, as `?tab=` would open it; empty for the first. */
  tab: string;
  /** "New feature" frames, as a user who has dismissed none sees them. */
  spotlights: boolean;
}

const LONG_TITLE =
  'Vilniaus universiteto Matematikos ir informatikos fakulteto bei Filosofijos fakulteto tarpkryptinių studijų programų komiteto posėdžio klausimas dėl studijų tvarkos aprašo pakeitimų ir naujų pasirenkamųjų dalykų tvirtinimo kitiems mokslo metams';

/** The id every meeting story uses. */
export const STORY_MEETING_ID = 'meeting-1';

/** Lets a story change the props of a page that is already open, as a partial reload does. */
export const RECORD_PROPS_PATCH: InjectionKey<
  (props: Record<string, unknown>) => Record<string, unknown>
> = Symbol('record props patch');

const defaults = usePage();

const everySpotlightDismissed = new Proxy<Record<string, string>>({}, { get: () => 'dismissed' });

const Stage = defineComponent({
  props: {
    highContrast: Boolean,
    tab: { type: String, default: '' },
    spotlights: Boolean,
    routes: { type: Object as PropType<ApiRoutes>, default: () => ({}) },
  },
  setup(props, { slots }) {
    usePage.mockImplementation(() => ({
      ...defaults,
      url: props.tab ? `/mano?tab=${props.tab}` : '/mano',
      props: { ...defaults.props, season: null },
    }));

    const root = document.documentElement;
    root.classList.toggle('a11y-contrast', props.highContrast);
    const fetchSpy = stubApi(undefined, props.routes);
    createUIPreferencesProvider();
    createActionWindowProvider();
    globalProgress.value = props.spotlights ? {} : everySpotlightDismissed;
    localStorage.removeItem('show-meeting-tab');
    // ShowMeeting returns to its agenda on a meeting it has not seen, over the tab the story asks for.
    localStorage.setItem('last-visited-meeting-id', STORY_MEETING_ID);

    onBeforeUnmount(() => {
      root.classList.remove('a11y-contrast');
      fetchSpy.mockRestore();
      globalProgress.value = {};
      usePage.mockImplementation(() => defaults);
    });

    // The shell's page measure. The ground stays see-through for the toolbar's winter background.
    return () =>
      h(
        'main',
        { class: 'mx-auto w-full max-w-7xl px-5 pt-4 pb-24 sm:px-8 md:pt-6 lg:px-12' },
        slots.default?.(),
      );
  },
});

interface RecordStoryOptions {
  /** The record's states, offered as a control: `{ value: label }`. */
  states?: Record<string, string>;
  /** The people who see the record differently, when that is more than editor and reader. */
  viewers?: Record<string, string>;
  /** The record's tabs, offered as a control. */
  tabs?: string[];
  /** Optional API responses (e.g. Typesense multi-search) for embedded collections inside tabs. */
  apiRoutes?: ApiRoutes | ((args: RecordStoryArgs) => ApiRoutes);
  props: (args: RecordStoryArgs, title: (short: string) => string) => Record<string, unknown>;
}

/**
 * Shared CSF 4 meta config for a record page. Each story file declares `title` and `tags`
 * literally in `preview.meta({ ... })` so Storybook's static indexer picks them up directly.
 */
export function recordPageMeta(
  page: Component,
  {
    states,
    viewers = { editor: 'Editor', reader: 'Reader' },
    tabs,
    apiRoutes,
    props,
  }: RecordStoryOptions,
) {
  const stateKeys = Object.keys(states ?? {});
  const argTypes = {
    state: {
      name: 'Record state',
      ...(stateKeys.length > 1
        ? {
            control: { type: 'select' as const, labels: states },
            options: stateKeys,
            table: { category: 'Record' },
          }
        : { table: { disable: true } }),
    },
    tab: {
      name: 'Open tab',
      ...(tabs
        ? { control: 'select' as const, options: ['', ...tabs], table: { category: 'Record' } }
        : { table: { disable: true } }),
    },
    access: {
      control: { type: 'inline-radio' as const, labels: viewers },
      options: Object.keys(viewers),
      name: 'Viewer',
      table: { category: 'Record' },
    },
    longTitle: { control: 'boolean' as const, name: 'Long title', table: { category: 'Record' } },
    spotlights: {
      control: 'boolean' as const,
      name: 'New-feature frames',
      table: { category: 'Appearance' },
    },
    highContrast: {
      control: 'boolean' as const,
      name: 'High contrast',
      table: { category: 'Appearance' },
    },
  };

  return {
    globals: { surface: 'admin' as const },
    parameters: {
      layout: 'fullscreen' as const,
      controls: { expanded: true, include: Object.values(argTypes).map(({ name }) => name) },
      docs: { story: { inline: false, height: '720px' } },
    },
    args: {
      access: Object.keys(viewers)[0]!,
      longTitle: false,
      highContrast: false,
      state: stateKeys[0] ?? 'default',
      tab: '',
      spotlights: false,
    },
    argTypes,
    render: (args: RecordStoryArgs) => ({
      setup() {
        // Remounted per change: pages read several props once, at setup.
        const key = computed(() => JSON.stringify(args));
        const patch = inject(RECORD_PROPS_PATCH, (pageProps) => pageProps, false);
        const title = (short: string) => (args.longTitle ? LONG_TITLE : short);

        const routes = typeof apiRoutes === 'function' ? apiRoutes(args) : apiRoutes;

        return () =>
          h(
            Stage,
            {
              key: key.value,
              highContrast: args.highContrast,
              tab: args.tab,
              spotlights: args.spotlights,
              routes,
            },
            {
              default: () => h(page, patch(props(args, title))),
            },
          );
      },
    }),
  };
}

export const isEditor = (args: RecordStoryArgs) => args.access === 'editor';

// Widen the component type so only the harness controls are inferred as story args.
export type RecordPageStoryMeta = ReturnType<typeof recordPageMeta> & {
  component: Component;
  title: string;
  tags: string[];
};
