import type { DriveStep, PopoverDOM } from 'driver.js';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, getCurrentInstance, h, onMounted, onUnmounted, render, type Component } from 'vue';

import { useProductTour } from '@/Composables/useProductTour';
import { globalProgress, initProgress, isInitialized } from '@/Composables/useTutorialProgress';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import type { ThumbnailOrnament } from '../SeasonTreeThumbnail.vue';
import { useSeason } from '../useSeason';

/** Pradžia's own tour comes first: a new member never gets two at once. */
export const WELCOME_TOUR_ID = 'admin-welcome-v2';

/** The same quiet pages `seasonal.css` keeps undecorated. */
const QUIET_PAGES = '[data-slot="form-page"], [data-slot="sheet-form"], [data-slot="workbench"]';

const FIR_BUTTON = '[data-slot="season-settings-open"]';

const firButtonVisible = () => [...document.querySelectorAll(FIR_BUTTON)].some(el => el.getClientRects().length > 0);

/** Lets the shell and the first cards settle before driver.js measures them, as on Pradžia. */
const START_DELAY_MS = 1000;

/** Only open kinds: a locked calendar logo here would give the surprise away. */
const DRESSED_TREE: ThumbnailOrnament[] = Array.from({ length: 18 }, (_, i) => {
  const kinds = ['bulb', 'straw', 'bulb-vusa', 'paper-star', 'ceramic-bell', 'logo-turtle', 'wood-bird', 'felt-mitten'] as const;
  const colors = ['#d94a3d', '#3f86c9', '#e0a03a', '#5aa469'];
  const kind = kinds[i % kinds.length] ?? 'bulb';
  const row = Math.floor(i / 5);
  const half = 0.08 + row * 0.05;
  return {
    kind,
    color: kind === 'bulb' ? colors[i % colors.length] ?? null : kind === 'bulb-vusa' ? '#bb061e' : null,
    string_length: 36 + ((i * 7) % 24),
    x: 0.5 - half + ((i % 5) / 4) * half * 2,
    y: 0.32 + row * 0.13,
  };
});

interface Switch {
  key: string;
  label: string;
  description: string;
  value: () => boolean;
  set: (on: boolean) => void;
}

/**
 * One native checkbox row. The popover lives outside the Vue tree, so these call the preference
 * setters captured in setup rather than mounting `CheckControl` there.
 */
function switchRow(item: Switch): HTMLLabelElement {
  const row = document.createElement('label');
  row.className = 'season-intro-switch';
  row.dataset.preference = item.key;

  const text = document.createElement('span');
  const title = document.createElement('span');
  title.className = 'season-intro-switch-title';
  title.textContent = item.label;
  const description = document.createElement('span');
  description.className = 'season-intro-switch-description';
  description.textContent = item.description;
  text.append(title, description);

  const input = document.createElement('input');
  input.type = 'checkbox';
  input.checked = item.value();
  input.addEventListener('change', () => item.set(input.checked));

  row.append(text, input);
  return row;
}

/** The season's first-visit tour: a few dialogs, the switches in the first, the tree at the end. */
export function useSeasonIntro() {
  const { season, decorationsOn } = useSeason();
  const appContext = getCurrentInstance()?.appContext ?? null;
  const drawn: HTMLElement[] = [];

  const clearDrawings = () => {
    drawn.splice(0).forEach(el => render(null, el));
  };

  /** One of the season's own drawings above the dialog's title, loaded only when the tour runs. */
  const illustrate = (load: () => Promise<{ default: Component }>, props: () => Record<string, unknown>) => (popover: PopoverDOM) => {
    clearDrawings();
    const art = document.createElement('div');
    art.className = 'season-intro-art';
    art.setAttribute('aria-hidden', 'true');
    popover.title.before(art);
    drawn.push(art);
    void load().then(({ default: drawing }) => {
      if (!art.isConnected) {
        return;
      }
      const vnode = h(drawing, props());
      vnode.appContext = appContext;
      render(vnode, art);
    });
  };
  const { seasonalDecorations, setSeasonalDecorations, seasonalWeather, setSeasonalWeather } = useUIPreferences();

  const tourId = computed(() => (season.value ? `season-${season.value.key}-${season.value.year}` : 'season-none'));

  const switches = (): Switch[] => [
    {
      key: 'seasonal-decorations',
      label: $t('season.decorations'),
      description: $t('season.decorations_description'),
      value: () => seasonalDecorations.value,
      set: setSeasonalDecorations,
    },
    {
      key: 'seasonal-weather',
      label: $t('season.weather'),
      description: $t('season.weather_description'),
      value: () => seasonalWeather.value,
      set: setSeasonalWeather,
    },
  ];

  const withSwitches = (popover: PopoverDOM) => {
    clearDrawings();
    const box = document.createElement('div');
    box.className = 'season-intro-switches';
    box.append(...switches().map(switchRow));
    popover.description.after(box);
  };

  const withTreeLink = (popover: PopoverDOM) => {
    clearDrawings();
    const link = document.createElement('a');
    link.className = 'season-intro-link';
    link.href = route('seasonTree.show');
    link.textContent = $t('season.intro.open_tree');
    popover.description.after(link);
  };

  const steps = (): DriveStep[] => [
    { popover: { title: $t('season.intro.welcome_title'), description: $t('season.intro.welcome'), onPopoverRender: withSwitches } },
    {
      popover: {
        title: $t('season.intro.tree_title'),
        description: $t('season.intro.tree'),
        onPopoverRender: illustrate(() => import('../SeasonTreeThumbnail.vue'), () => ({ label: $t('season.card.title'), ornaments: DRESSED_TREE, snow: 0.3 })),
      },
    },
    {
      popover: {
        title: $t('season.intro.ornament_title'),
        description: $t('season.intro.ornament'),
        onPopoverRender: illustrate(() => import('../tree/panel/OrnamentBox.vue'), () => ({ kind: 'bulb-vusa', color: '#bb061e' })),
      },
    },
    {
      popover: {
        title: $t('season.intro.calendar_title'),
        description: $t('season.intro.calendar'),
        onPopoverRender: illustrate(() => import('../tree/calendar/AdventHouseIcon.vue'), () => ({ today: null })),
      },
    },
    {
      // On phones the fir button sits in the menu, so the last dialog is centred instead of dropped.
      ...(firButtonVisible() ? { element: FIR_BUTTON } : {}),
      popover: { title: $t('season.intro.always_title'), description: $t('season.intro.always'), onPopoverRender: withTreeLink },
    },
  ];

  const { startTour } = useProductTour({ tourId: tourId.value, steps });

  /** In season, decorations still on, Pradžia's tour seen, this one not yet, and not over a form. */
  const shouldStart = () => {
    if (!isInitialized()) {
      initProgress();
    }
    return decorationsOn.value
      && Boolean(globalProgress.value[WELCOME_TOUR_ID])
      && !globalProgress.value[tourId.value]
      && document.querySelector(QUIET_PAGES) === null;
  };

  let timer: ReturnType<typeof setTimeout> | null = null;

  onMounted(() => {
    if (!season.value) {
      return;
    }
    timer = setTimeout(() => {
      if (shouldStart()) {
        void startTour(true);
      }
    }, START_DELAY_MS);
  });

  onUnmounted(() => {
    if (timer) {
      clearTimeout(timer);
    }
    clearDrawings();
  });

  return { tourId, steps, shouldStart };
}
