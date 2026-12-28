import type { Decorator } from '@storybook/vue3-vite';
import { defineComponent, onBeforeUnmount } from 'vue';

import PublicLayout from '@/Components/Public/Layouts/PublicLayout.vue';
import { useCookieConsent } from '@/Composables/useCookieConsent';

import { inertiaLoading } from './createInertiaMock';
import { type ApiRoutes, stubApi } from './emptyApi';
import { usePage } from './inertia.storybook';
import { trackPageAddress } from './pageAddress';
import { publicPageProps, type publicTenants } from './publicPageProps';
import { publicSearchRoutes } from './publicSearch';
import { storyLocale } from './storyLocale';

const VISITOR_STORAGE = [
  'vusa-show-filters-expanded',
  'document-search-state',
  'meeting-search-state',
  'institution-search-state',
];

interface PublicPageOptions {
  /** The Inertia component name, e.g. `Public/NewsArchive`; some chrome depends on it. */
  component?: string;
  tenant?: keyof typeof publicTenants;
  /** Where the Lithuanian page stands, e.g. `lt/naujienos`, and its English twin; the Language toolbar swaps them. */
  path?: string;
  otherLangURL?: string;
  /** `$page.props` on top of the guest defaults; `parameters.pageProps` adds a story's own. */
  pageProps?: Record<string, unknown>;
  /** Answers by part of the URL, usually `publicSearchRoutes(...)`; `parameters.apiRoutes` adds a story's own. */
  apiRoutes?: ApiRoutes;
}

/** What a public page gets from the site around it, without the header and footer: props, requests and clean visitor storage. */
export const publicStage =
  ({
    component = '',
    tenant,
    path = 'lt',
    otherLangURL = '/en',
    pageProps,
    apiRoutes,
  }: PublicPageOptions = {}): Decorator =>
  (_story, { parameters }) => {
    const PublicStage = defineComponent({
      setup(_, { slots }) {
        const defaults = publicPageProps(parameters.tenant ?? tenant);
        const [url, otherURL] =
          storyLocale.value === 'lt' ? [`/${path}`, otherLangURL] : [otherLangURL, `/${path}`];
        const props = {
          ...defaults,
          app: { ...defaults.app, path: url.slice(1) },
          otherLangURL: otherURL,
          ...pageProps,
          ...parameters.pageProps,
        };
        usePage.mockImplementation(() => ({ url: parameters.pageUrl ?? url, component, props }));
        const fetchSpy = stubApi(undefined, {
          ...publicSearchRoutes({}),
          ...apiRoutes,
          ...parameters.apiRoutes,
        });
        Object.assign(inertiaLoading, {
          deferred: false,
          infiniteScroll: false,
          ...parameters.inertia,
        });

        const consent = useCookieConsent();
        if (parameters.consentUndecided) consent.reopen();
        else consent.acknowledge();
        VISITOR_STORAGE.forEach((key) => localStorage.removeItem(key));

        const clearAddress = trackPageAddress();

        onBeforeUnmount(() => {
          fetchSpy.mockRestore();
          Object.assign(inertiaLoading, { deferred: false, infiniteScroll: false });
          clearAddress();
        });

        return () => slots.default?.();
      },
    });

    return { components: { PublicStage }, template: '<PublicStage><story /></PublicStage>' };
  };

const publicLayout: Decorator = () => ({
  components: { PublicLayout },
  template: '<PublicLayout><story /></PublicLayout>',
});

/** Spread into the meta of a whole public page: the real layout around it, framed on Docs. */
export const publicPage = (options?: PublicPageOptions) => ({
  parameters: {
    layout: 'fullscreen' as const,
    desktopFrame: true,
    docs: { toc: false as unknown as undefined, story: { inline: false, height: '720px' } },
  },
  decorators: [publicLayout, publicStage(options)],
});
