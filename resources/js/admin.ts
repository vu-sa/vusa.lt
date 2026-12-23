import '../css/app.css';
import '../css/admin/tour.css';
import { type DefineComponent, createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import { createInertiaApp, http, router } from '@inertiajs/vue3';
import { defineAsyncComponent } from 'vue';
import { i18nVue } from 'laravel-vue-i18n';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

import { notifySessionExpired } from './Composables/apiRequest';
import { initPWA } from './Composables/usePWA';
import { initProgress } from './Composables/useTutorialProgress';
import { isReducedMotionActive, useAccessibilityPreferences } from './Composables/useAccessibilityPreferences';
import { wantsViewTransition } from './Utils/viewTransition';

initPWA();

// iOS Safari applies :active to touched links only when the page listens for touches.
document.addEventListener('touchstart', () => {}, { passive: true });

// useHttp and router requests bypass apiRequest, so an expired session is caught here too.
http.onError((error) => {
  if ('response' in error && error.response.status === 419) {
    notifySessionExpired();
  }
});
// Without this, a visit's 419 also opens Laravel's error page in Inertia's modal, over the toast.
router.on('httpException', event => event.detail.response.status !== 419);

const AdminLayout = defineAsyncComponent(
  () => import('./Components/Layouts/AdminLayout.vue'),
);

const metaTitle
  = window.document.getElementsByTagName('title')[0]?.innerText || 'VU SA';

// get title from appTitle by removing the suffix
const pageTitle = metaTitle.replace(' - VU SA', '');

createInertiaApp({
  title: (title) => {
    return title ? `${title} - VU SA` : pageTitle;
  },
  defaults: {
    visitOptions: (href, options) => {
      return { viewTransition: !isReducedMotionActive() && wantsViewTransition(options) };
    },
  },
  resolve: (name) => {
    const page = resolvePageComponent(
      `./Pages/${name}.vue`,
      import.meta.glob('./Pages/Admin/**/*.vue'),
    ) as Promise<DefineComponent>;

    page.then((module) => {
      if (!module) {
        return import('./Pages/NotFound.vue');
      }

      // A page that declares its own layout (even `null`, for a full-screen page) keeps it.
      if (name.startsWith('Admin/') && name !== 'Admin/LoginForm' && !('layout' in module.default)) {
        module.default.layout = AdminLayout;
      }
    });

    return page;
  },
  setup({ App, props, el, plugin }) {
    // The settings dialog only mounts on open, so stored preferences must be applied at boot.
    useAccessibilityPreferences();

    // https://github.com/inertiajs/inertia/discussions/372#discussioncomment-6052940
    const application = createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(i18nVue, {
        fallbackLang: 'en',
        resolve: async (lang: string) => {
          // Load JSON translations (shared between admin/public)
          const jsonLangs = import.meta.glob(['../../lang/lt.json', '../../lang/en.json']);
          // Load admin-specific PHP translations (shared + admin combined)
          const phpLangs = import.meta.glob('../../lang/php_admin_*.json');

          const jsonPath = `../../lang/${lang}.json`;
          const phpPath = `../../lang/php_admin_${lang}.json`;

          // Load both translation sources
          const [jsonModule, phpModule] = await Promise.all([
            jsonLangs[jsonPath] ? jsonLangs[jsonPath]() : { default: {} },
            phpLangs[phpPath] ? phpLangs[phpPath]() : { default: {} },
          ]);

          // Merge translations: JSON base + PHP compiled
          // Return in { default: {...} } format expected by laravel-vue-i18n
          return {
            default: {
              ...(jsonModule as { default: Record<string, string> }).default,
              ...(phpModule as { default: Record<string, string> }).default,
            },
          };
        },
      })
      .use(ZiggyVue, globalThis.Ziggy);

    application.mount(el);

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
