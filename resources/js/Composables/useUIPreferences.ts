/**
 * Server-backed admin UI preferences (users.ui_preferences, shared as auth.user.ui_preferences).
 */

import { router, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import {
  ref,
  shallowRef,
  computed,
  provide,
  inject,
  watch,
  type ComputedRef,
  type InjectionKey,
} from 'vue';

import { apiRequest } from '@/Composables/apiRequest';
import { resolveActive, type AdminWorkspace } from '@/Composables/useAdminNavigation';
import type { RecentItem } from '@/Composables/useCommandPalette';
import { setSmoothEffects } from '@/Composables/useEffectFrames';
import type { PageProps, StoredPage, StoredRecentPage } from '@/Types';
import type { AnimationPace, AppBackground, AppPrecipitation, HeroHeight } from '@/Types/enums';
import { safeHref } from '@/Utils/safeHref';

interface UIPreferencesContext {
  seasonalDecorations: ComputedRef<boolean>;
  savingSeasonalDecorations: ComputedRef<boolean>;
  setSeasonalDecorations: (on: boolean) => void;
  background: ComputedRef<`${AppBackground}`>;
  setBackground: (background: `${AppBackground}`) => void;
  precipitation: ComputedRef<`${AppPrecipitation}`>;
  setPrecipitation: (precipitation: `${AppPrecipitation}`) => void;
  /** How smoothly decoration that never ends moves (`useEffectFrames`). */
  animations: ComputedRef<`${AnimationPace}`>;
  setAnimations: (animations: `${AnimationPace}`) => void;
  /** The weather beside Pradžia's date. */
  heroWeather: ComputedRef<boolean>;
  setHeroWeather: (on: boolean) => void;
  heroHeight: ComputedRef<`${HeroHeight}`>;
  setHeroHeight: (height: `${HeroHeight}`) => void;
  /** `auto` or a photo's key (App\Services\Appearance\HeroPhotos). */
  heroPhoto: ComputedRef<string>;
  setHeroPhoto: (key: string) => void;
  recentPages: ComputedRef<RecentItem[]>;
  trackVisit: (
    routeName: string,
    params?: Record<string, unknown>,
    title?: string,
    url?: string,
  ) => void;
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
  background: `${AppBackground}`;
  precipitation: `${AppPrecipitation}`;
  animations: `${AnimationPace}`;
  heroWeather: boolean;
  heroHeight: `${HeroHeight}`;
  heroPhoto: string;
  pinned: StoredPage[];
  recent: StoredRecentPage[];
}

function readServerPrefs(): ServerPrefs {
  const prefs = usePage<PageProps>().props.auth?.user?.ui_preferences;

  return {
    seasonalDecorations: prefs?.seasonal_decorations !== false,
    background: prefs?.background ?? 'auto',
    precipitation: prefs?.precipitation ?? 'weather',
    animations: prefs?.animations ?? 'saving',
    heroWeather: prefs?.hero_weather !== false,
    heroHeight: prefs?.hero_height ?? 'low',
    heroPhoto: prefs?.hero_photo ?? 'auto',
    pinned: prefs?.pinned_pages ?? [],
    recent: prefs?.recent_pages ?? [],
  };
}

/** Last-resort human label from a route name, e.g. "users.edit" → "Users edit". */
function prettifyRoute(routeName: string): string {
  const last = routeName
    .split('.')
    .slice(-2)
    .join(' ')
    .replace(/[._-]+/g, ' ')
    .trim();
  return last.charAt(0).toUpperCase() + last.slice(1);
}

function navigationWorkspaces(): AdminWorkspace[] {
  return (usePage().props.adminNavigation?.workspaces ?? []) as AdminWorkspace[];
}

/** Stored recent or pinned pages as navigable items, skipping those whose URL no longer resolves. */
function mapStoredPages(
  stored: (StoredPage & { visited_at?: string })[],
  workspaces: AdminWorkspace[],
): RecentItem[] {
  const items: RecentItem[] = [];

  for (const entry of stored) {
    // The title captured at store time, else the navigation section the route belongs to.
    const section = entry.title ? undefined : resolveActive(workspaces, entry.route).section;
    const title = entry.title || (section ? $t(section.label) : prettifyRoute(entry.route));

    let href: string | undefined = safeHref(entry.url);
    if (!href) {
      try {
        href = route(entry.route, entry.params ?? {});
      } catch {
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
      timestamp: entry.visited_at ? Date.parse(entry.visited_at) || Date.now() : Date.now(),
    });
  }

  return items;
}

function persist(routeName: string, body: Record<string, unknown>): void {
  if (typeof window === 'undefined') {
    return;
  }
  void apiRequest(route(routeName), {
    method: 'PATCH',
    body,
    invalidatesCache: false,
  }).catch(() => {});
}

/**
 * One choice, applied at once and saved behind it. Changes made while a save runs go out after it,
 * and a refused save returns to the last saved value.
 */
function savedPreference<T extends string | boolean>(
  key: string,
  initial: T,
  onSaved?: () => void,
) {
  const current = shallowRef<T>(initial);
  const saving = ref(false);
  let saved = initial;

  const set = async (next: T) => {
    current.value = next;
    if (saving.value) {
      return;
    }

    saving.value = true;
    // A failed request may still have reached the server, so a newer choice always goes out after it.
    let uncertain: boolean;
    do {
      uncertain = false;
      const requested = current.value;
      const result = await apiRequest(route('api.v1.admin.user-preferences.update'), {
        method: 'PATCH',
        body: { [key]: requested },
        invalidatesCache: false,
      }).catch(() => null);
      if (result?.ok) {
        saved = requested;
        onSaved?.();
      } else if (current.value === requested) {
        current.value = saved;
        break;
      } else {
        uncertain = true;
      }
    } while (uncertain || current.value !== saved);
    saving.value = false;
  };

  return { value: computed(() => current.value), saving: computed(() => saving.value), set };
}

/** Pradžia arrives with its photo, so a copy prefetched before the change would show the old one. */
function refreshHeroPhoto(): void {
  router.flushAll();
  if (usePage().component === 'Admin/ShowAdminHome') {
    router.reload({ only: ['heroImage'] });
  }
}

/**
 * Creates the UI preferences provider context (call in AdminLayout).
 */
export function createUIPreferencesProvider(): UIPreferencesContext {
  const server = readServerPrefs();
  const decorations = savedPreference('seasonal_decorations', server.seasonalDecorations);
  const background = savedPreference('background', server.background);
  const precipitation = savedPreference('precipitation', server.precipitation);
  const animations = savedPreference('animations', server.animations);
  watch(animations.value, (pace) => setSmoothEffects(pace === 'smooth'), { immediate: true });
  const heroWeather = savedPreference('hero_weather', server.heroWeather);
  const heroHeight = savedPreference('hero_height', server.heroHeight);
  const heroPhoto = savedPreference('hero_photo', server.heroPhoto, refreshHeroPhoto);

  // Recently visited — local mirror, seeded from server, kept in sync optimistically.
  const recentRaw = ref<StoredRecentPage[]>([...server.recent]);

  // Pinned pages — local mirror, seeded from server, kept in sync optimistically.
  const pinnedRaw = ref<StoredPage[]>([...server.pinned]);

  const recentPages = computed<RecentItem[]>(() =>
    mapStoredPages(recentRaw.value, navigationWorkspaces()),
  );

  const pinnedPages = computed<RecentItem[]>(() =>
    mapStoredPages(pinnedRaw.value, navigationWorkspaces()),
  );

  const pinnedIdentity = (e: StoredPage) => e.url ?? `${e.route}|${JSON.stringify(e.params ?? {})}`;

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
    } else {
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
    if (
      routeName === 'page' &&
      (url?.startsWith('/mano') || window.location.pathname.startsWith('/mano'))
    ) {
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
      ...recentRaw.value.filter((e) => identity(e) !== newIdentity),
    ].slice(0, MAX_RECENT);

    // One small request per real navigation — persisted immediately so it
    // survives a full page load.
    persist('api.v1.admin.user-preferences.trackRecentPage', {
      route: routeName,
      params,
      title,
      url,
    });
  };

  const clearRecent = () => {
    recentRaw.value = [];
    persist('api.v1.admin.user-preferences.trackRecentPage', { clear: true });
  };

  const context: UIPreferencesContext = {
    seasonalDecorations: decorations.value,
    savingSeasonalDecorations: decorations.saving,
    setSeasonalDecorations: decorations.set,
    background: background.value,
    setBackground: background.set,
    precipitation: precipitation.value,
    setPrecipitation: precipitation.set,
    animations: animations.value,
    setAnimations: animations.set,
    heroWeather: heroWeather.value,
    setHeroWeather: heroWeather.set,
    heroHeight: heroHeight.value,
    setHeroHeight: heroHeight.set,
    heroPhoto: heroPhoto.value,
    setHeroPhoto: heroPhoto.set,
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
      console.warn(
        'useUIPreferences: No provider found. Make sure AdminLayout uses createUIPreferencesProvider.',
      );
    }

    const noop = () => {};

    return {
      seasonalDecorations: computed(() => true),
      savingSeasonalDecorations: computed(() => false),
      setSeasonalDecorations: noop,
      background: computed(() => 'auto' as const),
      setBackground: noop,
      precipitation: computed(() => 'weather' as const),
      setPrecipitation: noop,
      animations: computed(() => 'saving' as const),
      setAnimations: noop,
      heroWeather: computed(() => true),
      setHeroWeather: noop,
      heroHeight: computed(() => 'low' as const),
      setHeroHeight: noop,
      heroPhoto: computed(() => 'auto'),
      setHeroPhoto: noop,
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
