import { useStorage } from '@vueuse/core';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

import { SEASON_CITIES, type SeasonCity, type SeasonWeather } from './types';

/** Matches the server's cache window; asking more often would only return the same answer. */
const REFRESH_MS = 15 * 60 * 1000;

const stored = useStorage<SeasonCity>('vusa-season-tree-city', 'vilnius');
const city = ref<SeasonCity>(SEASON_CITIES.includes(stored.value) ? stored.value : 'vilnius');
const weather = ref<SeasonWeather | null>(null);
/** Everyone currently showing the weather; one fetch serves them all. */
const consumers = new Set<() => boolean>();
let timer: ReturnType<typeof setInterval> | null = null;
let loadedFor: SeasonCity | null = null;
let loadedAt = 0;

const wanted = () => [...consumers].some((enabled) => enabled());

const load = async (force = false) => {
  if (!wanted()) {
    weather.value = null;
    loadedFor = null;
    return;
  }
  // The shell and the tree page both mount: the second asks within the window and gets the cached answer.
  if (!force && loadedFor === city.value && Date.now() - loadedAt < REFRESH_MS) {
    return;
  }
  const asked = city.value;
  loadedFor = asked;
  loadedAt = Date.now();
  try {
    const response = await fetch(route('api.v1.admin.seasonTree.weather', { city: asked }), {
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    const payload = (await response.json()) as { success?: boolean; data?: SeasonWeather | null };
    if (city.value === asked) {
      weather.value = response.ok && payload.success ? payload.data ?? null : null;
    }
  }
  catch {
    // No weather is fine: the snow simply stays away.
    weather.value = null;
  }
};

watch(city, () => load(true));

/**
 * The weather the season follows. The city is the viewer's own choice, kept in this browser
 * (Vilnius until they pick another); nothing is stored on the account.
 */
export function useSeasonWeather(enabled: () => boolean) {
  onMounted(() => {
    consumers.add(enabled);
    timer ??= setInterval(() => load(true), REFRESH_MS);
    load();
  });

  onBeforeUnmount(() => {
    consumers.delete(enabled);
    if (consumers.size === 0 && timer !== null) {
      clearInterval(timer);
      timer = null;
    }
  });

  watch(enabled, () => load());

  const choose = (next: SeasonCity) => {
    city.value = next;
    stored.value = next;
  };

  return { city, weather, choose };
}
