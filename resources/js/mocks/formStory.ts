import type { Decorator } from '@storybook/vue3-vite';
import { defineComponent, onBeforeUnmount } from 'vue';

import { createActionWindowProvider } from '@/Composables/useActionWindow';
import { globalProgress } from '@/Composables/useTutorialProgress';
import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';

import { defaultPageProps } from './defaultPageProps';
import { stubApi } from './emptyApi';
import { usePage } from './inertia.storybook';

interface FormStageOptions {
  /** `$page.props` on top of the defaults. */
  pageProps?: Record<string, unknown>;
  /** What every request the form makes answers with; an empty list by default. */
  apiData?: unknown;
}

const everySpotlightDismissed = new Proxy<Record<string, string>>({}, { get: () => 'dismissed' });

/** What the admin shell gives a form: page props, its providers, answered requests and no "new feature" frames. */
export function formStage({ pageProps = {}, apiData }: FormStageOptions = {}): Decorator {
  const FormStage = defineComponent({
    setup(_, { slots }) {
      usePage.mockImplementation(() => ({ url: '/mano', props: { ...defaultPageProps(), ...pageProps } }));
      const fetchSpy = stubApi(apiData);
      createUIPreferencesProvider();
      createActionWindowProvider();
      globalProgress.value = everySpotlightDismissed;

      onBeforeUnmount(() => {
        fetchSpy.mockRestore();
        globalProgress.value = {};
      });

      return () => slots.default?.();
    },
  });

  return () => ({ components: { FormStage }, template: '<FormStage><story /></FormStage>' });
}

const pageMargins: Decorator = () => ({
  template: '<div class="mx-auto w-full max-w-7xl px-4 pt-4 pb-24 sm:px-6 lg:px-8"><story /></div>',
});

/** Spread into the meta of a full-page form, or of a list page filed next to its form. Two copies on one Docs page would share field ids, so each gets a frame. */
export const pageForm = (options?: FormStageOptions) => ({
  parameters: {
    layout: 'fullscreen' as const,
    desktopFrame: true,
    a11y: { test: 'error' as const },
    // `false` frees the contents column, which `{ disable: true }` leaves empty; Storybook's types omit it.
    docs: { toc: false as unknown as undefined, story: { inline: false, height: '720px' } },
  },
  decorators: [pageMargins, formStage(options)],
});

/** Spread into the meta of a sheet, next to `overlayStory`, or of a form that sits inside a record page. */
export const sheetForm = (options?: FormStageOptions) => ({
  parameters: { a11y: { test: 'error' as const } },
  decorators: [formStage(options)],
});
