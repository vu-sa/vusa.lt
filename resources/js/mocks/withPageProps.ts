import type { Decorator } from '@storybook/vue3-vite';

import { usePage } from './inertia.storybook';
import { storyLocale } from './storyLocale';

/**
 * Sets Inertia `$page.props` for a story across Canvas, Docs, and Vitest runs; `app.locale` follows the toolbar.
 * The mock is shared, so on a Docs page the last rendered story's props win.
 */
export function withPageProps(props: Record<string, unknown>, url?: string): Decorator {
  return (story) => {
    usePage.mockImplementation(() => ({
      ...(url ? { url } : {}),
      props: { ...props, app: { ...props.app as object | undefined, locale: storyLocale.value } },
    }));

    return story();
  };
}
