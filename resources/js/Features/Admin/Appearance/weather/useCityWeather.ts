import { useStorage } from '@vueuse/core';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

import { apiRequest } from '@/Composables/useApi';

import { WEATHER_CITIES, type WeatherCity, type CityWeather } from './types';

/** Matches the server's cache window; asking more often would only return the same answer. */
const REFRESH_MS = 10 * 60 * 1000;

const stored = useStorage<WeatherCity>('vusa-season-tree-city', 'vilnius');
const city = ref<WeatherCity>(WEATHER_CITIES.includes(stored.value) ? stored.value : 'vilnius');
const weather = ref<CityWeather | null>(null);
/** Everyone currently showing the weather; one fetch serves them all. */
const consumers = new Set<() => boolean>();
let timer: ReturnType<typeof setInterval> | null = null;
let listening = false;
let loadedFor: WeatherCity | null = null;
let loadedAt = 0;

const wanted = () => [...consumers].some((enabled) => enabled());
const isHidden = () => typeof document !== 'undefined' && document.visibilityState === 'hidden';

const load = async (force = false) => {
  if (!wanted()) {
    weather.value = null;
    loadedFor = null;
    return;
  }
  if (!force && isHidden()) {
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
    const result = await apiRequest<CityWeather>(
      route('api.v1.admin.weather.show', { city: asked }),
    );
    if (city.value === asked) {
      weather.value = result.ok ? result.data : null;
    }
  } catch {
    if (city.value === asked) {
      weather.value = null;
    }
  }
};

const refresh = () => {
  if (!isHidden()) {
    void load(true);
  }
};

const onVisibilityChange = () => {
  if (!isHidden()) {
    void load();
  }
};

watch(city, () => load(true));

/**
 * The weather the background, Pradžia and the winter tree follow. The city is the viewer's own choice, kept in this browser
 * (Vilnius until they pick another); nothing is stored on the account.
 */
export function useCityWeather(enabled: () => boolean) {
  onMounted(() => {
    consumers.add(enabled);
    timer ??= setInterval(refresh, REFRESH_MS);
    if (!listening && typeof document !== 'undefined') {
      document.addEventListener('visibilitychange', onVisibilityChange);
      listening = true;
    }
    void load();
  });

  onBeforeUnmount(() => {
    consumers.delete(enabled);
    if (consumers.size === 0) {
      loadedFor = null;
      loadedAt = 0;
      weather.value = null;
      if (timer !== null) {
        clearInterval(timer);
        timer = null;
      }
      if (listening && typeof document !== 'undefined') {
        document.removeEventListener('visibilitychange', onVisibilityChange);
        listening = false;
      }
    }
  });

  watch(enabled, () => load());

  const choose = (next: WeatherCity) => {
    city.value = next;
    stored.value = next;
  };

  return { city, weather, choose };
}
