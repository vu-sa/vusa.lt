/**
 * Server-backed admin UI preferences (users.ui_preferences, shared as auth.user.ui_preferences).
 */

import {
  ref,
  computed,
  provide,
  inject,
  type ComputedRef,
  type InjectionKey,
} from 'vue';
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import { apiRequest } from '@/Composables/apiRequest';
import { safeHref } from '@/Utils/safeHref';
import { resolveActive, type AdminWorkspace } from '@/Composables/useAdminNavigation';
import type { RecentItem } from '@/Composables/useCommandPalette';

import type { PageProps, StoredPage, StoredRecentPage } from '@/Types';

interface UIPreferencesContext {
  seasonalDecorations: ComputedRef<boolean>;
  savingSeasonalDecorations: ComputedRef<boolean>;
  setSeasonalDecorations: (on: boolean) => void;
  seasonalWeather: ComputedRef<boolean>;
  setSeasonalWeather: (on: boolean) => void;
  recentPages: ComputedRef<RecentItem[]>;
  trackVisit: (routeName: string, params?: Record<string, unknown>, title?: string, url?: string) => void;
  clearRecent: () => void;
  /** Pinned (favorited) pages, in user order */
  pinnedPages: ComputedRef<RecentItem[]>;
  isPinned: (item: { routeName?: string; href?: string }) => boolean;
  togglePin: (item: { routeName?: string; href?: string; title?: string }) => void;
}

const UI_PREFERENCES_INJECTION_KEY: InjectionKey<UIPreferencesContext> = Symbol('ui-preferences');

const MAX_RECENT = 15;
const MAX_PINNED = 10;

interface ServerPrefs {
  seasonalDecorations: boolean;
  seasonalWeather: boolean;
  pinned: StoredPage[];
  recent: StoredRecentPage[];
}

function readServerPrefs(): ServerPrefs {
  const prefs = usePage<PageProps>().props.auth?.user?.ui_preferences;

  return {
    seasonalDecorations: prefs?.seasonal_decorations !== false,
    seasonalWeather: prefs?.seasonal_weather !== false,
    pinned: prefs?.pinned_pages ?? [],
    recent: prefs?.recent_pages ?? [],
  };
}

/** Last-resort human label from a route name, e.g. "users.edit" → "Users edit". */
function prettifyRoute(routeName: string): string {
  const last = routeName.split('.').slice(-2).join(' ').replace(/[._-]+/g, ' ').trim();
  return last.charAt(0).toUpperCase() + last.slice(1);
}

function navigationWorkspaces(): AdminWorkspace[] {
  return (usePage().props.adminNavigation?.workspaces ?? []) as AdminWorkspace[];
}

/** Stored recent or pinned pages as navigable items, skipping those whose URL no longer resolves. */
function mapStoredPages(stored: (StoredPage & { visited_at?: string })[], workspaces: AdminWorkspace[]): RecentItem[] {
  const items: RecentItem[] = [];

  for (const entry of stored) {
    // The title captured at store time, else the navigation section the route belongs to.
    const section = entry.title ? undefined : resolveActive(workspaces, entry.route).section;
    const title = entry.title || (section ? $t(section.label) : prettifyRoute(entry.route));

    let href: string | undefined = safeHref(entry.url);
    if (!href) {
      try {
        href = route(entry.route, entry.params ?? {});
      }
      catch {
        href = undefined;
      }
    }

    if (!href) {
      continue;
    }

    items.push({
      // The path (no query string) is the page identity, so the same
      // page never duplicates and query params don't split it.
      id: href,
      type: 'page',
      title,
      href,
      routeName: entry.route,
      timestamp: entry.visited_at ? (Date.parse(entry.visited_at) || Date.now()) : Date.now(),
    });
  }

  return items;
}

function persist(routeName: string, body: Record<string, unknown>): void {
  if (typeof window === 'undefined') {
    return;
  }
  void apiRequest(route(routeName), { method: 'PATCH', body }).catch(() => {});
}

/**
 * Creates the UI preferences provider context (call in AdminLayout).
 */
export function createUIPreferencesProvider(): UIPreferencesContext {
  const server = readServerPrefs();
  const seasonalDecorationsRaw = ref(server.seasonalDecorations);
  const seasonalDecorations = computed(() => seasonalDecorationsRaw.value);
  const savingDecorations = ref(false);
  let savedDecorations = server.seasonalDecorations;
  const seasonalWeatherRaw = ref(server.seasonalWeather);
  const seasonalWeather = computed(() => seasonalWeatherRaw.value !== false);
  const savingWeather = ref(false);
  let savedWeather = server.seasonalWeather;

  const setSeasonalDecorations = async (on: boolean) => {
    seasonalDecorationsRaw.value = on;
    if (savingDecorations.value) {
      return;
    }

    savingDecorations.value = true;
    do {
      const requested = seasonalDecorationsRaw.value;
      const result = await apiRequest(route('api.v1.admin.user-preferences.update'), {
        method: 'PATCH',
        body: { seasonal_decorations: requested },
      }).catch(() => null);
      if (result?.ok) {
        savedDecorations = requested;
      }
      else if (seasonalDecorationsRaw.value === requested) {
        seasonalDecorationsRaw.value = savedDecorations;
        break;
      }
    } while (seasonalDecorationsRaw.value !== savedDecorations);
    savingDecorations.value = false;
  };

  const setSeasonalWeather = async (on: boolean) => {
    seasonalWeatherRaw.value = on;
    if (savingWeather.value) {
      return;
    }

    savingWeather.value = true;
    do {
      const requested = seasonalWeatherRaw.value;
      const result = await apiRequest(route('api.v1.admin.user-preferences.update'), {
        method: 'PATCH',
        body: { seasonal_weather: requested },
      }).catch(() => null);
      if (result?.ok) {
        savedWeather = requested;
      }
      else if (seasonalWeatherRaw.value === requested) {
        seasonalWeatherRaw.value = savedWeather;
        break;
      }
    } while (seasonalWeatherRaw.value !== savedWeather);
    savingWeather.value = false;
  };

  // Recently visited — local mirror, seeded from server, kept in sync optimistically.
  const recentRaw = ref<StoredRecentPage[]>([...server.recent]);

  // Pinned pages — local mirror, seeded from server, kept in sync optimistically.
  const pinnedRaw = ref<StoredPage[]>([...server.pinned]);

  const recentPages = computed<RecentItem[]>(() => mapStoredPages(recentRaw.value, navigationWorkspaces()));

  const pinnedPages = computed<RecentItem[]>(() => mapStoredPages(pinnedRaw.value, navigationWorkspaces()));

  const pinnedIdentity = (e: StoredPage) =>
    e.url ?? `${e.route}|${JSON.stringify(e.params ?? {})}`;

  const isPinned = (item: { routeName?: string; href?: string }): boolean => {
    if (!item.routeName && !item.href) {
      return false;
    }
    const target = item.href ?? `${item.routeName}|${JSON.stringify({})}`;
    return pinnedRaw.value.some((e) => {
      if (item.href && e.url) {
        return e.url === item.href;
      }
      return pinnedIdentity(e) === target;
    });
  };

  const persistPinned = () => {
    persist('api.v1.admin.user-preferences.update', { pinned_pages: [...pinnedRaw.value] });
  };

  const togglePin = (item: { routeName?: string; href?: string; title?: string }) => {
    if (!item.routeName) {
      return;
    }

    const already = isPinned(item);
    if (already) {
      pinnedRaw.value = pinnedRaw.value.filter((e) => {
        if (item.href && e.url) {
          return e.url !== item.href;
        }
        return pinnedIdentity(e) !== (item.href ?? `${item.routeName}|${JSON.stringify({})}`);
      });
    }
    else {
      pinnedRaw.value = [
        { route: item.routeName, params: {}, title: item.title ?? null, url: item.href ?? null },
        ...pinnedRaw.value,
      ].slice(0, MAX_PINNED);
    }

    persistPinned();
  };

  const trackVisit = (
    routeName: string,
    params: Record<string, unknown> = {},
    title?: string,
    url?: string,
  ) => {
    if (typeof window === 'undefined' || !routeName) {
      return;
    }

    // Never record the public catch-all 'page' route for admin paths
    if (routeName === 'page' && (url?.startsWith('/mano') || window.location.pathname.startsWith('/mano'))) {
      return;
    }

    // Identity is the path when known (query string excluded, so the same
    // page is never stored twice); otherwise route+params.
    const identity = (e: StoredRecentPage) =>
      e.url ?? `${e.route}|${JSON.stringify(e.params ?? {})}`;
    const newIdentity = url ?? `${routeName}|${JSON.stringify(params)}`;

    // Optimistic local update (instant feedback in the palette).
    recentRaw.value = [
      { route: routeName, params, title, url, visited_at: new Date().toISOString() },
      ...recentRaw.value.filter(e => identity(e) !== newIdentity),
    ].slice(0, MAX_RECENT);

    // One small request per real navigation — persisted immediately so it
    // survives a full page load.
    persist('api.v1.admin.user-preferences.trackRecentPage', { route: routeName, params, title, url });
  };

  const clearRecent = () => {
    recentRaw.value = [];
    persist('api.v1.admin.user-preferences.trackRecentPage', { clear: true });
  };

  const context: UIPreferencesContext = {
    seasonalDecorations,
    savingSeasonalDecorations: computed(() => savingDecorations.value),
    setSeasonalDecorations,
    seasonalWeather,
    setSeasonalWeather,
    recentPages,
    trackVisit,
    clearRecent,
    pinnedPages,
    isPinned,
    togglePin,
  };

  provide(UI_PREFERENCES_INJECTION_KEY, context);

  return context;
}

/**
 * Use the UI preferences from any component.
 * Falls back gracefully (no-op) if no provider exists.
 */
export function useUIPreferences(): UIPreferencesContext {
  const context = inject(UI_PREFERENCES_INJECTION_KEY, null);

  if (!context) {
    // Guests (the login page) have no preferences to provide; everything falls back to on.
    if (import.meta.env.DEV && usePage().props.auth?.user) {
      console.warn('useUIPreferences: No provider found. Make sure AdminLayout uses createUIPreferencesProvider.');
    }

    const noop = () => {};

    return {
      seasonalDecorations: computed(() => true),
      savingSeasonalDecorations: computed(() => false),
      setSeasonalDecorations: noop,
      seasonalWeather: computed(() => true),
      setSeasonalWeather: noop,
      recentPages: computed(() => []) as ComputedRef<RecentItem[]>,
      trackVisit: noop,
      clearRecent: noop,
      pinnedPages: computed(() => []) as ComputedRef<RecentItem[]>,
      isPinned: () => false,
      togglePin: noop,
    };
  }

  return context;
}
