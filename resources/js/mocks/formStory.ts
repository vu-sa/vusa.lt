import type { Decorator } from '@storybook/vue3-vite';
import { expect, screen, userEvent, waitFor } from 'storybook/test';
import { defineComponent, onBeforeUnmount } from 'vue';

import ShellTopBar from '@/Components/Layouts/Shell/ShellTopBar.vue';
import { createActionWindowProvider } from '@/Composables/useActionWindow';
import {
  createShellFocusProvider,
  SHELL_BOTTOM_ACTIONS_ID,
  SHELL_MOBILE_ACTIONS_ID,
} from '@/Composables/useShellFocus';
import { globalProgress, initProgress } from '@/Composables/useTutorialProgress';
import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { clearAdminSearchSession } from '@/Search/admin/searchSession';

import { defaultHistory } from './activityFixtures';
import { analyticsRoutes, editorRoutes, peopleRoutes } from './apiFixtures';
import { defaultPageProps } from './defaultPageProps';
import { type ApiRoutes, stubApi } from './emptyApi';
import { usePage } from './inertia.storybook';
import { inDocsFrame } from './overlayStory';

interface FormStageOptions {
  /** `$page.props` on top of the defaults. */
  pageProps?: Record<string, unknown>;
  /** What every request the form makes answers with; an empty list by default. */
  apiData?: unknown;
  /** Answers for particular requests, by part of the URL; `parameters.apiRoutes` adds a story's own, as `parameters.pageProps` does for props. */
  apiRoutes?: ApiRoutes;
}

const everySpotlightDismissed = new Proxy<Record<string, string>>({}, { get: () => 'dismissed' });

// stubApi picks the first matching key, so story routes must precede defaults without being overwritten.
function mergeRoutes(...layers: Array<ApiRoutes | undefined>): ApiRoutes {
  const merged: ApiRoutes = {};
  for (const layer of layers) {
    if (!layer) continue;
    for (const [key, value] of Object.entries(layer)) {
      if (!(key in merged)) {
        merged[key] = value;
      }
    }
  }

  return merged;
}

/** What the admin shell gives a form: page props, its providers, answered requests and no "new feature" frames. */
export const formStage =
  ({ pageProps = {}, apiData, apiRoutes }: FormStageOptions = {}): Decorator =>
  (_story, { parameters }) => {
    const FormStage = defineComponent({
      setup(_, { slots }) {
        usePage.mockImplementation(() => ({
          url: parameters.pageUrl ?? '/mano',
          props: { ...defaultPageProps(), ...pageProps, ...parameters.pageProps },
        }));
        const fetchSpy = stubApi(
          apiData,
          mergeRoutes(
            parameters.apiRoutes,
            apiRoutes,
            analyticsRoutes,
            editorRoutes,
            defaultHistory,
            peopleRoutes,
          ),
        );
        // The search setup outlives a story, so one without search would leave the next without access.
        clearAdminSearchSession();
        // Text typed into a story would otherwise come back as unsaved changes on the next visit.
        indexedDB.deleteDatabase('vusa-content-editor');
        createUIPreferencesProvider();
        createActionWindowProvider();
        // First, or the welcome tour reads its progress from the page props later and starts over the story.
        initProgress();
        globalProgress.value = everySpotlightDismissed;

        onBeforeUnmount(() => {
          fetchSpy.mockRestore();
          globalProgress.value = {};
        });

        return () => slots.default?.();
      },
    });

    return { components: { FormStage }, template: '<FormStage><story /></FormStage>' };
  };

/** The admin shell around a page: a form's bar goes into the real top bar, its save button to the phone's bottom edge. */
const FormShell = defineComponent({
  components: { ShellTopBar },
  setup() {
    const { isFocused } = createShellFocusProvider();

    return { isFocused, SHELL_BOTTOM_ACTIONS_ID, SHELL_MOBILE_ACTIONS_ID };
  },
  // The bars are always rendered, since a form teleports into them; a page without a form hides them.
  template: `
    <div :class="['flex min-h-screen flex-col', isFocused && '[--shell-chrome-height:3.5625rem] md:[--shell-chrome-height:4.0625rem]']">
      <div v-show="isFocused" class="u-shell-chrome sticky top-0 z-40"><ShellTopBar :workspaces="[]" focused /></div>
      <main class="mx-auto w-full max-w-7xl flex-1 px-4 pt-4 pb-24 sm:px-6 md:pt-6 lg:px-8"><slot /></main>
      <div v-show="isFocused" class="sticky bottom-0 z-40">
        <div :id="SHELL_BOTTOM_ACTIONS_ID" />
        <div :id="SHELL_MOBILE_ACTIONS_ID" class="md:hidden" />
      </div>
    </div>
  `,
});

const formShell: Decorator = () => ({
  components: { FormShell },
  template: '<FormShell><story /></FormShell>',
});

/** Spread into the meta of a full-page form, or of a list page. Two copies on one Docs page would share field ids, so each gets a frame. */
export const pageForm = (options?: FormStageOptions) => ({
  parameters: {
    layout: 'fullscreen' as const,
    desktopFrame: true,
    a11y: { test: 'error' as const },
    // `false` frees the contents column, which `{ disable: true }` leaves empty; Storybook's types omit it.
    docs: { toc: false as unknown as undefined, story: { inline: false, height: '720px' } },
  },
  decorators: [formShell, formStage(options)],
});

/** Spread into the meta of a sheet, next to `overlayStory`, or of a form that sits inside a record page. */
export const sheetForm = (options?: FormStageOptions) => ({
  parameters: { a11y: { test: 'error' as const } },
  decorators: [formStage(options)],
});

/** Presses the form's save button and waits for the answer to show. */
export const submitForm = async () => {
  if (inDocsFrame()) {
    return;
  }

  await waitFor(() => expect(screen.getByTestId('form-page-save')).toBeEnabled());
  await userEvent.click(screen.getByTestId('form-page-save'));
  await screen.findByTestId('form-page-errors');
};
