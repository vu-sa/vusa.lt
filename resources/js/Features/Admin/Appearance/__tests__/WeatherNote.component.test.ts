import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vite-plus/test';

import WeatherNote from '../weather/WeatherNote.vue';

describe('WeatherNote', () => {
  beforeEach(() => localStorage.clear());

  it('switches to the feels-like temperature on click and remembers it', async () => {
    const weather = { snow: 0, wind: 0, isDay: true, temperature: -4.5, feelsLike: -8.8 };
    const mountNote = () => mount(WeatherNote, { props: { city: 'vilnius', weather } });
    const wrapper = mountNote();
    const temperature = wrapper.get('[data-slot="weather-temperature"]');

    expect(temperature.text()).not.toContain('appearance.weather.feels_like');
    await temperature.trigger('click');
    expect(temperature.text()).toContain('appearance.weather.feels_like');
    expect(mountNote().get('[data-slot="weather-temperature"]').text()).toContain(
      'appearance.weather.feels_like',
    );

    await temperature.trigger('click');
    expect(temperature.text()).not.toContain('appearance.weather.feels_like');
  });

  it('shows the measured temperature when the station reports no feels-like one', () => {
    localStorage.setItem('vusa-season-temperature', 'feels-like');
    const wrapper = mount(WeatherNote, {
      props: {
        city: 'vilnius',
        weather: { snow: 0, wind: 0, isDay: true, temperature: -4.6, feelsLike: null },
      },
    });

    expect(wrapper.find('button[data-slot="weather-temperature"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="weather-temperature"]').text()).toContain('−5°');
  });

  it('names the chosen city, then the temperature, condition and wind', () => {
    const text = mount(WeatherNote, {
      props: {
        city: 'kaunas',
        weather: {
          city: 'kaunas',
          snow: 2,
          condition: 'snow',
          cloudCover: 90,
          wind: 5.6,
          isDay: true,
          temperature: -3.4,
        },
      },
    }).text();

    expect(text).toContain('appearance.city.kaunas');
    expect(text).toContain('−3°');
    expect(text).toContain('appearance.weather.snow');
    expect(text).toContain('appearance.weather.wind');
  });

  it('leaves the condition out rather than showing a raw key when an older payload lacks it', () => {
    const text = mount(WeatherNote, {
      props: { city: 'vilnius', weather: { snow: 0, wind: 0, isDay: true, temperature: 2 } },
    }).text();

    expect(text).not.toContain('undefined');
  });

  it('still offers the city choice when there is no weather to show', () => {
    const wrapper = mount(WeatherNote, { props: { city: 'siauliai', weather: null } });

    expect(wrapper.find('[data-slot="weather-city"]').text()).toContain('appearance.city.siauliai');
  });

  it('names the data source only where asked to', () => {
    const weather = { snow: 0, wind: 0, isDay: true, temperature: 1 };
    const source = (attribution: boolean) =>
      mount(WeatherNote, { props: { city: 'vilnius', weather, attribution } }).find(
        '[data-slot="weather-source"]',
      );

    expect(source(true).attributes('href')).toBe('https://api.meteo.lt/');
    expect(source(false).exists()).toBe(false);
  });
});
