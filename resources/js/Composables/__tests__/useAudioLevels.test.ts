import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, watch } from 'vue';

import { createStartFmProvider, type StartFmContext } from '../useStartFm';

let radio: StartFmContext;
let audio: HTMLAudioElement;
let wrapper: ReturnType<typeof mount>;
let contexts: FakeAudioContext[];
let allowed: boolean;
let loudness: number;

class FakeAudioContext extends EventTarget {
  state = 'suspended';
  destination = {};
  createMediaElementSource = vi.fn(() => ({ connect: vi.fn() }));

  constructor() {
    super();
    contexts.push(this);
  }

  private become(state: string) {
    this.state = state;
    this.dispatchEvent(new Event('statechange'));
  }

  resume = vi.fn(async () => {
    if (allowed && this.state !== 'running') this.become('running');
  });
  suspend = vi.fn(async () => this.become('suspended'));
  close = vi.fn(async () => this.become('closed'));
  interrupt = () => this.become('interrupted');

  createAnalyser = () => ({
    frequencyBinCount: 512,
    connect: vi.fn(),
    getByteFrequencyData: (bins: Uint8Array) => bins.fill(loudness),
  });
}

const useDevice = (hasMouse: boolean) =>
  vi.stubGlobal(
    'matchMedia',
    vi.fn((media: string) => ({
      media,
      matches: hasMouse && media.includes('hover'),
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
    })),
  );

beforeEach(() => {
  contexts = [];
  allowed = true;
  loudness = 200;
  vi.stubGlobal('AudioContext', FakeAudioContext);
  useDevice(true);
  vi.spyOn(HTMLMediaElement.prototype, 'play').mockResolvedValue();
  vi.spyOn(HTMLMediaElement.prototype, 'pause').mockImplementation(() => undefined);
  vi.spyOn(HTMLMediaElement.prototype, 'load').mockImplementation(() => undefined);
  audio = document.createElement('audio');
  wrapper = mount(
    defineComponent({
      setup() {
        radio = createStartFmProvider();
        // As the player does: a new key brings a new element.
        watch(
          radio.elementKey,
          () => {
            audio = document.createElement('audio');
            radio.attachAudio(audio);
          },
          { flush: 'post' },
        );
        return () => h('div');
      },
    }),
  );
  radio.attachAudio(audio);
});

afterEach(() => {
  wrapper.unmount();
  vi.unstubAllGlobals();
  vi.restoreAllMocks();
});

describe('START FM sound levels', () => {
  it('reads levels once the radio plays, and falls with the sound', async () => {
    expect(radio.readLevels()).toBeNull();
    radio.open();
    await flushPromises();
    expect(contexts[0]?.createMediaElementSource).toHaveBeenCalledExactlyOnceWith(audio);
    expect(radio.readLevels()).toEqual({ bars: [1, 1, 1, 1], bass: 1 });
    loudness = 0;
    // One sample is shared within a frame.
    await vi.waitFor(() => expect(radio.readLevels()?.bass).toBe(0));
  });

  it('trusts the levels only once it has heard something, as Safari reports a live stream as silence', async () => {
    vi.useFakeTimers();
    loudness = 0;
    radio.open();
    await vi.advanceTimersByTimeAsync(5000);
    expect(radio.status.value).toBe('playing');
    expect(radio.hasLevels.value).toBe(false);
    loudness = 120;
    await vi.advanceTimersByTimeAsync(500);
    expect(radio.hasLevels.value).toBe(true);
    vi.useRealTimers();
  });

  it('leaves the sound alone while the browser keeps the audio context suspended', async () => {
    allowed = false;
    radio.open();
    await flushPromises();
    expect(radio.status.value).toBe('playing');
    expect(contexts[0]?.createMediaElementSource).not.toHaveBeenCalled();
    expect(radio.readLevels()).toBeNull();
  });

  it('leaves phones and tablets alone', async () => {
    useDevice(false);
    radio.open();
    await flushPromises();
    expect(radio.status.value).toBe('playing');
    expect(contexts).toHaveLength(0);
    expect(audio.crossOrigin).toBeNull();
  });

  it('plays without levels when the stream refuses CORS', async () => {
    vi.mocked(audio.play).mockRejectedValueOnce(new DOMException('CORS', 'NotSupportedError'));
    radio.open();
    await flushPromises();
    expect(audio.crossOrigin).toBeNull();
    expect(audio.src).toBe('https://eteris.startfm.lt/startfm.mp3');
    expect(radio.status.value).toBe('playing');
    expect(radio.readLevels()).toBeNull();
  });

  it('rests while paused, and resumes without connecting twice', async () => {
    radio.open();
    await flushPromises();
    radio.toggle();
    expect(contexts[0]?.suspend).toHaveBeenCalledOnce();
    await flushPromises();
    radio.toggle();
    await flushPromises();
    expect(contexts[0]?.state).toBe('running');
    expect(contexts).toHaveLength(1);
    expect(contexts[0]?.createMediaElementSource).toHaveBeenCalledOnce();
  });

  it('brings the sound back after an interruption', async () => {
    radio.open();
    await flushPromises();
    contexts[0]?.interrupt();
    await flushPromises();
    expect(contexts[0]?.state).toBe('running');
  });

  it('moves to a plain element when the context stays interrupted', async () => {
    vi.useFakeTimers();
    radio.open();
    await vi.advanceTimersByTimeAsync(0);
    const routed = audio;
    allowed = false;
    contexts[0]?.interrupt();
    await vi.advanceTimersByTimeAsync(2000);
    expect(audio).not.toBe(routed);
    expect(routed.hasAttribute('src')).toBe(false);
    expect(audio.src).toBe('https://eteris.startfm.lt/startfm.mp3');
    expect(audio.crossOrigin).toBeNull();
    expect(audio.volume).toBe(0.35);
    expect(radio.isOpen.value).toBe(true);
    expect(radio.status.value).toBe('playing');
    expect(radio.hasLevels.value).toBe(false);
    expect(contexts[0]?.state).toBe('closed');
    vi.useRealTimers();
  });

  it('moves to a plain element when a stream fails after its sound was taken', async () => {
    radio.open();
    await flushPromises();
    const routed = audio;
    radio.onError();
    expect(radio.isAudible.value).toBe(false);
    await flushPromises();
    expect(audio).not.toBe(routed);
    expect(audio.crossOrigin).toBeNull();
    expect(radio.status.value).toBe('playing');
    radio.onError();
    expect(audio.src).toBe('https://eteris.startfm.lt/startfm.m4a');
  });

  it('does not keep the context running when closed before it starts', async () => {
    allowed = false;
    radio.open();
    const context = contexts[0]!;
    radio.close();
    context.state = 'running';
    context.dispatchEvent(new Event('statechange'));
    await flushPromises();
    expect(context.state).toBe('suspended');
  });

  it('lets go of the audio context with the layout', async () => {
    radio.open();
    await flushPromises();
    wrapper.unmount();
    expect(contexts[0]?.close).toHaveBeenCalledOnce();
  });
});
