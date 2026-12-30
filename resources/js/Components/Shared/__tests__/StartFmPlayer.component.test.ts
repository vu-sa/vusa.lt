import { mount, flushPromises } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { createStartFmProvider, type StartFmContext } from '@/Composables/useStartFm';

import StartFM from '../../Public/Nav/StartFM.vue';
import StartFmPlayer from '../StartFmPlayer.vue';

let radio: StartFmContext;
let wrapper: ReturnType<typeof mount>;

beforeEach(() => {
  vi.spyOn(HTMLMediaElement.prototype, 'play').mockResolvedValue();
  vi.spyOn(HTMLMediaElement.prototype, 'pause').mockImplementation(() => undefined);
  vi.spyOn(HTMLMediaElement.prototype, 'load').mockImplementation(() => undefined);
  wrapper = mount(
    defineComponent({
      setup() {
        radio = createStartFmProvider();
        return () => h('div', [h(StartFM), h(StartFmPlayer)]);
      },
    }),
  );
});

afterEach(() => {
  wrapper.unmount();
  vi.restoreAllMocks();
});

describe('shared START FM player', () => {
  it('starts from the public footer trigger and keeps just one audio element', async () => {
    expect(wrapper.find('[data-slot="start-fm-player"]').exists()).toBe(false);
    const trigger = wrapper.get('button');
    expect(trigger.text()).toBe('Start FM');
    await trigger.trigger('click');
    await flushPromises();
    expect(wrapper.findAll('audio')).toHaveLength(1);
    expect(wrapper.get('[role="status"]').text()).toBe('radio.playing');
    await wrapper.get('button[aria-label="radio.pause"]').trigger('click');
    expect(wrapper.get('[role="status"]').text()).toBe('radio.paused');
  });

  it('shows moving bars while the radio plays, still ones when muted, and none when paused', async () => {
    radio.open();
    await flushPromises();
    const bars = () => wrapper.find('[data-slot="radio-bars"]');
    expect(bars().attributes('data-motion')).toBe('loop');
    radio.toggleMute();
    await flushPromises();
    expect(bars().attributes('data-motion')).toBe('still');
    radio.toggle();
    await flushPromises();
    expect(bars().exists()).toBe(false);
  });

  it('folds into its bars and opens again when they are pressed or the sound stops', async () => {
    radio.open();
    await flushPromises();
    const player = () => wrapper.get('[data-slot="start-fm-player"]');
    const bars = () => wrapper.get('[data-slot="start-fm-bars"]');
    expect(bars().attributes()).toHaveProperty('inert');
    await wrapper.get('[data-slot="start-fm-fold"]').trigger('click');
    expect(player().attributes()).toHaveProperty('data-bare');
    expect(bars().attributes()).not.toHaveProperty('inert');
    await bars().trigger('click');
    expect(player().attributes()).not.toHaveProperty('data-bare');

    await wrapper.get('[data-slot="start-fm-fold"]').trigger('click');
    radio.toggle();
    await flushPromises();
    expect(player().attributes()).not.toHaveProperty('data-bare');
  });

  it('names the track without announcing it, and goes back to the status when paused', async () => {
    vi.mocked(fetch).mockImplementation(() =>
      Promise.resolve(
        new Response(
          JSON.stringify({ icestats: { source: { title: 'Solo Ansamblis - Baloje' } } }),
        ),
      ),
    );
    radio.open();
    await flushPromises();
    const name = () => wrapper.find('[data-slot="start-fm-track"]');
    expect(name().text()).toBe('Solo Ansamblis - Baloje');
    expect(wrapper.get('[role="status"]').text()).toBe('radio.playing');
    radio.toggle();
    await flushPromises();
    expect(name().exists()).toBe(false);
  });

  it.each(['START FM', 'Start FM - Tiesioginis eteris'])(
    'shows the station once when the stream reports "%s"',
    async (track) => {
      vi.mocked(fetch).mockResolvedValueOnce(
        new Response(JSON.stringify({ icestats: { source: { title: track } } })),
      );

      radio.open();
      await flushPromises();

      const player = wrapper.get('[data-slot="start-fm-player"]');
      expect(player.get('a[href="https://startfm.lt"]').text()).toBe(track);
      expect(player.find('[data-slot="start-fm-track"]').exists()).toBe(false);
    },
  );

  it('exposes volume on phones and supports volume, mute and close through controls', async () => {
    radio.open();
    await flushPromises();
    const disclosure = wrapper.get('button[aria-controls]');
    expect(disclosure.attributes('aria-expanded')).toBe('false');
    await disclosure.trigger('click');
    expect(disclosure.attributes('aria-expanded')).toBe('true');
    expect(wrapper.get(`#${disclosure.attributes('aria-controls')}`).classes()).not.toContain(
      'hidden',
    );
    await wrapper.get('input[type="range"]').setValue('0.7');
    expect(radio.volume.value).toBe(0.7);
    expect(wrapper.get('audio').element.volume).toBe(0.7);
    await wrapper.get('button[aria-label="radio.mute"]').trigger('click');
    expect(wrapper.get('button[aria-label="radio.unmute"]').attributes('aria-pressed')).toBe(
      'true',
    );
    await wrapper.get('button[aria-label="radio.close"]').trigger('click');
    expect(wrapper.find('[data-slot="start-fm-player"]').exists()).toBe(false);
    expect(wrapper.get('audio').attributes('src')).toBeUndefined();
  });

  it('explains device volume controls when the browser cannot adjust volume', async () => {
    radio.volumeSupported.value = false;
    radio.open();
    await flushPromises();
    await wrapper.get('button[aria-controls]').trigger('click');
    expect(wrapper.find('input[type="range"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('radio.device_volume');
  });

  it('shows a recoverable error and retries through the player', async () => {
    vi.mocked(HTMLMediaElement.prototype.play).mockRejectedValueOnce(new Error('Offline'));
    radio.open();
    await flushPromises();
    expect(wrapper.get('[role="status"]').text()).toBe('radio.error');
    await wrapper.get('button[aria-label="common.try_again"]').trigger('click');
    await flushPromises();
    expect(wrapper.get('[role="status"]').text()).toBe('radio.playing');
  });
});
