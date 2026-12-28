import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import SeasonCountdown from '../countdown/SeasonCountdown.vue';
import { useSeasonSnow } from '../useSeasonSnow';

const START = '2026-12-01T00:00:00+02:00';
const time = (wrapper: ReturnType<typeof mount>) =>
  wrapper.find('[data-slot="season-countdown-time"]');

describe('SeasonCountdown', () => {
  beforeEach(() => {
    vi.useFakeTimers();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it.each([
    ['2026-11-26T10:40:00+02:00', 'season.countdown.days_hours_minutes'],
    ['2026-11-30T18:00:00+02:00', 'season.countdown.hours_minutes'],
    ['2026-11-30T23:20:00+02:00', 'season.countdown.minutes'],
  ])('counts down from %s in the right units', (now, key) => {
    vi.setSystemTime(new Date(now));

    expect(time(mount(SeasonCountdown, { props: { startsAt: START } })).text()).toContain(key);
  });

  it('is gone once the season has started', () => {
    vi.setSystemTime(new Date('2026-12-01T00:00:30+02:00'));

    expect(
      mount(SeasonCountdown, { props: { startsAt: START } })
        .find('[data-slot="season-countdown-hero"]')
        .exists(),
    ).toBe(false);
  });

  it('toggles the snow and greens the fir while it falls', async () => {
    vi.setSystemTime(new Date('2026-11-26T10:40:00+02:00'));
    const wrapper = mount(SeasonCountdown, { props: { startsAt: START } });
    const fir = wrapper.find('[data-slot="season-countdown-snow"]');
    const firIsGreen = () => fir.find('svg').classes().includes('fill-(--season-fir-light)');

    await fir.trigger('click');
    expect(useSeasonSnow().gusting.value).toBe(true);
    expect(firIsGreen()).toBe(true);
    expect(fir.attributes('aria-label')).toBe('season.countdown.snow_stop');

    await fir.trigger('click');
    expect(useSeasonSnow().gusting.value).toBe(false);
    expect(firIsGreen()).toBe(false);
    expect(fir.attributes('aria-label')).toBe('season.countdown.snow');
  });
});
