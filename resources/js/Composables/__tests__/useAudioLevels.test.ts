import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, watch } from 'vue';

import { createAudioLevels } from '../useAudioLevels';
import { createStartFmProvider, type StartFmContext } from '../useStartFm';

let radio: StartFmContext;
let audio: HTMLAudioElement;
let wrapper: ReturnType<typeof mount>;
let contexts: FakeAudioContext[];
let allowed: boolean;
let loudness: number;

class FakeAudioContext extends EventTarget {
  state = 'suspended';
  currentTime = 0;
  sampleRate = 48_000;
  outputLatency = 0;
  destination = {};
  createMediaElementSource = vi.fn(() => ({ connect: vi.fn((next: unknown) => next) }));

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

  createBiquadFilter = () => ({
    frequency: {},
    Q: {},
    connect: (next: unknown) => next,
  });

  createAnalyser = () => ({
    frequencyBinCount: 512,
    minDecibels: -100,
    maxDecibels: -30,
    connect: vi.fn(),
    getByteFrequencyData: (bins: Uint8Array) => bins.fill(loudness),
    // A tone that is loud in every other tenth of a second.
    getFloatTimeDomainData: (samples: Float32Array) => {
      const end = Math.round(this.currentTime * this.sampleRate);
      samples.forEach((_, i) => {
        const at = end - samples.length + i;
        samples[i] = at >= 0 && Math.floor(at / 4800) % 2 ? 0.5 : 0.005;
      });
    },
    getFloatFrequencyData: (bins: Float32Array) =>
      bins.fill(loudness ? -100 + (loudness / 255) * 70 : -Infinity),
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
    expect(radio.readLevels()).toEqual({ bars: [1, 1, 1, 1] });
    loudness = 0;
    // One sample is shared within a frame.
    await vi.waitFor(() => expect(radio.readLevels()?.bars[0]).toBe(0));
  });

  it('falls as fast at 30 frames a second as at 60', async () => {
    radio.open();
    await flushPromises();
    const fallen = (every: number) => {
      vi.useFakeTimers();
      loudness = 200;
      vi.advanceTimersByTime(1000);
      radio.readLevels();
      loudness = 150;
      for (let time = 0; time < 100; time += every) {
        vi.advanceTimersByTime(every);
        radio.readLevels();
      }
      const bass = radio.readLevels()!.bars[0]!;
      vi.useRealTimers();
      return bass;
    };

    expect(fallen(10)).toBeLessThan(0.9);
    expect(fallen(50)).toBeCloseTo(fallen(10), 1);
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

describe('steps of sound', () => {
  const listen = async () => {
    const levels = createAudioLevels(vi.fn());
    levels.prepare(audio);
    levels.connect(audio);
    await flushPromises();
    return { levels, context: contexts.at(-1)! };
  };

  it('hears the same steps at any frame rate', async () => {
    const heard = async (every: number) => {
      const { levels, context } = await listen();
      const low: number[] = [];
      for (let time = every; time <= 1.0001; time += every) {
        context.currentTime = time;
        low.push(...levels.readSteps()!.steps.map((step) => Math.round(step[0])));
      }
      return low;
    };
    const smooth = await heard(1 / 60);
    expect(smooth.slice(0, 90)).toEqual((await heard(1 / 30)).slice(0, 90));
    expect(smooth.slice(8, 12)).toEqual([-46, -46, -6, -6]);
  });

  it('says how much it missed, and when the ear hears it', async () => {
    const { levels, context } = await listen();
    context.currentTime = 0.505;
    context.outputLatency = 0.2;
    const sound = levels.readSteps()!;
    expect(sound.steps.length + sound.missed).toBe(50);
    expect(sound.missed).toBeGreaterThan(40);
    expect(sound.since).toBeCloseTo(5 - 200);
    expect(levels.readSteps()!.steps).toEqual([]);
  });
});
