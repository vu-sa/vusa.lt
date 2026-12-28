import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';

import { codecovVitePlugin } from '@codecov/vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import vueJsx from '@vitejs/plugin-vue-jsx';
import laravel from 'laravel-vite-plugin';
import IconsResolver from 'unplugin-icons/resolver';
import Icons from 'unplugin-icons/vite';
import { VueUseComponentsResolver } from 'unplugin-vue-components/resolvers';
import Components from 'unplugin-vue-components/vite';
import { VitePWA } from 'vite-plugin-pwa';
import vueDevTools from 'vite-plugin-vue-devtools';
import ziggy from 'vite-plugin-ziggy';
import { defineConfig } from 'vite-plus';

import { fmt } from './fmt.config.ts';
import { lint } from './lint.config.ts';
import { run } from './tasks.config.ts';
import fluentIcons from './vite-plugins/fluent-icons.ts';
import i18nSplit from './vite-plugins/i18n-split.ts';

export default defineConfig(({ command, isSsrBuild }) => {
  // Define common plugins that will be used in both build and test
  const commonPlugins = [
    vue({
      template: {
        transformAssetUrls: {
          base: null,
          includeAbsolute: false,
        },
        compilerOptions: {
          isCustomElement: (tag) => tag.includes('cropper-'),
        },
      },
      script: {
        propsDestructure: true,
      },
    }),
    vueJsx({
      // options are passed on to @vue/babel-plugin-jsx
    }),
    Components({
      resolvers: [IconsResolver(), VueUseComponentsResolver()],
      // For fixing imports: https://github.com/unplugin/unplugin-icons/issues/317#issuecomment-1789146323
      importPathTransform(path) {
        return path === '~icons/fluent/speaker224-regular'
          ? '~icons/fluent/speaker2-24-regular'
          : path;
      },
      dts: 'resources/js/Types/components.d.ts',
    }),
    Icons(),
    i18nSplit(),
    ...(!isSsrBuild ? [fluentIcons()] : []),
  ];

  // Core plugins needed for both dev and build
  const corePlugins = [
    laravel({
      input: ['resources/js/app.ts', 'resources/js/activity-reply.ts', 'resources/css/app.css'],
      ssr: 'resources/js/ssr.ts',
      // Preloaded by App\Support\FontPreloads; listed here so the manifest names them the same in worktrees.
      assets: [
        'node_modules/@fontsource-variable/atkinson-hyperlegible-next/files/*-latin*-wght-normal.woff2',
      ],
    }),
    tailwindcss(),
    ziggy({
      sail: true,
    }),
    ...(command === 'serve'
      ? [
          ziggy({
            sail: true,
            path: 'resources/js/ziggy.js',
            types: false,
            typesOnly: false,
          }),
        ]
      : []),
  ];

  // Dev-only plugins - disabled for Storybook and builds
  const devPlugins =
    command === 'serve' && !process.env.STORYBOOK
      ? [
          vueDevTools({
            appendTo: 'resources/js/app.ts',
          }),
        ]
      : [];

  // The build's production mode would reach the tests started from Vite DevTools and break Vue's.
  const devtoolsPlugins = process.env.VITE_DEVTOOLS
    ? [
        {
          name: 'devtools-drop-node-env',
          devtools: { setup: () => void delete process.env.NODE_ENV },
        },
      ]
    : [];

  // Codecov bundle analysis - only during CI builds with token
  const codecovPlugins =
    command === 'build' && process.env.CODECOV_TOKEN
      ? [
          codecovVitePlugin({
            enableBundleAnalysis: true,
            bundleName: 'vusa-frontend',
            uploadToken: process.env.CODECOV_TOKEN,
          }),
        ]
      : [];

  // The worker is built into public/build but served from /sw.js (ServiceWorkerController):
  // a worker at /build/sw.js could only ever control /build/, never the /mano pages.
  const screenshotSize = (name: string) => {
    const png = readFileSync(new URL(`./public/images/pwa/${name}.png`, import.meta.url));
    const width = png.readUInt32BE(16);
    const height = png.readUInt32BE(20);
    if (Math.max(width, height) / Math.min(width, height) > 2.3) {
      throw new Error(
        `PWA screenshot ${name}.png (${width}x${height}) exceeds Chrome's 2.3:1 aspect ratio limit.`,
      );
    }
    return `${width}x${height}`;
  };

  const pwaPlugin = VitePWA({
    registerType: 'prompt',
    buildBase: '/',
    scope: '/mano',
    integration: {
      // The plugin adds the web manifest after `modifyURLPrefix` runs; from /sw.js it would 404 and fail the install.
      beforeBuildServiceWorker(options) {
        options.workbox.additionalManifestEntries = options.workbox.additionalManifestEntries?.map(
          (entry) =>
            typeof entry !== 'string' && entry.url === options.manifestFilename
              ? { ...entry, url: `/build/${entry.url}` }
              : entry,
        );
      },
    },
    includeAssets: ['images/icons/favicons/favicon.ico', 'logos/vusa.lin.hor.svg'],
    manifest: {
      name: 'VU SA - Mano',
      short_name: 'VU SA Mano',
      description: 'VU SA administravimo sistema',
      theme_color: '#27272a',
      background_color: '#27272a',
      display: 'standalone',
      scope: '/mano',
      start_url: '/mano?source=pwa',
      shortcuts: [
        { name: 'Užduotys', url: '/mano/tasks' },
        { name: 'Pranešimai', url: '/mano/notifications' },
      ],
      icons: [
        {
          src: '/images/icons/favicons/pwa-192x192.png',
          sizes: '192x192',
          type: 'image/png',
        },
        {
          src: '/images/icons/favicons/pwa-512x512.png',
          sizes: '512x512',
          type: 'image/png',
        },
        {
          src: '/images/icons/favicons/pwa-512x512-maskable.png',
          sizes: '512x512',
          type: 'image/png',
          purpose: 'maskable',
        },
      ],
      // Screenshots for richer install UI (Chrome shows these in install dialog)
      // Mobile: 540x720 or similar portrait
      // Desktop: 1280x720 or similar landscape
      screenshots: [
        {
          src: '/images/pwa/screenshot-mobile.png',
          sizes: screenshotSize('screenshot-mobile'),
          type: 'image/png',
          form_factor: 'narrow',
          label: 'VU SA Mano - Dashboard',
        },
        {
          src: '/images/pwa/screenshot-desktop.png',
          sizes: screenshotSize('screenshot-desktop'),
          type: 'image/png',
          form_factor: 'wide',
          label: 'VU SA Mano - Dashboard',
        },
      ],
    },
    workbox: {
      // Import custom push notification handler
      importScripts: ['/sw-push.js'],
      additionalManifestEntries: [
        {
          url: '/mano-offline.html',
          revision: createHash('sha256')
            .update(readFileSync(new URL('./public/mano-offline.html', import.meta.url)))
            .digest('hex'),
        },
      ],
      runtimeCaching: [
        {
          urlPattern: ({ request, url, sameOrigin }) =>
            sameOrigin &&
            request.mode === 'navigate' &&
            (url.pathname === '/mano' || url.pathname.startsWith('/mano/')),
          handler: 'NetworkOnly',
          options: { precacheFallback: { fallbackURL: '/mano-offline.html' } },
        },
        {
          urlPattern: /\.(?:png|jpg|jpeg|svg|gif|webp|ico)$/i,
          handler: 'StaleWhileRevalidate',
          options: {
            cacheName: 'images',
            expiration: {
              maxEntries: 100,
              maxAgeSeconds: 60 * 60 * 24 * 30, // 30 days
            },
          },
        },
        {
          urlPattern: /\.(?:js|css)$/i,
          handler: 'StaleWhileRevalidate',
          options: {
            cacheName: 'static-resources',
            expiration: {
              maxEntries: 100,
              maxAgeSeconds: 60 * 60 * 24 * 7, // 7 days
            },
          },
        },
      ],
      // Precache critical admin home assets for faster first load
      // These patterns match the chunks needed for ShowAdminHome.vue
      globPatterns: [
        // Main entry points
        'assets/app-*.js',
        'assets/app-*.css',
        'assets/admin-*.js',
        'assets/admin-*.css',
        // Admin home page and layout
        'assets/ShowAdminHome-*.js',
        'assets/AdminLayout*.js',
        'assets/Separator*.js',
        // Translation bundles
        'assets/php_admin_lt-*.js',
        'assets/php_admin_en-*.js',
      ],
      // Disable navigateFallback - Laravel handles routing, not the service worker
      navigateFallback: null,
      // sw.js is served from the root, so it must carry the runtime and absolute precache URLs.
      inlineWorkboxRuntime: true,
      modifyURLPrefix: { '': '/build/' },
    },
    // PWA dev mode is disabled because Laravel Sail architecture doesn't support it:
    // - Laravel serves the app at https://www.vusa.test (or similar)
    // - Vite serves HMR assets at http://localhost:5173
    // - Service workers require same-origin, so dev-sw.js gets redirected → error
    //
    // To test PWA features: run `npx vp run build` and access the site normally
    devOptions: {
      enabled: false,
    },
  });

  return {
    fmt,
    lint,
    run,
    // On for `vp run devtools` only.
    devtools: process.env.VITE_DEVTOOLS
      ? {
          apply: 'build',
          host: '0.0.0.0',
          open: false,
          // Vite's tab needs a dev server.
          builtinDevTools: { integrations: { vite: false } },
        }
      : false,
    // Laravel's plugin already defaults to this; Storybook reads it here and would copy all of public/, uploads included.
    publicDir: false,
    plugins: [
      ...commonPlugins,
      ...corePlugins,
      ...devPlugins,
      ...devtoolsPlugins,
      ...codecovPlugins,
      ...(!isSsrBuild ? [pwaPlugin] : []),
    ],
    resolve: {
      alias: [
        { find: '@', replacement: '/resources/js' },
        { find: /^vue$/, replacement: 'vue/dist/vue.runtime.esm-bundler.js' },
        { find: 'ziggy-js', replacement: '/vendor/tightenco/ziggy/dist' },
      ],
    },
    ssr: { noExternal: true },
    build: {
      // sourcemap: true,

      // NOTE: manualChunks approach was tested (Aug 2025) and found to hurt performance
      // - Reduced 583 → 409 files (-30%) and 7.9MB → 7.1MB bundle size (-10%)
      // - But increased FCP from 11.3s → 19.6s (+73%) due to waterfall loading
      // - Performance score dropped from 53 → 50 points
      // - The 583 tiny files loaded faster in parallel than 12 larger sequential chunks
      // - Real optimization target is 418KB unused JavaScript, not chunk reorganization
    },
    // NOTE: if not included, causes the error: "Cannot read properties of null (reading 'ce')"
    optimizeDeps: {
      include: ['@inertiajs/vue3', 'laravel-vue-i18n', 'vue'],
    },
    css: {
      transformer: 'lightningcss',
    },
    server: {
      watch: {
        // Only frontend sources need watching; the PHP and generated folders alone ran a
        // dev server to ~200k inotify watches, and Storybook starts a second one.
        ignored: [
          '**/.worktrees/**',
          '**/vendor/**',
          '**/storage/**',
          '**/public/**',
          '**/docs/**',
          '**/bootstrap/cache/**',
          '**/tests/**',
          '**/__tests__/**',
          '**/*.{test,spec}.{js,jsx,ts,tsx}',
        ],
      },
    },
  };
});
