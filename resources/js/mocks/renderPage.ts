import { computed, defineComponent, h, type Component } from 'vue';

import { type ApiRoutes, stubApi } from './emptyApi';
import { trackPageAddress } from './pageAddress';

interface RenderPageOptions<Args> {
  props: (args: Args) => Record<string, unknown>;
  /** What requests answer with for these args; it replaces the routes of `publicPage()` or `adminPage()`. */
  apiRoutes?: (args: Args) => ApiRoutes;
}

/**
 * Renders a whole page from a story's own args, usually one `state` select, so a control switches the page's
 * state. The page is mounted anew on every change, because pages read props and search once, at setup.
 */
export const renderPage =
  <Args extends object>(page: Component, { props, apiRoutes }: RenderPageOptions<Args>) =>
  (args: Args) => ({
    setup() {
      const key = computed(() => JSON.stringify(args));
      const clearAddress = trackPageAddress();
      const Page = defineComponent({
        setup() {
          clearAddress();
          if (apiRoutes) stubApi(undefined, apiRoutes(args));

          return () => h(page, props(args));
        },
      });

      return () => h(Page, { key: key.value });
    },
  });
