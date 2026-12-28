import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { useUIPreferences } from '@/Composables/useUIPreferences';
import type { PageProps } from '@/Types';

import { resolveBackground } from './backgrounds';
import { useCityWeather } from './weather/useCityWeather';

/** Between light and heavy, so snow that never stops stays easy to work over. */
const CONSTANT_SNOW = 2;

/** The background and what may fall over it, once Automatinis and the background's own limits are applied. */
export function useAppearance() {
  const page = usePage<PageProps>();
  const { background: choice, precipitation: chosenPrecipitation } = useUIPreferences();

  const background = computed(() =>
    resolveBackground(choice.value, page.props.season?.key ?? null),
  );
  const precipitation = computed(() => {
    if (!background.value.scene) {
      return 'off';
    }
    return chosenPrecipitation.value === 'snow' && !background.value.constantSnow
      ? 'weather'
      : chosenPrecipitation.value;
  });

  return { background, precipitation };
}

/** The live weather over the background: how hard it snows and rains, and the wind. Asks for it only while a scene shows. */
export function useBackgroundWeather(enabled: () => boolean = () => true) {
  const { background, precipitation } = useAppearance();
  const { weather } = useCityWeather(() => enabled() && background.value.scene !== null);

  const snow = computed(() => {
    if (precipitation.value === 'snow') {
      return CONSTANT_SNOW;
    }
    return precipitation.value === 'weather' ? (weather.value?.snow ?? 0) : 0;
  });
  const rain = computed(() => (precipitation.value === 'weather' ? (weather.value?.rain ?? 0) : 0));

  return {
    background,
    precipitation,
    weather,
    snow,
    rain,
    wind: computed(() => weather.value?.wind ?? 0),
  };
}
