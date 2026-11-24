import type { Meta, StoryObj } from '@storybook/vue3-vite';

import { computed, defineComponent, onMounted, ref, watch } from 'vue';

import OrnamentCard from './ornament/OrnamentCard.vue';
import { STRING_LENGTH } from './ornament/stringPhysics';
import TreeOrnament from './ornament/TreeOrnament.vue';
import type { OrnamentKind } from './ornament/types';
import { useHangingOrnament } from './ornament/useHangingOrnament';
import { useHangingPhysics } from './ornament/useHangingPhysics';
import SeasonTree from './SeasonTree.vue';
import { treeShape, type Point } from './treeShape';
import FirTree from './FirTree.vue';

const meta: Meta<typeof SeasonTree> = {
  title: 'Seasons/Eglutė',
  component: SeasonTree,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, layout: 'fullscreen' },
  args: { label: 'Eglutė 2026' },
  render: (args) => ({
    components: { SeasonTree },
    setup: () => ({ args }),
    template: '<div class="mx-auto max-w-xl p-6"><SeasonTree v-bind="args" /></div>',
  }),
};

export default meta;
type Story = StoryObj<typeof meta>;

const dark = { surface: 'admin', theme: 'dark' } as const;

export const Fir: Story = {};
export const FirDark: Story = { globals: dark };
export const FirTurns: Story = { name: 'Fir · turns toward the pointer', args: { sway: true } };
export const FirTurnsDark: Story = { ...FirTurns, name: 'Fir · turns toward the pointer · dark', globals: dark };
export const FirSpin: Story = { name: 'Fir · slow spin', args: { spin: true, snow: 0.8 } };
export const FirSpinDark: Story = { ...FirSpin, name: 'Fir · slow spin · dark', globals: dark };

interface HungOrnament extends Point {
  kind: OrnamentKind;
  thread: number;
  color?: string;
  spin?: number;
  name: string;
  tenant: string;
  hungAt: string;
  greeting?: string;
  hearts: number;
}

/** Ornaments other people already hung, where they rest when the tree faces front. */
const othersOrnaments: HungOrnament[] = [
  { x: 470, y: 330, kind: 'straw', thread: 40, spin: 0.3, name: 'Gabija Petrauskaitė', tenant: 'VU SA MIF', hungAt: '2026-12-02 18:40', greeting: 'Ramių švenčių visiems atstovams!', hearts: 4 },
  { x: 560, y: 520, kind: 'bulb', thread: 58, color: 'oklch(0.7 0.17 25)', name: 'Lukas Jankauskas', tenant: 'VU SA FsF', hungAt: '2026-12-04 09:12', greeting: 'Ačiū už metus, iki sesijos!', hearts: 2 },
  { x: 390, y: 690, kind: 'bulb', thread: 46, color: 'oklch(0.7 0.14 250)', name: 'Austėja Kazlauskė', tenant: 'VU SA', hungAt: '2026-12-05 21:03', hearts: 0 },
  { x: 640, y: 830, kind: 'straw', thread: 66, spin: 1.7, name: 'Mantas Vaitkus', tenant: 'VU SA EVAF', hungAt: '2026-12-07 12:30', greeting: 'Gražių švenčių ir sėkmės egzaminuose.', hearts: 7 },
  { x: 300, y: 960, kind: 'bulb', thread: 38, color: 'oklch(0.78 0.15 150)', name: 'Ieva Stankevičiūtė', tenant: 'VU SA ChGF', hungAt: '2026-12-08 16:55', hearts: 1 },
  { x: 720, y: 980, kind: 'bulb', thread: 52, color: 'oklch(0.82 0.15 85)', name: 'Jonas Žukauskas', tenant: 'VU SA KF', hungAt: '2026-12-09 10:05', greeting: 'Happy holidays from KF!', hearts: 3 },
];

const HangingPlayground = defineComponent({
  components: { SeasonTree, TreeOrnament, OrnamentCard },
  setup() {
    const stage = ref<HTMLElement | null>(null);
    const tree = ref<{ layer: SVGGElement | null; rotation: number; unproject: (p: Point) => Point; project: (p: Point) => Point & { depth: number } } | null>(null);
    const layer = computed(() => tree.value?.layer ?? null);
    const ornament = useHangingOrnament(layer, (seen) => tree.value?.unproject(seen) ?? seen);
    const kind = ref<OrnamentKind>('straw');
    const color = ref('#e0a03a');
    const inspected = ref<number | null>(null);
    const pinned = ref<number | null>(null);
    const hearted = ref(new Set<number>());
    const physics = useHangingPhysics(() => {
      const current = tree.value;
      return current ? othersOrnaments.map((other, i) => ({ id: String(i), anchor: current.project(other), length: other.thread })) : [];
    });
    watch(() => tree.value?.rotation, () => physics.wake(), { immediate: true });
    onMounted(() => ornament.pickUp());

    const shown = computed(() => pinned.value ?? inspected.value);

    const inspect = (index: number, direction: number) => {
      inspected.value = index;
      physics.push(String(index), direction, 'brush');
    };

    const select = (index: number) => {
      pinned.value = pinned.value === index ? null : index;
      physics.push(String(index), 1);
    };

    const toggleHeart = (index: number) => {
      const next = new Set(hearted.value);
      if (next.has(index)) {
        next.delete(index);
      }
      else {
        next.add(index);
        physics.push(String(index), -1);
      }
      hearted.value = next;
    };

    const onStageClick = (event: MouseEvent) => {
      if (ornament.carrying.value) {
        ornament.hang(event);
      }
      else {
        pinned.value = null;
      }
    };

    /** Fades ornaments as they turn toward the silhouette; those behind the tree disappear. */
    const visibility = (depth: number) => Math.max(0, Math.min(1, depth * 3));

    /** The shown ornament's anchor in stage pixels, for placing its card. */
    const card = computed(() => {
      const index = shown.value;
      if (index === null) {
        return null;
      }
      const other = othersOrnaments[index];
      const matrix = layer.value?.getScreenCTM();
      const box = stage.value?.getBoundingClientRect();
      if (!other || !matrix || !box || !tree.value) {
        return null;
      }
      const seen = tree.value.project(other);
      const screen = new DOMPoint(seen.x, seen.y).matrixTransform(matrix);
      return {
        ...other,
        x: screen.x - box.left,
        y: screen.y - box.top - 8,
        pinned: pinned.value === index,
        hearts: other.hearts + (hearted.value.has(index) ? 1 : 0),
        hearted: hearted.value.has(index),
      };
    });

    /** The user's own ornament turns with the tree once hung; while carried it stays in the hand. */
    const own = (project: (p: Point) => Point & { depth: number }) => {
      const anchor = ornament.anchor.value;
      const weight = ornament.weight.value;
      if (!anchor || !weight) {
        return null;
      }
      if (ornament.carrying.value || !ornament.placed.value) {
        return { anchor, weight, depth: 1 };
      }
      const seen = project(ornament.placed.value);
      return {
        anchor: seen,
        weight: { x: seen.x + weight.x - anchor.x, y: seen.y + weight.y - anchor.y },
        depth: seen.depth,
      };
    };

    return { stage, tree, ornament, othersOrnaments, kind, color, inspected, pinned, shown, physics, inspect, select, toggleHeart, onStageClick, visibility, card, own, STRING_LENGTH };
  },
  template: `
    <div class="mx-auto max-w-xl p-6">
      <div class="mb-3 flex flex-wrap items-center gap-4 text-sm">
        <label class="flex items-center gap-2">Siūlas
          <input v-model.number="ornament.length.value" type="range" :min="STRING_LENGTH.min" :max="STRING_LENGTH.max" aria-label="Siūlo ilgis">
        </label>
        <label class="flex items-center gap-1"><input v-model="kind" type="radio" value="straw"> Šiaudinukas</label>
        <label class="flex items-center gap-1"><input v-model="kind" type="radio" value="bulb"> Burbulas</label>
        <input v-if="kind === 'bulb'" v-model="color" type="color" aria-label="Spalva">
      </div>
      <p class="mb-3 text-sm text-muted-foreground">
        {{ ornament.carrying.value ? 'Judink pelę ir spustelk ant eglutės, kad pakabintum.' : 'Pakabinta. Paliesk žaisliuką: pamatysi, kas jį pakabino, ir galėsi palikti širdelę.' }}
        <button v-if="!ornament.carrying.value" type="button" class="ml-2 underline" @click.stop="ornament.pickUp()">Perkabinti</button>
      </p>
      <div ref="stage" class="relative" :class="ornament.carrying.value ? 'cursor-none' : ''" @click="onStageClick" @keydown.esc="pinned = null">
        <SeasonTree ref="tree" label="Eglutė 2026" sway @pointermove="ornament.onPointerMove">
          <template #default="{ project }">
            <g v-for="(other, i) in othersOrnaments" :key="i" :opacity="visibility(project(other).depth)">
              <TreeOrnament
                :anchor="project(other)"
                :kind="other.kind"
                :thread="other.thread"
                :color="other.color"
                :spin="other.spin"
                :label="other.name + ' žaisliukas'"
                :active="shown === i"
                :weight="physics.top(String(i))"
                @inspect="(direction) => inspect(i, direction)"
                @release="inspected = null"
                @select="select(i)"
              />
            </g>
            <g v-if="own(project)" :opacity="visibility(own(project).depth)">
              <TreeOrnament
                :anchor="own(project).anchor"
                :weight="own(project).weight"
                :thread="ornament.length.value"
                :spin="ornament.spin.value"
                :kind="kind"
                :color="color"
                :ghost="ornament.carrying.value"
              />
            </g>
          </template>
        </SeasonTree>
        <OrnamentCard v-if="card" v-bind="card" @heart="toggleHeart(shown)" @close="pinned = null" />
      </div>
    </div>
  `,
});

export const HangOrnament: Story = {
  name: 'Hang an ornament',
  render: () => ({ components: { HangingPlayground }, template: '<HangingPlayground />' }),
};
export const HangOrnamentDark: Story = { ...HangOrnament, name: 'Hang an ornament · dark', globals: dark };

export const SnowRotation: StoryObj<{ rotation: number; snow: number }> = {
  name: 'Snow · rotation and coverage',
  args: { rotation: 0, snow: 0.8 },
  argTypes: {
    rotation: { control: { type: 'range', min: 0, max: Math.PI * 2, step: 0.01 } },
    snow: { control: { type: 'range', min: 0, max: 1, step: 0.01 } },
  },
  render: (args) => ({
    components: { FirTree },
    setup: () => ({ args, shape: treeShape() }),
    template: '<svg viewBox="0 0 1000 1200" height="800" role="img" aria-label="Eglutė"><FirTree :shape :rotation="args.rotation" :snow="args.snow" /></svg>',
  }),
};
