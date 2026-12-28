import type { Decorator } from '@storybook/vue3-vite';
import { defineComponent, onBeforeUnmount } from 'vue';

import AdminLayout from '@/Components/Layouts/AdminLayout.vue';
import type { AdminWorkspace } from '@/Composables/useAdminNavigation';

import catalog from './adminNavigation.json';
import { inertiaLoading } from './createInertiaMock';
import { formStage } from './formStory';
import { trackPageAddress } from './pageAddress';
import { type RouteParams, setCurrentRoute } from './route';

type FormStageOptions = NonNullable<Parameters<typeof formStage>[0]>;

interface AdminPageOptions extends FormStageOptions {
  /** The page's route, which lights its workspace and tab, e.g. `news.index`. */
  routeName?: string;
  routeParams?: RouteParams;
}

/** `AdminNavigationCatalog::for()` as a super admin gets it. */
export const everyWorkspace = catalog.workspaces as unknown as AdminWorkspace[];

const REPRESENTATIVE_ACTIONS = [
  'new_meeting',
  'no_meeting',
  'complete_meeting',
  'new_problem',
  'new_reservation',
];

/** What a student representative opens. */
export const representativeWorkspaces: AdminWorkspace[] = everyWorkspace
  .filter(({ key }) => ['pradzia', 'atstovavimas', 'rezervacijos', 'wiki'].includes(key))
  .map((workspace) => ({
    ...workspace,
    createActions: workspace.createActions.filter(({ key }) =>
      REPRESENTATIVE_ACTIONS.includes(key),
    ),
  }));

const adminLayout =
  (routeName?: string, routeParams?: RouteParams): Decorator =>
  (_story, { parameters }) => ({
    components: {
      AdminStoryPage: defineComponent({
        components: { AdminLayout },
        setup() {
          Object.assign(inertiaLoading, {
            deferred: false,
            infiniteScroll: false,
            ...parameters.inertia,
          });
          setCurrentRoute(routeName, routeParams);
          const clearAddress = trackPageAddress();

          onBeforeUnmount(() => {
            Object.assign(inertiaLoading, { deferred: false, infiniteScroll: false });
            setCurrentRoute();
            clearAddress();
          });
        },
        template: '<AdminLayout><slot /></AdminLayout>',
      }),
    },
    template: '<AdminStoryPage><story /></AdminStoryPage>',
  });

/**
 * Spread into the meta of a whole admin page: the real shell, navigation, action window and palette around it.
 * A story narrows the navigation with `parameters.pageProps`, e.g. `{ adminNavigation: { workspaces: representativeWorkspaces } }`.
 */
export const adminPage = ({
  routeName,
  routeParams,
  pageProps,
  ...options
}: AdminPageOptions = {}) => ({
  parameters: {
    layout: 'fullscreen' as const,
    desktopFrame: true,
    docs: { toc: false as unknown as undefined, story: { inline: false, height: '720px' } },
  },
  decorators: [
    adminLayout(routeName, routeParams),
    formStage({
      ...options,
      pageProps: { adminNavigation: { workspaces: everyWorkspace }, ...pageProps },
    }),
  ],
});
