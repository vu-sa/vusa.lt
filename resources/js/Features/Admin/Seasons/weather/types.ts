/** The VU cities the tree can follow (see App\Services\CityWeather::CITIES). */
export const SEASON_CITIES = ['vilnius', 'kaunas', 'siauliai'] as const;
export type SeasonCity = (typeof SEASON_CITIES)[number];

/** A city's weather as the server reports it (see App\Services\CityWeather). */
export interface SeasonWeather {
  city?: SeasonCity;
  /** 0 none, 1 light, 2 moderate, 3 heavy snowfall. */
  snow: number;
  /** Optional so an older cached payload without it still renders. */
  condition?: 'clear' | 'cloudy' | 'fog' | 'rain' | 'snow';
  /** 0–100 % of the sky. */
  cloudCover?: number;
  /** m/s */
  wind: number;
  isDay: boolean;
  temperature: number;
  feelsLike?: number | null;
}

/** The cloud cover the sky draws: none when the weather reads clear (giedra), so the sky matches its label. */
export function shownCloudCover(weather: SeasonWeather | null | undefined): number {
  return weather?.condition === 'clear' ? 0 : weather?.cloudCover ?? 0;
}
