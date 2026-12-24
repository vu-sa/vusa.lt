import type { Decorator } from '@storybook/vue3-vite';
import { defineComponent, onBeforeUnmount } from 'vue';

import PublicLayout from '@/Components/Public/Layouts/PublicLayout.vue';
import { useCookieConsent } from '@/Composables/useCookieConsent';

import { inertiaLoading } from './createInertiaMock';
import { type ApiRoutes, stubApi } from './emptyApi';
import { usePage } from './inertia.storybook';
import { publicPageProps, type publicTenants } from './publicPageProps';
import { publicSearchRoutes } from './publicSearch';

interface PublicPageOptions {
  /** The Inertia component name, e.g. `Public/NewsArchive`; some chrome depends on it. */
  component?: string;
  tenant?: keyof typeof publicTenants;
  /** `$page.props` on top of the guest defaults; `parameters.pageProps` adds a story's own. */
  pageProps?: Record<string, unknown>;
  /** Answers by part of the URL, usually `publicSearchRoutes(...)`; `parameters.apiRoutes` adds a story's own. */
  apiRoutes?: ApiRoutes;
}

/** What a public page gets from the site around it, without the header and footer: props, requests and clean visitor storage. */
export const publicStage = ({ component = '', tenant, pageProps, apiRoutes }: PublicPageOptions = {}): Decorator => (_story, { parameters }) => {
  const PublicStage = defineComponent({
    setup(_, { slots }) {
      const props = { ...publicPageProps(parameters.tenant ?? tenant), ...pageProps, ...parameters.pageProps };
      usePage.mockImplementation(() => ({ url: parameters.pageUrl ?? '/lt', component, props }));
      const fetchSpy = stubApi(undefined, { ...publicSearchRoutes({}), ...apiRoutes, ...parameters.apiRoutes });
      Object.assign(inertiaLoading, { deferred: false, infiniteScroll: false, ...parameters.inertia });

      const consent = useCookieConsent();
      if (parameters.consentUndecided) consent.reopen();
      else consent.acknowledge();
      localStorage.removeItem('vusa-show-filters-expanded');

      // Listing pages write their filters into the address, which would follow the reader to the next story.
      const address = window.location.href;

      onBeforeUnmount(() => {
        fetchSpy.mockRestore();
        Object.assign(inertiaLoading, { deferred: false, infiniteScroll: false });
        window.history.replaceState(window.history.state, '', address);
      });

      return () => slots.default?.();
    },
  });

  return { components: { PublicStage }, template: '<PublicStage><story /></PublicStage>' };
};

const publicLayout: Decorator = () => ({ components: { PublicLayout }, template: '<PublicLayout><story /></PublicLayout>' });

/** Spread into the meta of a whole public page: the real layout around it, framed on Docs. */
export const publicPage = (options?: PublicPageOptions) => ({
  parameters: {
    layout: 'fullscreen' as const,
    desktopFrame: true,
    docs: { toc: false as unknown as undefined, story: { inline: false, height: '720px' } },
  },
  decorators: [publicLayout, publicStage(options)],
});
