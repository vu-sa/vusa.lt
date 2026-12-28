import type { Decorator } from '@storybook/vue3-vite';

import { usePage } from './inertia.storybook';
import { storyLocale } from './storyLocale';

/**
 * Sets Inertia `$page.props` for a story across Canvas, Docs, and Vitest runs; `app.locale` follows the toolbar,
 * and so do props passed as a function.
 * The mock is shared, so on a Docs page the last rendered story's props win.
 */
export function withPageProps(
  pageProps: Record<string, unknown> | (() => Record<string, unknown>),
  url?: string,
): Decorator {
  return (story) => {
    const props = typeof pageProps === 'function' ? pageProps() : pageProps;
    usePage.mockImplementation(() => ({
      ...(url ? { url } : {}),
      props: { ...props, app: { ...(props.app as object | undefined), locale: storyLocale.value } },
    }));

    return story();
  };
}
