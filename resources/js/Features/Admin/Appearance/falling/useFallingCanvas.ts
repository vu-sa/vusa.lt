import { useDark, useDocumentVisibility, useElementSize } from '@vueuse/core';
import { onBeforeUnmount, watch, type Ref } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

/** Small soft marks gain nothing from a full Retina canvas, which is four times the pixels to clear and composite. */
const MAX_PIXEL_RATIO = 1.5;
/** Every frame makes the panels over the canvas blur again, so a 144 Hz screen must not set the pace. */
const FRAME_MS = 1000 / 30;
/** How often the colour is read again (it follows the theme); reading styles every frame forces a recalc. */
const COLOUR_MS = 2000;

export interface FallingParticle {
  x: number;
  y: number;
}

/** `scatter` spreads particles over the sky; `above` staggers them in a band just over it, so they arrive soon but not as one line. */
export type FallingStart = 'scatter' | 'above' | 'edge';

export interface Falling<P extends FallingParticle> {
  /** How many to draw now. */
  target: () => number;
  /** Everything about a new particle but its place. */
  create: () => Omit<P, 'x' | 'y'>;
  /** Moves one particle by `dt` seconds and paints it; the colour is already set. */
  step: (context: CanvasRenderingContext2D, particle: P, dt: number, time: number) => void;
  /** CSS variable with the colour. */
  colour: string;
  /** How far outside the canvas a particle is still partly visible, px. */
  margin: number;
  /** Start with an empty sky that fills from the top, instead of particles already all over. */
  fromTop?: () => boolean;
}

/** The loop behind falling snow and rain: it sizes the canvas and rests while hidden, unmeasured or under reduced motion. */
export function useFallingCanvas<P extends FallingParticle>(
  canvas: Ref<HTMLCanvasElement | null>,
  falling: Falling<P>,
) {
  const { isReducedMotion } = useAccessibilityPreferences();
  const isDark = useDark();
  const visibility = useDocumentVisibility();
  const { width, height } = useElementSize(canvas, undefined, { box: 'border-box' });
  const { margin } = falling;

  let particles: P[] = [];
  let frame: number | null = null;
  let lastTime = 0;
  let lastSlot = -1;
  let colour = '#ffffff';
  let colourReadAt = -Infinity;
  let lastWidth = 0;
  let lastHeight = 0;

  const place = (start: FallingStart): FallingParticle => ({
    x: Math.random() * width.value,
    y: {
      scatter: Math.random() * height.value,
      above: -margin - Math.random() * height.value * 0.25,
      edge: -margin,
    }[start],
  });
  const spawn = (start: FallingStart) => ({ ...falling.create(), ...place(start) }) as P;

  const stop = () => {
    if (frame !== null) {
      cancelAnimationFrame(frame);
      frame = null;
    }
    lastTime = 0;
    lastSlot = -1;
  };

  const tick = (time: number) => {
    frame = null;
    const element = canvas.value;
    if (
      !element ||
      width.value === 0 ||
      height.value === 0 ||
      visibility.value === 'hidden' ||
      isReducedMotion.value
    ) {
      stop();
      return;
    }
    // Counted from the page's clock, not the last frame, so several canvases repaint together.
    const slot = Math.floor(time / FRAME_MS);
    if (slot === lastSlot) {
      frame = requestAnimationFrame(tick);
      return;
    }
    lastSlot = slot;
    const context = element.getContext('2d');
    if (!context) {
      return;
    }
    const dt = lastTime ? Math.min((time - lastTime) / 1000, 1 / 20) : 0;
    lastTime = time;

    const ratio = Math.min(window.devicePixelRatio || 1, MAX_PIXEL_RATIO);
    const pixelWidth = Math.round(width.value * ratio);
    const pixelHeight = Math.round(height.value * ratio);
    if (element.width !== pixelWidth || element.height !== pixelHeight) {
      element.width = pixelWidth;
      element.height = pixelHeight;
    }
    context.setTransform(ratio, 0, 0, ratio, 0, 0);
    context.clearRect(0, 0, width.value, height.value);
    if (time - colourReadAt > COLOUR_MS) {
      colour = getComputedStyle(element).getPropertyValue(falling.colour) || '#ffffff';
      colourReadAt = time;
    }
    context.fillStyle = colour;
    context.strokeStyle = colour;

    const target = falling.target();
    const start = particles.length === 0 ? (falling.fromTop?.() ? 'above' : 'scatter') : 'edge';
    while (particles.length < target) {
      particles.push(spawn(start));
    }
    particles.length = Math.min(particles.length, target);

    for (const particle of particles) {
      falling.step(context, particle, dt, time);
      if (particle.y > height.value + margin) {
        Object.assign(particle, spawn('edge'));
      }
      if (particle.x > width.value + margin) {
        particle.x = -margin;
      } else if (particle.x < -margin) {
        particle.x = width.value + margin;
      }
    }

    frame = requestAnimationFrame(tick);
  };

  // Re-read the colour right away when dark mode flips.
  watch(isDark, () => {
    colourReadAt = -Infinity;
  });

  watch(
    [canvas, width, height, visibility, isReducedMotion],
    ([element, measuredWidth, measuredHeight, vis, reduced], [prevElement]) => {
      if (!element || measuredWidth === 0 || measuredHeight === 0 || vis === 'hidden' || reduced) {
        stop();
        if (!element) {
          particles = [];
          lastWidth = 0;
          lastHeight = 0;
        }
        return;
      }
      if (element !== prevElement || lastWidth === 0 || lastHeight === 0) {
        particles = [];
      } else if (measuredWidth !== lastWidth || measuredHeight !== lastHeight) {
        // Preserve particles across mobile browser URL-bar height changes instead of wiping the sky.
        const scaleX = measuredWidth / lastWidth;
        for (const particle of particles) {
          particle.x = Math.min(measuredWidth, particle.x * scaleX);
          if (particle.y > measuredHeight + margin) {
            particle.y = Math.random() * measuredHeight;
          }
        }
      }
      lastWidth = measuredWidth;
      lastHeight = measuredHeight;
      if (frame === null) {
        frame = requestAnimationFrame(tick);
      }
    },
  );

  onBeforeUnmount(stop);

  return { isReducedMotion };
}

/** How many of `[none, light, moderate, heavy]` to draw for an intensity. */
export function particleCount(
  perIntensity: readonly [number, number, number, number],
  intensity: number,
  density: number,
): number {
  return Math.round((perIntensity[Math.min(3, Math.max(0, Math.round(intensity)))] ?? 0) * density);
}
