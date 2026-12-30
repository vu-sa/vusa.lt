/** Selectable synthesized drum + bass grooves for testing `BeatMonitor` interactively in Storybook. */
export type SampleGroove = 'rock' | 'house' | 'dnb' | 'funk';

interface GrooveSpec {
  /** Sixteen-step indices (0–15) in each bar. */
  kick: number[];
  snare: number[];
  hat: number[];
  openHat: number[];
  /** Bass notes as `[step, midiNote, lengthInSixteenths]`. */
  bass: [step: number, midi: number, length: number][];
}

const GROOVES: Record<SampleGroove, GrooveSpec> = {
  rock: {
    kick: [0, 8, 10],
    snare: [4, 12],
    hat: [0, 2, 4, 6, 8, 10, 12, 14],
    openHat: [14],
    bass: [
      [0, 40, 3],
      [4, 40, 2],
      [8, 43, 2],
      [10, 45, 2],
      [12, 43, 3],
    ],
  },
  house: {
    kick: [0, 4, 8, 12],
    snare: [4, 12],
    hat: [2, 6, 10, 14],
    openHat: [2, 10],
    bass: [
      [0, 36, 2],
      [3, 36, 2],
      [6, 39, 2],
      [8, 41, 2],
      [11, 43, 2],
      [14, 39, 2],
    ],
  },
  dnb: {
    kick: [0, 10],
    snare: [4, 12],
    hat: [0, 2, 4, 6, 7, 8, 10, 12, 14, 15],
    openHat: [6, 14],
    bass: [
      [0, 38, 6],
      [8, 38, 2],
      [10, 41, 4],
      [14, 43, 2],
    ],
  },
  funk: {
    kick: [0, 3, 6, 10],
    snare: [4, 9, 12, 15],
    hat: [0, 1, 2, 4, 6, 8, 10, 12, 14],
    openHat: [10],
    bass: [
      [0, 40, 2],
      [3, 43, 1.5],
      [6, 45, 2],
      [10, 47, 2],
      [13, 43, 2],
    ],
  },
};

const SAMPLE_RATE = 44_100;
const BARS = 4;

const midiToHz = (midi: number) => 440 * 2 ** ((midi - 69) / 12);

/** Seeded noise buffer so every render of a groove is deterministic. */
function createNoiseBuffer(context: OfflineAudioContext, seconds: number): AudioBuffer {
  const length = Math.ceil(context.sampleRate * seconds);
  const buffer = context.createBuffer(1, length, context.sampleRate);
  const data = buffer.getChannelData(0);
  let seed = 0x51a7_3f29;
  for (let i = 0; i < length; i++) {
    seed = (seed * 1664525 + 1013904223) >>> 0;
    data[i] = (seed / 0xffffffff) * 2 - 1;
  }
  return buffer;
}

function scheduleKick(context: OfflineAudioContext, time: number) {
  const osc = context.createOscillator();
  const gain = context.createGain();
  osc.type = 'sine';
  osc.frequency.setValueAtTime(145, time);
  osc.frequency.exponentialRampToValueAtTime(46, time + 0.09);
  osc.frequency.exponentialRampToValueAtTime(36, time + 0.22);

  gain.gain.setValueAtTime(0.001, time);
  gain.gain.linearRampToValueAtTime(0.85, time + 0.004);
  gain.gain.exponentialRampToValueAtTime(0.001, time + 0.24);

  osc.connect(gain).connect(context.destination);
  osc.start(time);
  osc.stop(time + 0.26);
}

function scheduleSnare(context: OfflineAudioContext, noise: AudioBuffer, time: number, accent = 1) {
  const source = context.createBufferSource();
  source.buffer = noise;
  const filter = context.createBiquadFilter();
  filter.type = 'bandpass';
  filter.frequency.value = 1800;
  filter.Q.value = 0.8;

  const noiseGain = context.createGain();
  noiseGain.gain.setValueAtTime(0.45 * accent, time);
  noiseGain.gain.exponentialRampToValueAtTime(0.001, time + 0.16);
  source.connect(filter).connect(noiseGain).connect(context.destination);
  source.start(time);
  source.stop(time + 0.18);

  const body = context.createOscillator();
  const bodyGain = context.createGain();
  body.type = 'triangle';
  body.frequency.setValueAtTime(210, time);
  body.frequency.exponentialRampToValueAtTime(125, time + 0.07);
  bodyGain.gain.setValueAtTime(0.35 * accent, time);
  bodyGain.gain.exponentialRampToValueAtTime(0.001, time + 0.09);
  body.connect(bodyGain).connect(context.destination);
  body.start(time);
  body.stop(time + 0.11);
}

function scheduleHat(
  context: OfflineAudioContext,
  noise: AudioBuffer,
  time: number,
  open: boolean,
) {
  const source = context.createBufferSource();
  source.buffer = noise;
  const filter = context.createBiquadFilter();
  filter.type = 'highpass';
  filter.frequency.value = 7200;

  const gain = context.createGain();
  const decay = open ? 0.16 : 0.045;
  gain.gain.setValueAtTime(open ? 0.22 : 0.18, time);
  gain.gain.exponentialRampToValueAtTime(0.001, time + decay);
  source.connect(filter).connect(gain).connect(context.destination);
  source.start(time);
  source.stop(time + decay + 0.02);
}

function scheduleBass(context: OfflineAudioContext, time: number, midi: number, duration: number) {
  const osc = context.createOscillator();
  const filter = context.createBiquadFilter();
  const gain = context.createGain();

  osc.type = 'sawtooth';
  osc.frequency.setValueAtTime(midiToHz(midi), time);

  filter.type = 'lowpass';
  filter.frequency.setValueAtTime(620, time);
  filter.frequency.exponentialRampToValueAtTime(220, time + duration);

  gain.gain.setValueAtTime(0.001, time);
  gain.gain.linearRampToValueAtTime(0.24, time + 0.01);
  gain.gain.setValueAtTime(0.2, time + Math.max(0.02, duration - 0.04));
  gain.gain.exponentialRampToValueAtTime(0.001, time + duration);

  osc.connect(filter).connect(gain).connect(context.destination);
  osc.start(time);
  osc.stop(time + duration + 0.02);
}

function encodeWav(buffer: AudioBuffer): Blob {
  const samples = buffer.getChannelData(0);
  const dataLength = samples.length * 2;
  const view = new DataView(new ArrayBuffer(44 + dataLength));

  const writeString = (offset: number, value: string) => {
    for (let i = 0; i < value.length; i++) view.setUint8(offset + i, value.charCodeAt(i));
  };

  writeString(0, 'RIFF');
  view.setUint32(4, 36 + dataLength, true);
  writeString(8, 'WAVE');
  writeString(12, 'fmt ');
  view.setUint32(16, 16, true);
  view.setUint16(20, 1, true);
  view.setUint16(22, 1, true);
  view.setUint32(24, buffer.sampleRate, true);
  view.setUint32(28, buffer.sampleRate * 2, true);
  view.setUint16(32, 2, true);
  view.setUint16(34, 16, true);
  writeString(36, 'data');
  view.setUint32(40, dataLength, true);

  // Soft-limit peak so dense grooves never clip.
  let peak = 0;
  for (let i = 0; i < samples.length; i++) peak = Math.max(peak, Math.abs(samples[i]!));
  const scale = peak > 0.85 ? 0.85 / peak : 1;

  for (let i = 0; i < samples.length; i++) {
    const clamped = Math.max(-1, Math.min(1, samples[i]! * scale));
    view.setInt16(44 + i * 2, Math.round(clamped * 0x7fff), true);
  }

  return new Blob([view.buffer], { type: 'audio/wav' });
}

/**
 * Synthesizes a seamless 4-bar drum + bass WAV loop into an object URL that `<audio loop>` can play
 * directly through `createAudioLevels` and `createBeatTracker`. Call `URL.revokeObjectURL` when done.
 */
export async function createAudioSampleUrl(bpm: number, groove: SampleGroove): Promise<string> {
  const sixteenth = 60 / bpm / 4;
  const barDuration = sixteenth * 16;
  const totalDuration = barDuration * BARS;
  const frameCount = Math.round(totalDuration * SAMPLE_RATE);

  const context = new OfflineAudioContext(1, frameCount, SAMPLE_RATE);
  const noise = createNoiseBuffer(context, 0.25);
  const spec = GROOVES[groove];

  for (let bar = 0; bar < BARS; bar++) {
    const barStart = bar * barDuration;
    for (const step of spec.kick) scheduleKick(context, barStart + step * sixteenth);
    for (const step of spec.snare) {
      const ghost = groove === 'funk' && (step === 9 || step === 15);
      scheduleSnare(context, noise, barStart + step * sixteenth, ghost ? 0.45 : 1);
    }
    for (const step of spec.hat) {
      scheduleHat(context, noise, barStart + step * sixteenth, spec.openHat.includes(step));
    }
    for (const [step, midi, length] of spec.bass) {
      // Lift the harmony slightly on the fourth bar so the loop feels musical.
      const transpose = bar === 3 ? 2 : 0;
      scheduleBass(context, barStart + step * sixteenth, midi + transpose, length * sixteenth);
    }
  }

  const rendered = await context.startRendering();
  return URL.createObjectURL(encodeWav(rendered));
}
