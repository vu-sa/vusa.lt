import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import AnalogClock from '@/Components/Meetings/AnalogClock.vue';

describe('AnalogClock', () => {
  it('draws hour and minute hands for a single time without a span wedge', () => {
    const wrapper = mount(AnalogClock, { props: { time: '15:30' } });

    expect(wrapper.get('[data-hand="hour"]').attributes('transform')).toBe('rotate(105 12 12)');
    expect(wrapper.get('[data-hand="minute"]').attributes('transform')).toBe('rotate(180 12 12)');
    expect(wrapper.find('[data-span]').exists()).toBe(false);
  });

  it('draws a minute-hand wedge when the span is under an hour', () => {
    const wrapper = mount(AnalogClock, { props: { time: '14:00', endTime: '14:15' } });
    const span = wrapper.get('[data-span="minutes"]');

    expect(span.element.tagName.toLowerCase()).toBe('path');
    expect(span.attributes('d')).toBe('M 12 12 L 12 1.5 A 10.5 10.5 0 0 1 22.5 12 Z');
    expect(span.classes()).toContain('fill-brand/20');
  });

  it('uses the large-arc flag for minute spans over 30 minutes', () => {
    const wrapper = mount(AnalogClock, { props: { time: '14:00', endTime: '14:45' } });
    const span = wrapper.get('[data-span="minutes"]');

    expect(span.attributes('d')).toContain('A 10.5 10.5 0 1 1');
  });

  it('draws an hour-hand wedge when the span is an hour or longer', () => {
    const wrapper = mount(AnalogClock, { props: { time: '13:00', endTime: '15:00' } });
    const span = wrapper.get('[data-span="hours"]');

    expect(span.element.tagName.toLowerCase()).toBe('path');
    expect(span.classes()).toContain('fill-foreground/15');
  });

  it('draws a full circle for a 12-hour or longer span and ignores non-positive spans', () => {
    const full = mount(AnalogClock, { props: { time: '08:00', endTime: '20:00' } });
    expect(full.get('[data-span="hours"]').element.tagName.toLowerCase()).toBe('circle');

    const zero = mount(AnalogClock, { props: { time: '14:00', endTime: '14:00' } });
    expect(zero.find('[data-span]').exists()).toBe(false);
  });
});
