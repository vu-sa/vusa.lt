import addonA11y from '@storybook/addon-a11y';
import addonDocs from '@storybook/addon-docs';
import addonVitest from '@storybook/addon-vitest';
import { definePreview, setup, type Decorator } from '@storybook/vue3-vite';
import type { addons } from 'storybook/preview-api';

import '../resources/css/app.css';
import './storybook.css';

import { trans, transChoice } from '../resources/js/mocks/i18n';
import { usePage } from '../resources/js/mocks/inertia.storybook';
import { route } from '../resources/js/mocks/route';

setup((app) => {
  app.config.globalProperties.$t = trans;
  app.config.globalProperties.$tChoice = transChoice;
  app.config.globalProperties.route = route as typeof app.config.globalProperties.route;
  // A getter, not a snapshot: stories overriding `usePage.mockImplementation` must be visible in
  // templates (`$page.props`) as well as `<script setup>`.
  Object.defineProperty(app.config.globalProperties, '$page', {
    get: () => usePage(),
    configurable: true,
  });

  if (typeof window !== 'undefined') {
    (window as unknown as { route: typeof route }).route = route;
  }
});

interface ToolbarGlobals { surface?: string; theme?: string }

interface PreviewWindow extends Window {
  __STORYBOOK_ADDONS_CHANNEL__?: ReturnType<typeof addons.getChannel>;
  __STORYBOOK_PREVIEW__?: { storyStoreValue?: { userGlobals: { get: () => ToolbarGlobals } } };
}

/** The Docs page around a framed story; Storybook never tells the frame about that page's toolbar. */
const docsPage = typeof window !== 'undefined' && window.frameElement?.id.startsWith('iframe--')
  ? window.parent as PreviewWindow
  : null;

const docsPageGlobals = (): ToolbarGlobals => docsPage?.__STORYBOOK_PREVIEW__?.storyStoreValue?.userGlobals.get() ?? {};

const FRAME_TIMEOUT = 10_000;

/** Every framed story boots its own Storybook, so a Docs page starts them one after another, top to bottom. */
function loadFramesInTurn() {
  const waiting = new Map<HTMLIFrameElement, string>();
  let busy = false;

  const next = async () => {
    const [frame, src] = waiting.entries().next().value ?? [];
    if (busy || !frame || !src) {
      return;
    }
    waiting.delete(frame);
    busy = true;
    // `replace`, so the browser's Back button does not step through the frames.
    frame.contentWindow?.location.replace(src);

    const giveUpAt = Date.now() + FRAME_TIMEOUT;
    while (frame.isConnected && Date.now() < giveUpAt && !frame.contentDocument?.querySelector('#storybook-root > *')) {
      await new Promise(resolve => setTimeout(resolve, 100));
    }
    busy = false;
    void next();
  };

  new MutationObserver(() => {
    document.querySelectorAll<HTMLIFrameElement>('iframe[id^="iframe--"]:not([data-queued])').forEach((frame) => {
      frame.dataset.queued = 'true';
      waiting.set(frame, frame.src);
      frame.src = 'about:blank';
    });
    waiting.forEach((_, frame) => !frame.isConnected && waiting.delete(frame));
    void next();
  }).observe(document.documentElement, { childList: true, subtree: true });
}

if (typeof window !== 'undefined' && !docsPage) {
  loadFramesInTurn();
}

/** Above Tailwind's `lg` (1024px), where a page's aside drops under its main column. */
const DESKTOP_FRAME_WIDTH = 1152;
const DESKTOP_FRAME_SCALE = 0.9;

/** Shrinks a Docs frame instead of scrolling it: a wheel over the frame never reaches a scroller around it. */
function fitDesktopFrame(frame: HTMLIFrameElement) {
  const box = frame.closest('.docs-story');
  if (!box || frame.dataset.fitted) {
    return;
  }
  frame.dataset.fitted = 'true';
  const height = frame.offsetHeight;

  new ResizeObserver(() => {
    const scale = Math.min(DESKTOP_FRAME_SCALE, box.clientWidth / DESKTOP_FRAME_WIDTH);
    Object.assign(frame.style, {
      display: 'block',
      width: `${box.clientWidth / scale}px`,
      height: `${height / scale}px`,
      marginBottom: `${height - height / scale}px`,
      transform: `scale(${scale})`,
      transformOrigin: '0 0',
    });
  }).observe(box);
}

/**
 * Mirrors production: `data-surface="public"|"admin"` and `.dark` on `<html>`, plus syncing
 * VueUse's `vueuse-color-scheme` key so components calling `useDark()` stay in step.
 */
function applyToolbar({ surface, theme }: ToolbarGlobals) {
  const root = document.documentElement;

  if (surface === 'public' || surface === 'admin') {
    root.setAttribute('data-surface', surface);
  }
  else {
    root.removeAttribute('data-surface');
  }

  try {
    const key = 'vueuse-color-scheme';
    localStorage.setItem(key, theme ?? 'light');
    window.dispatchEvent(new StorageEvent('storage', {
      key,
      newValue: theme ?? 'light',
      storageArea: localStorage,
    }));
  }
  catch {
    // Storage unavailable: the class toggle below still gets the story mostly right.
  }

  root.classList.toggle('dark', theme === 'dark');
}

let pinnedGlobals: ToolbarGlobals = {};

if (docsPage) {
  // Read only: a frame that emitted its own change would set the page and every other frame off again.
  const follow = () => applyToolbar({ ...docsPageGlobals(), ...pinnedGlobals });
  docsPage.__STORYBOOK_ADDONS_CHANNEL__?.on('globalsUpdated', follow);
  window.addEventListener('pagehide', () => docsPage.__STORYBOOK_ADDONS_CHANNEL__?.off('globalsUpdated', follow));
}

const withSurfaceAndTheme: Decorator = (story, context) => {
  if (typeof document !== 'undefined') {
    pinnedGlobals = context.storyGlobals;
    applyToolbar({ ...context.globals, ...docsPageGlobals(), ...pinnedGlobals });
  }

  // Docs pages ignore the viewport, so a phone story shown there in its own frame (`phoneStory`) sets the width itself.
  const frame = typeof window === 'undefined' ? null : window.frameElement as HTMLIFrameElement | null;
  if (frame?.id.startsWith('iframe--')) {
    if (context.globals.viewport?.value === 'phone') {
      frame.style.width = '390px';
    }
    else if (context.parameters.desktopFrame) {
      fitDesktopFrame(frame);
    }
  }

  // Docs embeds multiple stories down one scrolling page, so hug content there; fill on Canvas.
  const frameClass = context.viewMode === 'docs' ? 'p-6' : 'min-h-screen';

  return {
    components: { story },
    template: `<div data-sb-surface class="bg-background text-foreground ${frameClass}"><story /></div>`,
  };
};

export default definePreview({
  addons: [addonA11y(), addonDocs(), addonVitest()],

  tags: ['autodocs'],

  // `surface` has no toolbar entry here: `manager.ts` offers it on `Shared/` stories only.
  initialGlobals: {
    surface: 'public',
    theme: 'light',
  },

  globalTypes: {
    theme: {
      description: 'Colour scheme',
      toolbar: {
        title: 'Theme',
        icon: 'circlehollow',
        items: [
          { value: 'light', title: 'Light' },
          { value: 'dark', title: 'Dark' },
        ],
        dynamicTitle: true,
      },
    },
  },

  decorators: [withSurfaceAndTheme],

  parameters: {
    controls: {
      sort: 'requiredFirst',
      matchers: {
        color: /(background|color)$/i,
        date: /Date$/i,
      },
    },

    docs: {
      toc: true,
      codePanel: true,
    },

    viewport: {
      options: {
        phone: { name: 'Phone (390)', styles: { width: '390px', height: '844px' }, type: 'mobile' },
        tablet: { name: 'Tablet (820)', styles: { width: '820px', height: '1180px' }, type: 'tablet' },
        laptop: { name: 'Laptop (1180)', styles: { width: '1180px', height: '800px' }, type: 'desktop' },
        desktop: { name: 'Desktop (1440)', styles: { width: '1440px', height: '900px' }, type: 'desktop' },
      },
    },

    options: {
      storySort: {
        order: [
          'Shared',
          ['Colour System', 'Brand', '*'],
          'Public',
          ['Base', 'Chrome', 'Blocks', 'News', '*'],
          'Admin',
          ['Surface', 'Shell', 'Pages', 'Collections', 'Action window', 'Patterns', 'Forms', ['Types and categories', 'Content', 'People', 'Representation', 'Reservations', 'Learning', 'Other', 'Settings'], 'Features', 'Record pages', 'Seasons', '*'],
        ],
      },
    },

    a11y: {
      // 'todo' globally; design-system primitives and migrated surfaces opt up to 'error'.
      test: 'todo',
    },
  },
});
