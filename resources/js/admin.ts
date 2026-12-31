import '../css/app.css';
import '../css/admin/tour.css';
import { createInertiaApp, http, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { i18nVue } from 'laravel-vue-i18n';
import { type DefineComponent, createApp, h } from 'vue';
import { defineAsyncComponent } from 'vue';
import { ZiggyVue } from 'ziggy-js';

import { notifySessionExpired } from './Composables/apiRequest';
import {
  isReducedMotionActive,
  useAccessibilityPreferences,
} from './Composables/useAccessibilityPreferences';
import { initPWA } from './Composables/usePWA';
import { initProgress } from './Composables/useTutorialProgress';
import { initAdminClientCache } from './Plugins/adminClientCache';
import { createLiveTransport } from './Plugins/inertiaLive';
import { mountTranslatedApp } from './Utils/mountTranslatedApp';
import { createTranslationResolver, type TranslationModule } from './Utils/resolveTranslations';
import { wantsViewTransition } from './Utils/viewTransition';

void initPWA();

// iOS Safari applies :active to touched links only when the page listens for touches.
document.addEventListener('touchstart', () => {}, { passive: true });

// useHttp and router requests bypass apiRequest, so an expired session is caught here too.
http.onError((error) => {
  if ('response' in error && error.response.status === 419) {
    notifySessionExpired();
  }
});
// Without this, a visit's 419 also opens Laravel's error page in Inertia's modal, over the toast.
router.on('httpException', (event) => event.detail.response.status !== 419);

initAdminClientCache();

const AdminLayout = defineAsyncComponent(() => import('./Components/Layouts/AdminLayout.vue'));

const metaTitle = window.document.getElementsByTagName('title')[0]?.innerText || 'VU SA';

// get title from appTitle by removing the suffix
const pageTitle = metaTitle.replace(' - VU SA', '');

void createInertiaApp({
  live: createLiveTransport(),
  title: (title) => {
    return title ? `${title} - VU SA` : pageTitle;
  },
  defaults: {
    prefetch: {
      cacheFor: ['15s', '1m'],
    },
    visitOptions: (href, options) => {
      return { viewTransition: !isReducedMotionActive() && wantsViewTransition(options) };
    },
  },
  resolve: (name) => {
    const page = resolvePageComponent(
      `./Pages/${name}.vue`,
      import.meta.glob('./Pages/Admin/**/*.vue'),
    ) as Promise<DefineComponent>;

    void page.then((module) => {
      // A page that declares its own layout (even `null`, for a full-screen page) keeps it.
      if (
        name.startsWith('Admin/') &&
        name !== 'Admin/LoginForm' &&
        !('layout' in module.default)
      ) {
        module.default.layout = AdminLayout;
      }
    });

    return page;
  },
  async setup({ App, props, el, plugin }) {
    // The settings dialog only mounts on open, so stored preferences must be applied at boot.
    useAccessibilityPreferences();

    const { locale } = props.initialPage.props.app;

    // https://github.com/inertiajs/inertia/discussions/372#discussioncomment-6052940
    const application = createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(i18nVue, {
        lang: locale,
        fallbackLang: 'en',
        resolve: createTranslationResolver(
          import.meta.glob<TranslationModule>('../../lang/php_admin_*.json'),
          'admin',
        ),
      })
      .use(ZiggyVue, globalThis.Ziggy);

    // Mounting earlier would freeze every `$t()` read once in setup as a raw key.
    await mountTranslatedApp(application, el, locale);

    // Initialize tutorial progress from server data after mounting
    // Inertia props are only available after the app is mounted
    initProgress();

    delete el.dataset.page;

    return application;
  },
  progress: {
    // The delay after which the progress bar will
    // appear during navigation, in milliseconds.
    delay: 250,

    // Fallback colour only: turtle-loader.css re-points the bar at --brand, which the value
    // injected here cannot do (it is baked in at boot and never follows a theme toggle).
    color: '#fbb01b',

    // Whether to include the default NProgress styles.
    includeCSS: true,

    // The corner spinner is our own walking turtle instead — see
    // resources/views/turtle-loader.blade.php.
    showSpinner: false,
  },
});
