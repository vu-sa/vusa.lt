import type { Decorator } from '@storybook/vue3-vite';

import { usePage } from './inertia.storybook';

/**
 * Sets Inertia `$page.props` for a story across Canvas, Docs, and Vitest runs.
 * Using a decorator rather than `beforeEach` ensures Docs pages (which do not run `beforeEach`)
 * receive the same props as Canvas and browser tests.
 */
export function withPageProps(props: Record<string, unknown>, url?: string): Decorator {
  return (story) => {
    usePage.mockImplementation(() => ({
      ...(url ? { url } : {}),
      props,
    }));

    return story();
  };
}
