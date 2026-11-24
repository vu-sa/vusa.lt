import type { DriveStep, PopoverDOM } from 'driver.js';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, onUnmounted } from 'vue';

import { useProductTour } from '@/Composables/useProductTour';
import { globalProgress, initProgress, isInitialized } from '@/Composables/useTutorialProgress';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import { useSeason } from '../useSeason';

/** Pradžia's own tour comes first: a new member never gets two at once. */
export const WELCOME_TOUR_ID = 'admin-welcome-v2';

/** The same quiet pages `seasonal.css` keeps undecorated. */
const QUIET_PAGES = '[data-slot="form-page"], [data-slot="sheet-form"], [data-slot="workbench"]';

const FIR_BUTTON = '[data-slot="season-settings-open"]';

const firButtonVisible = () => [...document.querySelectorAll(FIR_BUTTON)].some(el => el.getClientRects().length > 0);

/** Lets the shell and the first cards settle before driver.js measures them, as on Pradžia. */
const START_DELAY_MS = 1000;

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
    const box = document.createElement('div');
    box.className = 'season-intro-switches';
    box.append(...switches().map(switchRow));
    popover.description.after(box);
  };

  const withTreeLink = (popover: PopoverDOM) => {
    const link = document.createElement('a');
    link.className = 'season-intro-link';
    link.href = route('seasonTree.show');
    link.textContent = $t('season.intro.open_tree');
    popover.description.after(link);
  };

  const steps = (): DriveStep[] => [
    { popover: { title: $t('season.intro.welcome_title'), description: $t('season.intro.welcome'), onPopoverRender: withSwitches } },
    { popover: { title: $t('season.intro.tree_title'), description: $t('season.intro.tree') } },
    { popover: { title: $t('season.intro.ornament_title'), description: $t('season.intro.ornament') } },
    { popover: { title: $t('season.intro.calendar_title'), description: $t('season.intro.calendar') } },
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
  });

  return { tourId, steps, shouldStart };
}
