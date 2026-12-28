/** The VU cities a person can follow (see App\Services\CityWeather::CITIES). */
export const WEATHER_CITIES = ['vilnius', 'kaunas', 'siauliai'] as const;
export type WeatherCity = (typeof WEATHER_CITIES)[number];

/** A city's weather as the server reports it (see App\Services\CityWeather). */
export interface CityWeather {
  city?: WeatherCity;
  /** 0 none, 1 light, 2 moderate, 3 heavy snowfall. */
  snow: number;
  /** The same scale for rain; optional like `condition`. */
  rain?: number;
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
export function shownCloudCover(weather: CityWeather | null | undefined): number {
  return weather?.condition === 'clear' ? 0 : (weather?.cloudCover ?? 0);
}
