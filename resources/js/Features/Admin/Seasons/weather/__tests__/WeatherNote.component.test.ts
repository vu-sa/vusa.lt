import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';

import WeatherNote from '../WeatherNote.vue';

describe('WeatherNote', () => {
  it('names the chosen city, then the temperature, condition and wind', () => {
    const text = mount(WeatherNote, {
      props: { city: 'kaunas', weather: { city: 'kaunas', snow: 2, condition: 'snow', cloudCover: 90, wind: 5.6, isDay: true, temperature: -3.4 } },
    }).text();

    expect(text).toContain('season.tree.city_kaunas');
    expect(text).toContain('−3°');
    expect(text).toContain('season.tree.weather_snow');
    expect(text).toContain('season.tree.weather_wind');
  });

  it('leaves the condition out rather than showing a raw key when an older payload lacks it', () => {
    const text = mount(WeatherNote, { props: { city: 'vilnius', weather: { snow: 0, wind: 0, isDay: true, temperature: 2 } } }).text();

    expect(text).not.toContain('undefined');
  });

  it('still offers the city choice when there is no weather to show', () => {
    const wrapper = mount(WeatherNote, { props: { city: 'siauliai', weather: null } });

    expect(wrapper.find('[data-slot="weather-city"]').text()).toContain('season.tree.city_siauliai');
  });
});
