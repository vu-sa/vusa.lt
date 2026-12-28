import { router } from '@inertiajs/vue3';
import type { DriveStep, PopoverDOM } from 'driver.js';
import { trans as $t } from 'laravel-vue-i18n';
import {
  computed,
  getCurrentInstance,
  h,
  onMounted,
  onUnmounted,
  render,
  watch,
  type Component,
  type WatchStopHandle,
} from 'vue';
import { toast } from 'vue-sonner';

import { useProductTour } from '@/Composables/useProductTour';
import {
  completeProgress,
  globalProgress,
  initProgress,
  isInitialized,
} from '@/Composables/useTutorialProgress';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import type { ThumbnailOrnament } from '../SeasonTreeThumbnail.vue';
import { useSeason } from '../useSeason';

/** Pradžia's own tour comes first: a new member never gets two at once. */
export const WELCOME_TOUR_ID = 'admin-welcome-v2';

/** Quiet pages and open modals where even an announcement toast stays out of the way. */
const QUIET_PAGES =
  '[data-slot="form-page"], [data-slot="sheet-form"], [data-slot="workbench"], [role="dialog"]';

const FIR_BUTTON = '[data-slot="season-settings-open"]';

const firButtonVisible = () =>
  [...document.querySelectorAll(FIR_BUTTON)].some((el) => el.getClientRects().length > 0);

/** Lets the shell and toaster settle before showing the first-visit toast. */
const START_DELAY_MS = 1000;

/** Only open kinds (plus Klėja for the preview thumbnail). */
const DRESSED_TREE: ThumbnailOrnament[] = Array.from({ length: 18 }, (_, i) => {
  const kinds = [
    'bulb',
    'straw',
    'bulb-vusa',
    'paper-star',
    'ceramic-bell',
    'logo-turtle',
    'wood-bird',
    'felt-mitten',
  ] as const;
  const colors = ['#d94a3d', '#3f86c9', '#e0a03a', '#5aa469'];
  const kind = kinds[i % kinds.length] ?? 'bulb';
  const row = Math.floor(i / 5);
  const half = 0.08 + row * 0.05;
  return {
    kind,
    color:
      kind === 'bulb'
        ? (colors[i % colors.length] ?? null)
        : kind === 'bulb-vusa'
          ? '#bb061e'
          : null,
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
function switchRow(item: Switch, stops: WatchStopHandle[]): HTMLLabelElement {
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
  stops.push(
    watch(item.value, (on) => {
      input.checked = on;
    }),
  );

  row.append(text, input);
  return row;
}

/**
 * The season's first-visit intro: a persistent, user-dismissible toast (no auto-dismiss timer)
 * with a button that opens the multi-step tour dialogs.
 */
export function useSeasonIntro() {
  const { season, decorationsOn } = useSeason();
  const appContext = getCurrentInstance()?.appContext ?? null;
  const drawn: HTMLElement[] = [];
  const switchWatchers: WatchStopHandle[] = [];

  const clearDrawings = () => {
    drawn.splice(0).forEach((el) => render(null, el));
    switchWatchers.splice(0).forEach((stop) => stop());
  };

  /** One of the season's own drawings above the dialog's title, loaded only when the tour runs. */
  const illustrate =
    (load: () => Promise<{ default: Component }>, props: () => Record<string, unknown>) =>
    (popover: PopoverDOM) => {
      clearDrawings();
      const art = document.createElement('div');
      art.className = 'season-intro-art';
      art.setAttribute('aria-hidden', 'true');
      popover.title.before(art);
      drawn.push(art);
      void load()
        .then(({ default: drawing }) => {
          if (!art.isConnected) {
            return;
          }
          const vnode = h(drawing, props());
          vnode.appContext = appContext;
          render(vnode, art);
        })
        .catch(() => {});
    };
  const { seasonalDecorations, setSeasonalDecorations } = useUIPreferences();

  const tourId = computed(() =>
    season.value ? `season-${season.value.key}-${season.value.year}` : 'season-none',
  );

  const switches = (): Switch[] => [
    {
      key: 'seasonal-decorations',
      label: $t('season.decorations'),
      description: $t('season.decorations_description'),
      value: () => seasonalDecorations.value,
      set: setSeasonalDecorations,
    },
  ];

  const withSwitches = (popover: PopoverDOM) => {
    clearDrawings();
    const box = document.createElement('div');
    box.className = 'season-intro-switches';
    box.append(...switches().map((item) => switchRow(item, switchWatchers)));
    popover.description.after(box);
  };

  let closeActiveTour = () => {};

  const withTreeLink = (popover: PopoverDOM) => {
    clearDrawings();
    const link = document.createElement('a');
    link.className = 'season-intro-link';
    const href = route('seasonTree.show');
    link.href = href;
    link.textContent = $t('season.intro.open_tree');
    link.addEventListener('click', (event) => {
      event.preventDefault();
      closeActiveTour();
      router.visit(href);
    });
    popover.description.after(link);
  };

  const steps = (): DriveStep[] => {
    const locked = season.value?.treeLocked === true;
    return [
      {
        popover: {
          title: $t('season.intro.welcome_title'),
          description: $t('season.intro.welcome'),
          onPopoverRender: withSwitches,
        },
      },
      {
        popover: {
          title: $t('season.intro.tree_title'),
          description: $t(locked ? 'season.intro.tree_locked' : 'season.intro.tree'),
          onPopoverRender: illustrate(
            () => import('../SeasonTreeThumbnail.vue'),
            () => ({ label: $t('season.card.title'), ornaments: DRESSED_TREE, snow: 0.3 }),
          ),
        },
      },
      ...(!locked
        ? [
            {
              popover: {
                title: $t('season.intro.ornament_title'),
                description: $t('season.intro.ornament'),
                onPopoverRender: illustrate(
                  () => import('../tree/panel/OrnamentBox.vue'),
                  () => ({ kind: 'bulb-vusa', color: '#bb061e' }),
                ),
              },
            },
          ]
        : []),
      {
        popover: {
          title: $t('season.intro.calendar_title'),
          description: $t('season.intro.calendar'),
          onPopoverRender: illustrate(
            () => import('../tree/calendar/AdventHouseIcon.vue'),
            () => ({ today: null }),
          ),
        },
      },
      {
        // On phones the fir button sits in the menu, so the last dialog is centred instead of dropped.
        ...(firButtonVisible() ? { element: FIR_BUTTON } : {}),
        popover: {
          title: $t('season.intro.always_title'),
          description: $t('season.intro.always'),
          onPopoverRender: withTreeLink,
        },
      },
    ];
  };

  const { startTour, closeTour } = useProductTour({ tourId: tourId.value, steps });
  closeActiveTour = closeTour;

  /** In season, decorations still on, Pradžia's tour seen, this one not yet, and not over a form or open dialog. */
  const shouldStart = () => {
    if (!isInitialized()) {
      initProgress();
    }
    return (
      decorationsOn.value &&
      Boolean(globalProgress.value[WELCOME_TOUR_ID]) &&
      !globalProgress.value[tourId.value] &&
      document.querySelector(QUIET_PAGES) === null
    );
  };

  let timer: ReturnType<typeof setTimeout> | null = null;
  let shownToastId: string | null = null;
  let dismissedByProgram = false;

  const showToast = () => {
    const id = tourId.value;
    shownToastId = id;
    dismissedByProgram = false;
    const locked = season.value?.treeLocked === true;
    toast($t('season.intro.welcome_title'), {
      id,
      description: $t(locked ? 'season.intro.toast_locked' : 'season.intro.toast'),
      duration: Infinity,
      closeButton: true,
      action: {
        label: $t('season.intro.toast_action'),
        onClick: () => {
          dismissedByProgram = true;
          toast.dismiss(id);
          shownToastId = null;
          void startTour(true);
        },
      },
      onDismiss: () => {
        shownToastId = null;
        if (!dismissedByProgram) {
          void completeProgress(id, 'Failed to sync season intro dismissal:');
        }
      },
    });
  };

  onMounted(() => {
    if (!season.value) {
      return;
    }
    timer = setTimeout(() => {
      if (shouldStart()) {
        showToast();
      }
    }, START_DELAY_MS);
  });

  onUnmounted(() => {
    if (timer) {
      clearTimeout(timer);
    }
    if (shownToastId !== null) {
      dismissedByProgram = true;
      toast.dismiss(shownToastId);
      shownToastId = null;
    }
    clearDrawings();
  });

  return { tourId, steps, shouldStart, startTour };
}
