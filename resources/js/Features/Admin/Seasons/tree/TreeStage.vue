<template>
  <div
    ref="stage"
    :class="[
      'relative h-full w-full touch-none overflow-hidden',
      carrying ? '[&_svg]:cursor-none' : undefined,
      !carrying && zoom.zoomed.value ? 'cursor-grab active:cursor-grabbing' : undefined,
    ]"
    data-slot="tree-stage"
    @pointerover.capture="lastPointer = $event.pointerType"
    @pointerdown.capture="lastPointer = $event.pointerType"
    @pointerup="onPointerUp"
    v-on="zoom.handlers"
  >
    <div
      class="h-full w-full origin-top-left"
      :style="{ transform: zoom.transform.value }"
      data-slot="tree-zoom"
    >
      <SeasonTree
        ref="tree"
        :label
        :sway="turnable && !carrying"
        fill
        :snow
        @click="onStageClick"
        @pointermove="onPointerMove"
      >
        <template #default="{ project, coverMask, rotation }">
          <g
            v-for="{ ornament, geometry } in (
              projected ?? projectHanging(project, coverMask, rotation)
            ).values()"
            :key="ornament.id"
            :opacity="geometry.visibility"
          >
            <TreeOrnament
              :anchor="geometry.anchor"
              :kind="ornament.kind"
              :color="ornament.color ?? undefined"
              :second-color="ornament.second_color ?? undefined"
              :finish="ornament.finish"
              :cord="ornament.cord"
              :thread="ornament.string_length"
              :spin="spinOf(ornament.id)"
              :read-weight="geometry.readWeight"
              :label="ornamentLabel(ornament)"
              :focusable="!carrying && geometry.visibility > 0"
              :active="
                shown === ornament.id ||
                opened === ornament.id ||
                pointedAt === ornament.id ||
                glinting === ornament.id
              "
              :cover-mask="physics.swinging(ornament.id) ? undefined : geometry.coverMask"
              dim-at-night
              @inspect="(direction) => inspect(ornament.id, direction)"
              @release="hovered = null"
              @select="select(ornament.id)"
            />
          </g>

          <!-- Others carrying an ornament right now, swinging on its string, with their name over it. -->
          <g
            v-for="[id, other] in remote.shown"
            :key="id"
            opacity="0.8"
            data-slot="carried-ornament"
          >
            <TreeOrnament
              :anchor="other.anchor"
              :weight="other.weight"
              :kind="other.carried.kind"
              :color="other.carried.color ?? undefined"
              :second-color="other.carried.second_color ?? undefined"
              :finish="other.carried.finish"
              :cord="other.carried.cord"
              :thread="other.carried.string_length"
              ghost
            />
            <text
              :x="other.anchor.x"
              :y="other.anchor.y - 12"
              text-anchor="middle"
              font-size="20"
              style="
                fill: var(--foreground);
                stroke: var(--background);
                stroke-width: 5px;
                paint-order: stroke;
              "
            >
              {{ other.carried.user.name }}
            </text>
            <image
              v-if="other.carried.user.alias"
              :href="TURTLE_FACE"
              :x="other.anchor.x - 16"
              :y="other.anchor.y - 62"
              width="32"
              height="28"
              data-slot="carried-turtle"
            />
          </g>

          <TreeOrnament
            v-if="carrying && hand.anchor.value && hand.weight.value"
            :anchor="hand.anchor.value"
            :weight="hand.weight.value"
            :thread="draft.string_length"
            :spin="hand.spin.value"
            :kind="draft.kind"
            :color="draft.color ?? undefined"
            :second-color="draft.second_color ?? undefined"
            :finish="draft.finish"
            :cord="draft.cord"
            ghost
          />

          <!-- Whoever else touches an ornament shows for a moment above it, like a heart. -->
          <g
            v-for="face in floatingFaces"
            :key="face.key"
            :transform="`translate(${face.x} ${face.y})`"
            data-slot="floating-avatar"
          >
            <g class="season-floating-heart">
              <image
                v-if="face.turtle && face.photo"
                :href="face.photo"
                x="-22"
                y="-12"
                width="44"
                height="24"
                preserveAspectRatio="xMidYMid meet"
                data-slot="floating-turtle"
              />
              <template v-else>
                <clipPath :id="`${uid}-face-${face.key}`">
                  <circle r="15" />
                </clipPath>
                <circle
                  r="17"
                  style="fill: var(--background); stroke: var(--season-straw)"
                  stroke-width="2"
                />
                <image
                  v-if="face.photo"
                  :href="face.photo"
                  x="-15"
                  y="-15"
                  width="30"
                  height="30"
                  preserveAspectRatio="xMidYMid slice"
                  :clip-path="`url(#${uid}-face-${face.key})`"
                />
                <text
                  v-else
                  text-anchor="middle"
                  dominant-baseline="central"
                  font-size="13"
                  font-weight="700"
                  style="fill: var(--foreground)"
                >
                  {{ face.initials }}
                </text>
              </template>
            </g>
          </g>

          <!-- A heart floats up from an ornament whenever anyone gives it one. -->
          <g
            v-for="heart in floatingHearts"
            :key="heart.key"
            :transform="`translate(${heart.x} ${heart.y})`"
            data-slot="floating-heart"
          >
            <path
              class="season-floating-heart"
              d="M0 6 C -10 -2 -12 -10 -6 -13 C -2 -15 0 -12 0 -10 C 0 -12 2 -15 6 -13 C 12 -10 10 -2 0 6 Z"
              style="fill: var(--brand)"
            />
          </g>
        </template>
      </SeasonTree>
    </div>

    <SnowFall :intensity="weather?.snow ?? 0" :wind="weather?.wind ?? 0" />

    <SkyToggle class="absolute top-4 left-4" />

    <!-- Pinching is the main way in on a phone; the buttons are for anyone who can't pinch. Top right: the weather and the countdown have the bottom corners. -->
    <div
      :class="[
        'absolute top-3 right-3 z-10 flex-col border border-border bg-background/90',
        zoom.zoomed.value ? 'flex' : 'hidden pointer-coarse:flex',
      ]"
      data-slot="tree-zoom-controls"
      @click.stop
    >
      <Button
        variant="ghost"
        size="icon"
        class="size-11 rounded-none"
        :aria-label="$t('common.zoom_in')"
        :disabled="zoom.view.scale >= ZOOM.max"
        @click="zoom.zoomIn"
      >
        <Plus class="size-4" aria-hidden="true" />
      </Button>
      <Button
        variant="ghost"
        size="icon"
        class="size-11 rounded-none border-t border-border"
        :aria-label="$t('season.tree.zoom_out')"
        :disabled="!zoom.zoomed.value"
        @click="zoom.zoomOut"
      >
        <Minus class="size-4" aria-hidden="true" />
      </Button>
      <Button
        v-if="zoom.zoomed.value"
        variant="ghost"
        size="icon"
        class="size-11 rounded-none border-t border-border"
        :aria-label="$t('season.tree.zoom_reset')"
        @click="zoom.reset"
      >
        <Maximize class="size-4" aria-hidden="true" />
      </Button>
    </div>

    <button
      v-if="carrying"
      ref="placementControl"
      type="button"
      class="pointer-events-none absolute inset-0 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
      :aria-label="$t('season.tree.keyboard_hint')"
      data-slot="tree-placement-control"
      @keydown="onKeydown"
      @click="placeFromKeyboard"
    />
    <p
      v-if="carrying && outsideNotice"
      class="pointer-events-none absolute top-4 left-1/2 z-20 -translate-x-1/2 border border-border bg-popover/95 px-3 py-1.5 text-xs font-medium text-popover-foreground shadow-sm"
      role="status"
      data-slot="tree-outside-notice"
    >
      {{ $t('season.tree.placement_outside') }}
    </p>
    <p v-if="carrying" class="sr-only" aria-live="polite" data-slot="tree-placement-status">
      {{ placementStatus }}
    </p>

    <OrnamentCard
      v-if="card"
      :key="card.id"
      v-bind="card.props"
      :openable="pinned === card.id"
      @open="openPinned"
      @click.stop
    />

    <!-- Clicking an ornament opens it in full: the greeting, who hung it, hearts, and your own card's controls. -->
    <OrnamentDialog
      :ornament="openedOrnament"
      :own="openedOrnament?.user.id === meId"
      :hearted="opened !== null && hearted.has(opened)"
      :can-heart="canGreet"
      :can-greet
      :save-greeting
      :load-hearts
      :can-moderate="
        canModerate && Boolean(openedOrnament?.greeting || openedOrnament?.greeting_original)
      "
      :allowed-borders
      :rewards
      @close="opened = null"
      @heart="opened && emit('heart', opened)"
      @moderate="opened && emit('moderate', opened)"
    />
  </div>
</template>

<script setup lang="ts">
import { Maximize, Minus, Plus } from '@lucide/vue';
import { useEventListener } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, onBeforeUnmount, ref, useId, useTemplateRef, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import SnowFall from '@/Features/Admin/Appearance/falling/SnowFall.vue';
import type { CityWeather } from '@/Features/Admin/Appearance/weather/types';
import SkyToggle from '@/Features/Admin/Seasons/tree/SkyToggle.vue';

import type { ConePoint } from './coneProjection';
import type {
  CarriedOrnament,
  HeartGiver,
  OrnamentDraft,
  SeasonRewardsData,
  TreeOrnamentData,
} from './live/types';
import { useRemoteCarries } from './live/useRemoteCarries';
import type { TreeMember } from './live/useSeasonTreeChannel';
import OrnamentCard from './ornament/OrnamentCard.vue';
import OrnamentDialog from './ornament/OrnamentDialog.vue';
import { useOrnamentText } from './ornament/ornamentText';
import type { CardBorder } from './ornament/premium';
import TreeOrnament from './ornament/TreeOrnament.vue';
import { useHangingOrnament } from './ornament/useHangingOrnament';
import { useHangingPhysics, type Hung } from './ornament/useHangingPhysics';
import SeasonTree from './SeasonTree.vue';
import { TREE_VIEWBOX, type Point } from './treeShape';
import { usePinchZoom, ZOOM } from './usePinchZoom';

const props = defineProps<{
  label: string;
  ornaments: TreeOrnamentData[];
  carried: CarriedOrnament[];
  hearted: Set<string>;
  meId: string;
  canModerate: boolean;
  /** The tree turns toward the mouse. */
  turnable?: boolean;
  /** You are holding your ornament and the next click on the tree hangs it. */
  carrying: boolean;
  draft: OrnamentDraft;
  /** The latest poke from someone else, to swing that ornament here too. */
  poke: { id: string; direction: number; at: number; by?: string; alias?: boolean } | null;
  /** Pin this ornament's card from outside, e.g. from the greetings list. */
  focus?: string | null;
  /** Snow settled on the branches, 0–1. */
  snow?: number;
  /** Vilnius right now: falling snow and wind gusts. */
  weather?: CityWeather | null;
  /** The tree is open, so your own ornament's card lets you write its greeting. */
  canGreet?: boolean;
  saveGreeting?: (greeting: string, border: CardBorder) => Promise<string | null>;
  loadHearts?: (id: string) => Promise<HeartGiver[]>;
  /** For your own card: the borders you may pick, and how far you are from the rest. */
  allowedBorders?: CardBorder[];
  rewards?: SeasonRewardsData | null;
  /** Who is here now, to put a face to someone touching an ornament. */
  members?: TreeMember[];
  /** An ornament pointed at from the history: it only lights up; swinging and its card stay for a touch on the tree. */
  pointedAt?: string | null;
  /** Show where an ornament hangs: it swings and lights up for a moment, without opening. */
  find?: { id: string; at: number } | null;
}>();

const emit = defineEmits<{
  hang: [rest: Point];
  carry: [rest: Point];
  heart: [id: string];
  moderate: [id: string];
  poke: [id: string, direction: number];
  cancel: [];
}>();

const uid = useId();
const ornamentText = useOrnamentText();
const stage = ref<HTMLElement | null>(null);
const placementControl = ref<HTMLButtonElement | null>(null);
type Tree = InstanceType<typeof SeasonTree>;
const tree = useTemplateRef<Tree>('tree');
const layer = computed(() => tree.value?.layer ?? null);

// Dragging to pan would fight the hand while an ornament is carried.
const zoom = usePinchZoom(stage, () => !props.carrying);
// Zooming and panning move the tree under a resting mouse, so its turn measures it again.
watch(
  () => [zoom.view.scale, zoom.view.x, zoom.view.y],
  () => tree.value?.dropBox(),
);
const hand = useHangingOrnament(layer, (seen) => tree.value?.unproject(seen) ?? seen);
/** An ornament being moved is lifted off the tree: yours while you carry it, others' while they do. */
const hanging = computed(() => {
  const lifted = new Set(props.carried.map((carry) => carry.user.id));
  if (props.carrying) {
    lifted.add(props.meId);
  }
  return props.ornaments.filter((ornament) => !lifted.has(ornament.user.id));
});

interface HungGeometry extends Hung {
  rest: Point;
  rotation: number;
  anchor: ConePoint;
  depth: number;
  visibility: number;
  coverMask: string | undefined;
  readWeight: () => Point | undefined;
}

type ProjectedOrnaments = Map<string, { ornament: TreeOrnamentData; geometry: HungGeometry }>;

const toTree = (rest: Point): Point => ({
  x: rest.x * TREE_VIEWBOX.width,
  y: rest.y * TREE_VIEWBOX.height,
});
const toNormal = (point: Point): Point => ({
  x: point.x / TREE_VIEWBOX.width,
  y: point.y / TREE_VIEWBOX.height,
});

const projectHanging = (
  project: Tree['project'],
  coverMask: Tree['coverMask'],
  rotation: number,
  previous?: ProjectedOrnaments,
): ProjectedOrnaments => {
  const ornaments: ProjectedOrnaments = new Map();
  for (const ornament of hanging.value) {
    const { id, string_length: length } = ornament;
    const x = ornament.x * TREE_VIEWBOX.width;
    const y = ornament.y * TREE_VIEWBOX.height;
    const cached = previous?.get(id)?.geometry;
    const samePlacement = cached && cached.rest.x === x && cached.rest.y === y;
    let geometry = cached;
    if (
      !geometry ||
      !samePlacement ||
      geometry.rotation !== rotation ||
      geometry.length !== length
    ) {
      const rest = samePlacement ? cached.rest : { x, y };
      const anchor = samePlacement && cached.rotation === rotation ? cached.anchor : project(rest);
      geometry = {
        id,
        rest,
        rotation,
        anchor,
        length,
        depth: anchor.depth,
        visibility: Math.max(0, Math.min(1, anchor.depth * 3)),
        coverMask:
          samePlacement && cached.length === length ? cached.coverMask : coverMask(rest, length),
        readWeight: cached?.readWeight ?? (() => physics.top(id)),
      };
    }
    ornaments.set(id, { ornament, geometry });
  }
  return ornaments;
};

const projected = computed<ProjectedOrnaments | undefined>((previous) => {
  const current = tree.value;
  return current
    ? projectHanging(current.project, current.coverMask, current.rotation, previous)
    : undefined;
});
const physics = useHangingPhysics(() =>
  Array.from(projected.value?.values() ?? [], ({ geometry }) => geometry),
);
watch(projected, physics.wake, { immediate: true });

const projectOrnament = (ornament: TreeOrnamentData) =>
  projected.value?.get(ornament.id)?.geometry.anchor ?? tree.value?.project(toTree(ornament));

/** Hearts drifting up from ornaments, whoever gave them. */
const floatingHearts = ref<{ key: number; x: number; y: number }[]>([]);
let heartKey = 0;
const knownHearts = new Map(props.ornaments.map((ornament) => [ornament.id, ornament.hearts]));

watch(
  () => props.ornaments.map((ornament) => [ornament.id, ornament.hearts] as const),
  (counts) => {
    let byId: Map<string, TreeOrnamentData> | null = null;
    for (const [id, hearts] of counts) {
      const before = knownHearts.get(id);
      knownHearts.set(id, hearts);
      if (before === undefined || hearts <= before) {
        continue;
      }
      byId ??= new Map(props.ornaments.map((ornament) => [ornament.id, ornament]));
      const ornament = byId.get(id);
      if (!ornament) {
        continue;
      }
      const seen = projectOrnament(ornament);
      if (!seen) {
        continue;
      }
      const heart = { key: heartKey++, x: seen.x, y: seen.y + ornament.string_length + 30 };
      floatingHearts.value = [...floatingHearts.value, heart];
      setTimeout(() => {
        floatingHearts.value = floatingHearts.value.filter(
          (heartOnTree) => heartOnTree.key !== heart.key,
        );
      }, 1600);
    }
  },
);

/** Faces of others floating up from what they touched; one per person and ornament every few seconds. */
const floatingFaces = ref<
  { key: number; x: number; y: number; photo: string | null; initials: string; turtle: boolean }[]
>([]);
/** Whoever plays as the turtle shows its face instead of their own. */
const TURTLE_FACE = '/logos/emblems/turtle-santa.svg';
const lastFace = new Map<string, number>();
let faceKey = 0;
const FACE_GAP_MS = 3000;

/** How long a face may wait for its photo before floating up with initials instead. */
const PHOTO_WAIT_MS = 1500;

/**
 * Photos of everyone on the tree, fetched as they arrive so a face floats up whole: resolves to the
 * photo once loaded, or null when it fails or is slow.
 */
const photos = new Map<string, Promise<string | null>>();
const loadPhoto = (url: string): Promise<string | null> => {
  let pending = photos.get(url);
  if (!pending) {
    pending = new Promise((resolve) => {
      const image = new Image();
      image.onload = () => resolve(url);
      image.onerror = () => resolve(null);
      image.src = url;
    });
    photos.set(url, pending);
  }
  return Promise.race([
    pending,
    new Promise<null>((resolve) => setTimeout(() => resolve(null), PHOTO_WAIT_MS)),
  ]);
};
watch(
  () => (props.members ?? []).map((member) => member.profile_photo_path),
  (urls) => {
    for (const url of urls) {
      if (url) {
        void loadPhoto(url);
      }
    }
  },
  { immediate: true },
);

const showFace = async (id: string, by: string, turtle = false) => {
  const ornament = props.ornaments.find((candidate) => candidate.id === id);
  const member = turtle
    ? { name: $t('season.tree.alias_name'), profile_photo_path: TURTLE_FACE }
    : (props.members ?? []).find((candidate) => candidate.id === by);
  const now = Date.now();
  if (!ornament || !member || now - (lastFace.get(`${by}:${id}`) ?? 0) < FACE_GAP_MS) {
    return;
  }
  lastFace.set(`${by}:${id}`, now);
  const photo = turtle
    ? TURTLE_FACE
    : member.profile_photo_path
      ? await loadPhoto(member.profile_photo_path)
      : null;
  // Placed after the wait, so the face rises from where the ornament hangs now.
  const seen = projectOrnament(ornament);
  if (!seen) {
    return;
  }
  const initials = member.name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase();
  const face = {
    key: faceKey++,
    x: seen.x,
    y: seen.y + ornament.string_length - 4,
    photo,
    initials,
    turtle,
  };
  floatingFaces.value = [...floatingFaces.value, face];
  setTimeout(() => {
    floatingFaces.value = floatingFaces.value.filter((other) => other.key !== face.key);
  }, 1600);
};

const remote = useRemoteCarries(
  () => props.carried,
  (rest) => tree.value?.project(rest) ?? rest,
);

const hovered = ref<string | null>(null);
/** The ornament open in its dialog; while one is, the hover card rests. */
const opened = ref<string | null>(null);
/** On a touch screen a tap pins the card instead of opening the dialog; the card's button opens it. */
const pinned = ref<string | null>(null);
/** How the last press came in: a finger pins, a mouse click or a key opens straight away. */
const lastPointer = ref<string>('mouse');
const shown = computed(() => (opened.value ? null : (pinned.value ?? hovered.value)));
const openedOrnament = computed(
  () => props.ornaments.find((ornament) => ornament.id === opened.value) ?? null,
);

/** A stable, per-ornament resting turn so straw ornaments don't all face the same way. */
const spinOf = (id: string) =>
  ([...id].reduce((sum, char) => sum + char.charCodeAt(0), 0) % 628) / 100;

const ornamentLabel = (ornament: TreeOrnamentData) => {
  const who =
    ornament.user.id === props.meId
      ? $t('season.tree.yours')
      : `${ornament.user.name}${ornament.tenant ? `, ${ornament.tenant}` : ''}`;
  return `${who} — ${ornamentText(ornament.kind, 'kind')}`;
};

watch(
  () => props.carrying,
  (carrying) => {
    if (carrying) {
      opened.value = null;
      pinned.value = null;
      hand.length.value = props.draft.string_length;
      hand.pickUp();
      // Keyboard users carry from here; pointer users never notice the focus.
      nextTick(() => placementControl.value?.focus({ preventScroll: true }));
    } else {
      hand.putDown();
    }
  },
);
watch(
  () => props.draft.string_length,
  (length) => {
    hand.length.value = length;
  },
);
watch(
  () => props.poke,
  (poke) => {
    if (!poke) {
      return;
    }
    physics.push(poke.id, poke.direction, 'brush');
    if (poke.by && poke.by !== props.meId) {
      void showFace(poke.id, poke.by, poke.alias === true);
    }
  },
);
const glinting = ref<string | null>(null);
let glintTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => props.find,
  (find) => {
    if (!find) {
      return;
    }
    physics.push(find.id, 1);
    glinting.value = find.id;
    if (glintTimer) {
      clearTimeout(glintTimer);
    }
    glintTimer = setTimeout(() => {
      glinting.value = null;
    }, 1600);
  },
);

watch(
  () => props.focus,
  (id) => {
    if (id) {
      opened.value = id;
      physics.push(id, 1);
    }
  },
);

const onPointerMove = (event: PointerEvent) => {
  if (!props.carrying) {
    return;
  }
  hand.onPointerMove(event);
  emitCarry();
};

/**
 * One touch reaches an ornament several ways at once (the finger entering it, its focus, the tap),
 * so a nudge on the ornament just nudged swings it and tells the others only once.
 */
let lastNudge = { id: '', at: 0 };
const nudge = (id: string, direction: number, how?: 'brush') => {
  const now = performance.now();
  if (lastNudge.id === id && now - lastNudge.at < 400) {
    return;
  }
  lastNudge = { id, at: now };
  physics.push(id, direction, how);
  emit('poke', id, direction);
};

const inspect = (id: string, direction: number) => {
  // A finger "hovers" just before it taps; its card waits for the tap so it opens once, button and all.
  if (lastPointer.value !== 'touch') {
    hovered.value = id;
  }
  nudge(id, direction, 'brush');
};

const select = (id: string) => {
  if (zoom.gesturing.value) {
    return;
  }
  if (lastPointer.value === 'touch') {
    pinned.value = id;
  } else {
    opened.value = id;
  }
  nudge(id, 1);
};

const emitPlaced = () => {
  if (hand.placed.value) {
    emit('hang', toNormal(hand.placed.value));
  }
};

const emitCarry = () => {
  const anchor = hand.anchor.value;
  if (anchor && tree.value) {
    emit('carry', toNormal(tree.value.unproject(anchor)));
  }
};

const openPinned = () => {
  opened.value = pinned.value;
  pinned.value = null;
};

const outsideNotice = ref(false);
let outsideTimer: ReturnType<typeof setTimeout> | null = null;
const flashOutside = () => {
  outsideNotice.value = true;
  if (outsideTimer !== null) {
    clearTimeout(outsideTimer);
  }
  outsideTimer = setTimeout(() => {
    outsideNotice.value = false;
    outsideTimer = null;
  }, 1800);
};
onBeforeUnmount(() => {
  if (outsideTimer !== null) {
    clearTimeout(outsideTimer);
  }
  if (glintTimer !== null) {
    clearTimeout(glintTimer);
  }
});

let lastTouchHangAt = 0;

const onStageClick = (event: MouseEvent) => {
  if (zoom.gesturing.value) {
    return;
  }
  // Suppress the synthetic click that follows a touch pointerup hang.
  if (performance.now() - lastTouchHangAt < 450) {
    return;
  }
  // A tap beside the ornaments lets a pinned card go.
  pinned.value = null;
  if (props.carrying) {
    if (hand.hang(event)) {
      emitPlaced();
    } else {
      flashOutside();
    }
  }
};

/** A finger lifted over the tree hangs what it carried there; lifted elsewhere, it stays in hand. */
const onPointerUp = (event: PointerEvent) => {
  if (!props.carrying || event.pointerType === 'mouse' || zoom.gesturing.value) {
    return;
  }
  hand.onPointerMove(event);
  if (hand.hang(event)) {
    lastTouchHangAt = performance.now();
    emitPlaced();
  } else {
    flashOutside();
  }
};

useEventListener(
  typeof window === 'undefined' ? null : window,
  'keydown',
  (event: KeyboardEvent) => {
    if (event.key === 'Escape' && props.carrying) {
      emit('cancel');
    }
  },
);

/** Where the keyboard starts carrying from: the middle of the tree. */
const KEYBOARD_START: Point = { x: TREE_VIEWBOX.width / 2, y: TREE_VIEWBOX.height * 0.55 };
const ARROWS: Record<string, Point> = {
  ArrowLeft: { x: -1, y: 0 },
  ArrowRight: { x: 1, y: 0 },
  ArrowUp: { x: 0, y: -1 },
  ArrowDown: { x: 0, y: 1 },
};

const placeFromKeyboard = () => {
  if (!hand.anchor.value) {
    hand.moveTo(KEYBOARD_START);
  }
  if (hand.hangHere()) {
    emitPlaced();
  }
};

const onKeydown = (event: KeyboardEvent) => {
  lastPointer.value = 'keyboard';
  if (event.key === 'Escape') {
    if (props.carrying) {
      emit('cancel');
    }
    return;
  }
  if (!props.carrying) {
    return;
  }
  const arrow = ARROWS[event.key];
  if (arrow) {
    event.preventDefault();
    const step = event.shiftKey ? 48 : 12;
    const from = hand.anchor.value ?? KEYBOARD_START;
    hand.moveTo({
      x: Math.min(TREE_VIEWBOX.width, Math.max(0, from.x + arrow.x * step)),
      y: Math.min(TREE_VIEWBOX.height, Math.max(0, from.y + arrow.y * step)),
    });
    emitCarry();
  } else if (event.key === 'Enter' || event.key === ' ') {
    event.preventDefault();
    placeFromKeyboard();
  }
};

const placementStatus = computed(() => {
  if (!hand.anchor.value) {
    return '';
  }
  return $t(
    hand.inside(hand.anchor.value)
      ? 'season.tree.placement_inside'
      : 'season.tree.placement_outside',
  );
});

const card = computed(() => {
  const id = shown.value;
  const ornament = id ? props.ornaments.find((candidate) => candidate.id === id) : undefined;
  // Measured only with a card open: each read forces a layout in the middle of the tree's animation.
  if (!ornament) {
    return null;
  }
  // Read so the card follows the tree when it is zoomed or panned.
  void [zoom.view.scale, zoom.view.x, zoom.view.y];
  const matrix = layer.value?.getScreenCTM?.();
  const box = stage.value?.getBoundingClientRect();
  if (!matrix || !box) {
    return null;
  }
  const seen = projectOrnament(ornament);
  if (!seen) {
    return null;
  }
  const screen = new DOMPoint(seen.x, seen.y).matrixTransform(matrix);
  const own = ornament.user.id === props.meId;
  const hidden = ornament.greeting_hidden;

  const rawX = screen.x - box.left;
  const rawY = screen.y - box.top;
  const cardHalf = 128;
  const edgePad = 12;
  const clampedX =
    box.width > (cardHalf + edgePad) * 2
      ? Math.max(cardHalf + edgePad, Math.min(box.width - cardHalf - edgePad, rawX))
      : box.width / 2;
  const arrowOffset = Math.max(-108, Math.min(108, Math.round(rawX - clampedX)));
  const below = rawY < 185 && box.height - rawY > 185;

  return {
    id: ornament.id,
    props: {
      name: own ? $t('season.tree.yours') : ornament.user.name,
      tenant: ornament.tenant ?? '',
      hungAt: ornament.hung_at,
      border: ornament.border,
      greeting:
        ornament.greeting ??
        (hidden && (own || props.canModerate)
          ? (ornament.greeting_original ?? undefined)
          : undefined),
      hiddenNote:
        hidden && (own || props.canModerate) ? $t('season.tree.greeting_hidden') : undefined,
      x: clampedX,
      y: below ? rawY + 34 : rawY - 8,
      below,
      arrowOffset,
      hearts: ornament.hearts,
      hearted: props.hearted.has(ornament.id),
    },
  };
});
</script>

<style scoped>
/* Keyframes are the one thing utilities can't express here. */
@keyframes season-heart-rise {
  0% {
    transform: translateY(0) scale(0.6);
    opacity: 0;
  }
  15% {
    transform: translateY(-10px) scale(1.1);
    opacity: 0.95;
  }
  100% {
    transform: translateY(-120px) scale(0.9);
    opacity: 0;
  }
}

.season-floating-heart {
  animation: season-heart-rise 1.5s ease-out forwards;
  transform-box: fill-box;
  transform-origin: center;
}

@media (prefers-reduced-motion: reduce) {
  .season-floating-heart {
    animation: none;
    opacity: 0;
  }
}

:global(html.reduce-motion) .season-floating-heart {
  animation: none;
  opacity: 0;
}
</style>
