<template>
  <svg
    ref="turtle"
    :class="cn('turtle h-14 w-auto overflow-visible', props.class)"
    :data-state="state"
    :data-mood="mood"
    :data-busy="busy"
    :data-nod="nod"
    viewBox="0 0 64 37"
    focusable="false"
    aria-hidden="true"
  >
    <ellipse class="shadow" cx="36" cy="34.9" rx="20" ry="1.4" />

    <!-- Each leg runs up past its hip and stays buried under the shell: the far ones behind the belly, the near in front. -->
    <template v-for="(hip, index) in hips" :key="hip.transform">
      <g v-if="index === 2" class="posture">
        <g class="body">
          <path
            class="tail skin"
            d="M50 25 C53.6 25.4 57 26.6 59.6 28.9 C56 29.7 53 29.4 50 28.8 Z"
          />
          <path
            class="plastron"
            d="M21 25.6 C21.4 29.1 27 30.5 36 30.5 C45 30.5 50 29.1 50.4 25.6 Z"
          />
          <ellipse class="blotch" cx="29" cy="28.95" rx="1.9" ry=".6" />
          <ellipse class="blotch" cx="36" cy="29.35" rx="1.9" ry=".6" />
          <ellipse class="blotch" cx="43" cy="28.95" rx="1.9" ry=".6" />
        </g>
      </g>
      <g
        :transform="hip.transform"
        :style="{ '--step': hip.step }"
        :class="hip.far ? 'skin-shade' : 'skin'"
      >
        <g class="leg">
          <path
            d="M-4 -6 L4 -6 C4.2 -2 3.8 1.6 3.1 4.8 C1.6 5.8 -1.6 5.8 -2.9 4.8 C-3.7 1.6 -4.2 -2 -4 -6 Z"
          />
          <g transform="translate(0 4.4)">
            <g class="foot">
              <path
                d="M-2.9 -1.2 C-3.9 .2 -5 1 -5 1.8 C-5 2.4 -4.6 2.6 -4 2.6 L2.4 2.6 C3.2 2.6 3.4 1.8 3.2 .4 C3 -.6 2.6 -1.2 2.2 -1.4 Z"
              />
              <path class="stripe" d="M-1.4 -2.2 C-1.5 -1.2 -1.9 -.4 -2.6 .4" />
              <path class="claws" d="M-4.5 2.4 L-4.2 1.6 M-2.7 2.4 L-2.4 1.5" />
            </g>
          </g>
        </g>
      </g>
    </template>

    <Transition name="snore">
      <g v-if="mood === 'asleep'" class="snore">
        <!-- Turned back in the mirrored drawing, where a z would read as an s. -->
        <g :transform="mirrored ? 'translate(18.6 0) scale(-1 1)' : undefined">
          <path d="M8 9.5 h2.6 l-2.6 3 h2.6" />
        </g>
        <g :transform="mirrored ? 'translate(28.4 0) scale(-1 1)' : undefined">
          <path d="M12.5 3.5 h3.4 l-3.4 4 h3.4" />
        </g>
      </g>
    </Transition>

    <g class="posture">
      <g class="body">
        <!-- Head half-withdrawn: the resting counterpart of the loader's walk. -->
        <g class="head">
          <g transform="translate(1.6 0) rotate(7 22 23.5)">
            <!-- The neck turns on a joint inside the shell and the head on its end, so neither shows below the rim. -->
            <g ref="nodding" class="nod">
              <g class="neck" :style="{ transform: neckTransform }">
                <path
                  class="skin"
                  d="M28 18 C23 18.4 19 18.4 15 16.4 L11 21.5 C12.4 25 15.6 25.7 19 26 C22 26.3 25 27 28 27 C31.6 27 31.6 18 28 18 Z"
                />
                <g class="face" :style="{ transform: `rotate(${pose.tilt * 0.5}deg)` }">
                  <!-- Round at the hinge, so the chin stays smooth while the jaw swings. -->
                  <circle class="skin" cx="8.8" cy="22.6" r="3.95" />
                  <g class="jaw" @animationend="onBitten">
                    <path class="gullet" d="M2.4 22 C4.3 24 7 24.1 8.8 22.6 L9 19 L3.2 19.2 Z" />
                    <path
                      class="tongue"
                      d="M4.3 23.3 C5.2 21.7 7.4 21.5 8.8 22.6 C7.4 24 5.6 24.1 4.3 23.3 Z"
                    />
                    <path
                      class="skin"
                      d="M2.3 21.9 C4.2 23.9 7 24.1 8.8 22.6 L12.4 23 L11.9 25 C11 26 10 26.5 8.6 26.5 C4.9 26.2 2.6 24.4 2.3 21.9 Z"
                    />
                  </g>
                  <path
                    class="skin"
                    d="M16.5 16.6 C14.4 13.8 11.5 12.6 8.5 13 C4.6 13.5 1.9 16.6 1.9 20.2 C1.9 20.9 2 21.5 2.2 22 C4.2 23.9 7 24.1 8.8 22.6 L8.8 26.55 C12 26.7 15 26 17 25 C19 23.5 18.8 19.4 16.5 16.6 Z"
                  />
                  <path
                    class="stripe"
                    d="M10.4 23.2 C13 22.9 16 23.6 20 24.4 M11.6 15.7 C14 16.1 16.4 17.6 19.6 19"
                  />
                  <path
                    v-if="!listening"
                    class="ear"
                    d="M10.7 18.7 C12.6 17.4 15.8 18.3 18.4 20.4 C15.6 21.6 12.2 21.3 10.7 20.1 C10.2 19.6 10.2 19.1 10.7 18.7 Z"
                  />
                  <path class="mouth" d="M2.6 22.2 C4.4 23.9 7 24.1 8.8 22.6" />
                  <circle class="eye" cx="7.4" cy="19.2" r="2.3" />
                  <circle class="glint" cx="6.6" cy="18.3" r=".85" />
                  <g class="eyelid">
                    <circle class="skin" cx="7.4" cy="19.2" r="2.5" />
                    <path class="mouth" d="M5.5 19.9 C6.6 21 8.2 21 9.3 19.9" />
                  </g>
                  <Transition name="headphones">
                    <g v-if="listening" data-slot="turtle-headphones">
                      <!-- Seen from the side, the band is a straight strap that ends on the crown. -->
                      <path
                        class="cup"
                        d="M11.5 18 L10.6 13.9 C10.4 12.8 10.8 12.2 11.6 12.2 C12.5 12.2 13.1 12.8 13.3 13.8 L14.1 18 Z"
                      />
                      <path class="band-pad" d="M11.7 17 L11.05 13.9" />
                      <path class="slider" d="M12.1 15.9 L13.5 15.6" />
                      <ellipse class="cushion" cx="12.5" cy="19.8" rx="2.9" ry="3.3" />
                      <ellipse class="cup" cx="13.1" cy="19.8" rx="2.4" ry="2.8" />
                      <ellipse class="cup-centre" cx="13.2" cy="19.8" rx="1.3" ry="1.6" />
                      <path class="cup-light" d="M12.5 19.3 C12.6 18.8 12.8 18.6 13.1 18.5" />
                    </g>
                  </Transition>
                </g>
              </g>
            </g>
          </g>
        </g>

        <!-- A bonus on a decorative, aria-hidden drawing, so it gets no keyboard stop. -->
        <!-- eslint-disable-next-line vuejs-accessibility/click-events-have-key-events, vuejs-accessibility/no-static-element-interactions -->
        <g class="cursor-pointer" data-slot="turtle-shell" @click.stop="hide">
          <path
            class="shell"
            d="M16 25 C16.6 14.6 24.6 7.4 36 7.4 C47.4 7.4 55.6 14.4 57.4 24.6 C57.7 26 56.8 26.7 55.6 26.9 C43 28.7 30 28.7 17.4 27.1 C16.2 26.9 15.9 26.1 16 25 Z"
          />
          <path
            class="shell-light"
            d="M20.8 15.4 C24.4 10.6 29.6 8 36 8 C42.6 8 48 10.6 52 15.2 L48 14.4 L42 15.6 L36 14.4 L30 15.6 L24.2 14.4 Z"
          />
          <path
            class="shell-shade"
            d="M16.4 22.2 C27 24.9 46 24.9 56.8 22 C57 22.8 57.2 23.7 57.4 24.6 C57.7 26 56.8 26.7 55.6 26.9 C43 28.7 30 28.7 17.4 27.1 C16.2 26.9 15.9 26.1 16 25 C16 24 16.2 23.1 16.4 22.2 Z"
          />
          <path
            class="pattern"
            d="M25.4 17.4 C24.7 19 24.4 20.5 24.5 21.8 M36 17.2 L36 22.2 M46.8 17.3 C47.5 19 47.8 20.4 47.7 21.6 M22 25.4 L22 26 M29 26.1 L29 26.7 M36 26.3 L36 26.9 M43 26.1 L43 26.7 M50 25.3 L50.1 25.9"
          />
          <path
            class="seam"
            d="M20.8 15.7 L24.2 14.4 L30 15.6 L36 14.4 L42 15.6 L48 14.4 L51.8 15.7 M30 15.6 L29.1 24 M42 15.6 L43 24 M36 14.4 L36 8.6"
          />
        </g>
      </g>
    </g>
  </svg>
</template>

<script setup lang="ts">
import { useEventListener, useTimeoutFn } from '@vueuse/core';
import type { HTMLAttributes } from 'vue';
import { computed, nextTick, ref, shallowRef, useTemplateRef, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useSteppedAnimations } from '@/Composables/useSteppedAnimations';
import { cn } from '@/Utils/Shadcn/utils';

import { easeFromCurrent } from './easeFromCurrent';
import type { TurtleErrand, TurtleMood } from './turtle';

/**
 * The VU SR turtle at rest: the empty-state counterpart of the walking loader in
 * resources/views/turtle-loader.blade.php. Both share a viewBox, silhouette and the --turtle-*
 * tokens, so a change to one shape wants the same change in the other. No ids: it repeats on a page.
 * Unlike the loader it nibbles at a nearby mouse pointer, and hides in its shell when that is pressed.
 */
const props = withDefaults(
  defineProps<{
    class?: HTMLAttributes['class'];
    /** What it does when left alone. Lying down, it does not notice the pointer. */
    mood?: TurtleMood;
    /** Out for a leaf: neither the pointer nor a press on the shell interrupts it. */
    busy?: TurtleErrand;
    /** Drawn facing right, by a flip on the outside. */
    mirrored?: boolean;
    /** Wears headphones. */
    listening?: boolean;
    /** Nods as far as `nodTo` says, or steadily by itself. */
    nod?: 'beat' | 'steady';
  }>(),
  {
    class: undefined,
    mood: 'awake',
    busy: undefined,
    nod: undefined,
  },
);

/** Pulled into its shell. */
const hidden = defineModel<boolean>('hidden', { default: false });

const emit = defineEmits<{
  /** It has chewed through what lies in front of it. */
  eaten: [];
}>();

/** `step`: where in the walk each leg starts, as a share of the cycle. */
const hips = [
  { transform: 'translate(29.6 27.1) scale(0.92)', far: true, step: -0.25 },
  { transform: 'translate(43 27.1) scale(0.92)', far: true, step: -0.5 },
  { transform: 'translate(24.8 27.5)', far: false, step: -0.75 },
  { transform: 'translate(48 27.5)', far: false, step: 0 },
];

/** In viewBox units: where the snout rests, how far off a pointer catches its eye, and how far it can lunge. */
const SNOUT = { x: 3.5, y: 20.5 };
const NOTICE_DISTANCE = 40;
const BITE_DISTANCE = 4;
const NECK_LENGTH = 20;
const MAX_STRETCH = 3;

const turtle = useTemplateRef<SVGSVGElement>('turtle');
const { isReducedMotion } = useAccessibilityPreferences();
// Its walk needs every frame.
useSteppedAnimations(turtle, { active: () => !props.busy });

/** The pointer as seen from the snout; kept a while after it has gone. */
const target = shallowRef({ dx: 0, dy: 0 });
const watching = ref(false);
const lunging = ref(false);

const clamp = (value: number, min: number, max: number) => Math.min(max, Math.max(min, value));

const pose = computed(() => {
  if (props.busy === 'eating') return { stretch: -1, tilt: -25 };
  if (props.busy) return { stretch: 0, tilt: 0 };
  if (!watching.value)
    return props.mood === 'basking' ? { stretch: -1.5, tilt: 14 } : { stretch: 0, tilt: 0 };

  const { dx, dy } = target.value;
  return {
    stretch: lunging.value ? clamp(dx, -MAX_STRETCH, 1) : 0,
    tilt: clamp((-Math.atan2(dy, NECK_LENGTH) * 180) / Math.PI, -10, 18),
  };
});

const neckTransform = computed(
  () => `translateX(${pose.value.stretch}px) rotate(${pose.value.tilt * 0.6}deg)`,
);

const canBite = () => {
  const { dx, dy } = target.value;
  const lift = Math.tan((pose.value.tilt * Math.PI) / 180) * NECK_LENGTH;
  return Math.hypot(dx - clamp(dx, -MAX_STRETCH, 1), dy + lift) < BITE_DISTANCE;
};

/** Slow on purpose: it notices, turns to look, sizes the pointer up, and only then lunges. */
const { start: startHiding } = useTimeoutFn(
  () => {
    hidden.value = false;
  },
  2600,
  { immediate: false },
);
const {
  isPending: aiming,
  start: aim,
  stop: stopAiming,
} = useTimeoutFn(
  () => {
    lunging.value = true;
  },
  900,
  { immediate: false },
);
const {
  isPending: noticing,
  start: notice,
  stop: stopNoticing,
} = useTimeoutFn(
  () => {
    watching.value = true;
    if (canBite()) aim();
  },
  1000,
  { immediate: false },
);
const {
  isPending: losingInterest,
  start: loseInterest,
  stop: keepInterest,
} = useTimeoutFn(
  () => {
    watching.value = false;
    lunging.value = false;
  },
  900,
  { immediate: false },
);

const rest = () => {
  stopNoticing();
  stopAiming();
  keepInterest();
  watching.value = false;
  lunging.value = false;
};

const lookAway = () => {
  stopNoticing();
  stopAiming();
  if (watching.value && !losingInterest.value) loseInterest();
};

const hide = () => {
  if (props.busy) return;
  rest();
  hidden.value = true;
  startHiding();
};

const onBitten = () => {
  if (props.busy === 'eating') emit('eaten');
  lunging.value = false;
};

const ignoresPointer = computed(
  () =>
    isReducedMotion.value ||
    hidden.value ||
    Boolean(props.busy) ||
    ['asleep', 'lounging'].includes(props.mood),
);

watch(ignoresPointer, rest);

useEventListener(
  'pointermove',
  (event: PointerEvent) => {
    if (event.pointerType === 'touch' || ignoresPointer.value) return;

    const box = turtle.value?.getBoundingClientRect();
    if (!box?.width) return;

    const scale = 64 / box.width;
    const dx =
      (props.mirrored ? box.right - event.clientX : event.clientX - box.left) * scale - SNOUT.x;
    const dy = (event.clientY - box.top) * scale - SNOUT.y;

    // Past the cheek the pointer is over the shell, where the head cannot turn.
    if (Math.hypot(dx, dy) > NOTICE_DISTANCE || dx > 9) return lookAway();

    keepInterest();
    target.value = { dx, dy };

    if (!watching.value) {
      if (!noticing.value) notice();
    } else if (!canBite()) stopAiming();
    else if (!aiming.value && !lunging.value) aim();
  },
  { passive: true },
);

useEventListener(() => document.documentElement, 'pointerleave', lookAway);

const parts = (selector: string) => turtle.value?.querySelectorAll(selector) ?? [];

/** A leaf rarely lies a whole number of steps away, so the legs ease out of mid-step, and into it. */
watch(
  () => props.busy === 'walking',
  async () => {
    if (isReducedMotion.value) return;

    const settle = easeFromCurrent(parts('.leg, .foot'), 'transform');
    await nextTick();
    settle({ duration: 320 });
  },
);

/** Waking, the eyes open before the head comes out; falling asleep, they close once it is in. Music only slides it out. */
watch(
  () => props.mood,
  async (mood, before) => {
    if (isReducedMotion.value) return;

    const waking = before === 'asleep' && mood !== 'lounging';
    const dozingOff = mood === 'asleep';
    const lying = [mood, before].includes('lounging');
    const head = easeFromCurrent(parts('.head'), 'transform');
    const stance = easeFromCurrent(parts('.posture, .leg'), 'transform');
    const breath = easeFromCurrent(parts('.body'), 'transform');
    const eyelids = easeFromCurrent(parts('.eyelid'), 'opacity');
    await nextTick();

    eyelids({ duration: 500, delay: dozingOff ? 1100 : waking ? 450 : 200 });
    head({ duration: lying ? 1800 : 1200, delay: waking ? 900 : 0 });
    stance({ duration: 900, delay: waking ? 900 : 300 });
    breath({ duration: 900 });
  },
);

/** Blends into and out of the nod; lying down, only once the headphones are on. */
watch(
  () => props.nod,
  async (nod, before) => {
    if (isReducedMotion.value) return;

    const blend = easeFromCurrent(parts('.nod'), 'transform');
    await nextTick();
    blend({ duration: 900, delay: !before && nod && props.mood === 'lounging' ? 1500 : 0 });
  },
);

const nodding = useTemplateRef<SVGGElement>('nodding');

defineExpose({
  /** 0–1. Written straight to the element: a re-render on every frame would redraw the whole turtle. */
  nodTo: (nod: number) => nodding.value?.style.setProperty('--nod', nod.toFixed(2)),
});

const state = computed(() => {
  if (hidden.value) return 'hidden';
  if (lunging.value) return 'nibbling';
  return watching.value ? 'watching' : 'idle';
});
</script>

<style scoped>
/* The loader's palette, quietened towards the muted text it stands beside. */
.turtle {
  --skin: color-mix(in oklab, var(--turtle-skin) 65%, var(--muted-foreground));
  --skin-shade: color-mix(in oklab, var(--turtle-skin-shade) 65%, var(--muted-foreground));
  --shell: color-mix(in oklab, var(--turtle-shell) 65%, var(--muted-foreground));
  --shell-light: color-mix(in oklab, var(--turtle-shell-light) 70%, var(--muted-foreground));
  --shell-shade: color-mix(in oklab, var(--turtle-shell-shade) 65%, var(--muted-foreground));
  --marking: color-mix(in oklab, var(--turtle-marking) 80%, var(--muted-foreground));
  --headphones: color-mix(in oklab, var(--foreground) 80%, var(--muted-foreground));
}

.skin {
  fill: var(--skin);
}
.skin-shade {
  fill: var(--skin-shade);
}
.shell {
  fill: var(--shell);
}
.shell-light {
  fill: var(--shell-light);
}
.shell-shade {
  fill: var(--shell-shade);
}
.plastron {
  fill: var(--marking);
}
.ear {
  fill: color-mix(in oklab, var(--turtle-ear) 85%, var(--muted-foreground));
}
.blotch {
  fill: var(--turtle-seam);
  opacity: 0.55;
}
.eye {
  fill: var(--turtle-eye);
}
.glint {
  fill: var(--turtle-glint);
}

.shadow {
  fill: var(--muted-foreground);
  opacity: 0.16;
}

.seam,
.pattern,
.stripe,
.mouth,
.claws {
  fill: none;
  stroke: var(--marking);
  stroke-linecap: round;
  stroke-linejoin: round;
}

.seam {
  stroke: var(--turtle-seam);
  stroke-width: 0.9;
}

.pattern {
  stroke-width: 0.9;
  opacity: 0.85;
}

.stripe {
  stroke-width: 1.1;
}

.mouth {
  stroke: var(--turtle-eye);
  stroke-width: 0.7;
}

.claws {
  stroke-width: 0.7;
}

/* Slow enough to read as alive, not as loading. The feet stay planted. */
.body {
  animation: breathe 4.5s ease-in-out infinite;
}

.eyelid {
  opacity: 0;
  animation: blink 6.5s linear infinite;
}

.neck,
.face {
  transform-origin: 27px 22.5px;
  transition: transform 550ms cubic-bezier(0.4, 0, 0.2, 1);
}

.face {
  transform-origin: 15.5px 21.5px;
}
.jaw {
  transform-origin: 8.8px 22.6px;
}
.gullet {
  fill: color-mix(in oklab, var(--turtle-ear) 40%, var(--turtle-eye));
}
.tongue {
  fill: color-mix(in oklab, var(--turtle-ear) 60%, var(--turtle-glint));
}

/* Not inherited, so a nod restyles one element and not the whole head. */
@property --nod {
  syntax: '<number>';
  inherits: false;
  initial-value: 0;
}
/* Between the head and the neck, whose own transforms follow its state and the pointer. */
.nod {
  transform-origin: 27px 22.5px;
}
[data-nod='beat'] .nod {
  transform: rotate(calc(var(--nod, 0) * -3.5deg));
}
[data-nod='steady'] .nod {
  animation: nod 650ms ease-in-out infinite alternate;
}
[data-nod]:is([data-busy], [data-state='hidden'], [data-state='nibbling']) .nod {
  transform: none;
  transition: transform 200ms ease;
  animation: none;
}

.band-pad,
.slider,
.cup-light {
  fill: none;
  stroke: var(--muted-foreground);
  stroke-width: 0.8;
  stroke-linecap: round;
}
.slider {
  stroke-width: 0.5;
}
.cushion {
  fill: var(--muted-foreground);
}
.cup {
  fill: var(--headphones);
}
.cup-centre {
  fill: var(--turtle-ear);
}
.cup-light {
  stroke: var(--turtle-glint);
  stroke-width: 0.5;
  opacity: 0.7;
}
.headphones-enter-active,
.headphones-leave-active {
  transition:
    opacity 300ms ease,
    transform 300ms ease;
}
/* The head first comes out of the shell. */
[data-mood='lounging'] .headphones-enter-active {
  transition-delay: 1200ms;
}
.headphones-leave-active {
  transition-duration: 120ms;
}
.headphones-enter-from,
.headphones-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

/* It bites once the neck has stretched out. */
[data-state='nibbling'] .jaw {
  animation: nibble 340ms ease-in-out 450ms 3;
}

[data-busy='eating'] .jaw {
  animation: nibble 480ms ease-in-out 600ms 4;
}

/* The loader's gait, a little brisker. */
[data-busy='walking'] .leg,
[data-busy='walking'] .foot {
  animation: walk-leg 1s linear calc(var(--step) * 1s) infinite;
}

[data-busy='walking'] .foot {
  animation-name: walk-foot;
}

/* Moods apply only while nothing else holds its attention. */
[data-state='idle']:is([data-mood='asleep'], [data-mood='lounging'], [data-mood='basking']):not(
    [data-busy]
  )
  .eyelid {
  opacity: 1;
  animation: none;
}

[data-state='idle']:is([data-mood='asleep'], [data-mood='lounging']):not([data-busy]) .posture {
  transform: translateY(2.6px);
}
[data-state='idle']:is([data-mood='asleep'], [data-mood='lounging']):not([data-busy]) .leg {
  transform: scaleY(0.98);
}
[data-state='idle'][data-mood='asleep']:not([data-busy]) .head {
  transform: translate(6.5px, 1px);
}
/* Far enough out to nod, and to show the headphones. */
[data-state='idle'][data-mood='lounging']:not([data-busy]) .head {
  transform: translate(0.7px, 0.8px);
}
[data-state='idle']:is([data-mood='asleep'], [data-mood='lounging']):not([data-busy]) .body {
  animation-duration: 7s;
}

.snore path {
  fill: none;
  stroke: var(--muted-foreground);
  stroke-width: 0.9;
  stroke-linecap: round;
  stroke-linejoin: round;
  opacity: 0;
  animation: snore 5s ease-out infinite;
}

.snore g + g path {
  animation-delay: 0.9s;
}
.snore-leave-active {
  transition: opacity 400ms ease;
}
.snore-leave-to {
  opacity: 0;
}
:is([data-busy], [data-state='hidden']) .snore {
  display: none;
}

/* Into the shell at once; out again slowly, legs first and the head last. */
.posture,
.leg,
.tail,
.head {
  transition: transform 700ms cubic-bezier(0.3, 0, 0.2, 1);
}

.head {
  transform-origin: 22px 23.5px;
  transition-duration: 1100ms;
  transition-delay: 500ms;
}

[data-state='hidden'] :is(.posture, .leg, .tail, .head) {
  transition: transform 180ms ease-in;
}

[data-state='hidden'] .posture {
  transform: translateY(4.2px);
}
[data-state='hidden'] .leg {
  transform: translateY(-1px) scale(0.55);
}
[data-state='hidden'] .tail {
  transform: translateX(-13px);
}
[data-state='hidden'] .head {
  transform: translateX(8px) scale(0.6);
}

@keyframes nibble {
  45% {
    transform: rotate(-27deg);
  }
  80%,
  100% {
    transform: rotate(0deg);
  }
}

@keyframes walk-leg {
  0%,
  100% {
    transform: rotate(16deg);
  }
  70% {
    transform: rotate(-16deg);
  }
  80% {
    transform: translateY(-1.9px) rotate(-9deg);
  }
  92% {
    transform: translateY(-1.7px) rotate(13deg);
  }
}

@keyframes walk-foot {
  0%,
  100% {
    transform: rotate(-16deg);
  }
  70% {
    transform: rotate(16deg);
  }
  80% {
    transform: rotate(-22deg);
  }
  92% {
    transform: rotate(-6deg);
  }
}

@keyframes snore {
  0% {
    opacity: 0;
    transform: translate(1px, 2px);
  }
  25%,
  60% {
    opacity: 0.8;
  }
  90%,
  100% {
    opacity: 0;
    transform: translate(-1px, -2px);
  }
}

@keyframes nod {
  to {
    transform: rotate(-2.6deg);
  }
}

@keyframes breathe {
  50% {
    transform: translateY(-0.7px);
  }
}

@keyframes blink {
  0%,
  95.9%,
  99%,
  100% {
    opacity: 0;
  }
  96.5%,
  98.4% {
    opacity: 1;
  }
}

@media (prefers-reduced-motion: reduce) {
  .body,
  .eyelid,
  .jaw,
  .nod {
    animation: none !important;
  }

  .snore path {
    opacity: 0.8;
    animation: none;
  }

  .turtle :is(.posture, .leg, .tail, .head) {
    transition: none;
  }
}
</style>
