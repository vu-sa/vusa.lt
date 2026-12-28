<template>
  <div
    ref="page"
    :class="[
      'relative flex h-svh flex-col overflow-hidden bg-background text-foreground',
      '[--tree-panel-width:22.5rem] [--tree-side-space:calc(var(--tree-panel-width)+4.5rem)]',
      'md:landscape:[@media(max-height:500px)]:[--tree-panel-width:25rem]',
    ]"
    data-slot="season-tree-page"
  >
    <Head :title="$t('season.tree.label', { year: String(year) })" />
    <ForestBackdrop class="absolute inset-0 h-full w-full" />
    <SkyClouds
      :cover="shownCloudCover(weather)"
      class="absolute inset-x-0 top-0 h-[60svh] w-full md:right-(--tree-side-space) md:w-auto"
    />

    <!-- The tree takes the page; on wider screens it centres in the space left of the cards. -->
    <main class="relative z-10 h-[55svh] shrink-0 md:h-full md:pr-(--tree-side-space)">
      <TreeStage
        :label="$t('season.tree.label', { year: String(year) })"
        :ornaments="tree.ornaments.value"
        :carried="[...tree.carried.values()]"
        :hearted="tree.hearted.value"
        :me-id="me.id"
        :can-moderate
        :carrying
        :turnable="turnTree"
        :draft="tree.draft"
        :poke="tree.pokes.value"
        :focus
        :pointed-at
        :find="found"
        :snow="snowCover ?? 0"
        :weather
        :can-greet="!locked"
        :save-greeting="tree.greet"
        :load-hearts="tree.heartGivers"
        :allowed-borders="tree.mine.value.allowedLooks.border"
        :members="tree.members.value"
        :rewards="rewards ?? null"
        @hang="onHang"
        @carry="tree.carry"
        @heart="tree.toggleHeart"
        @moderate="tree.toggleGreetingHidden"
        @poke="tree.poke"
        @cancel="cancel"
      />
      <AdventLauncher
        v-if="tree.advent.value"
        :today="advent.today"
        :waiting="advent.waiting"
        class="absolute top-1/2 left-6 z-10 hidden -translate-y-1/2 xl:flex"
        @open="panel?.openCalendar()"
      />
      <!-- One on each side of the trunk, narrow enough to wrap rather than reach it on a phone. -->
      <WeatherNote
        v-if="liveSeason"
        :city="sky.city.value"
        :weather
        stacked
        attribution
        class="absolute bottom-3 left-3 z-10 max-w-[calc(50%-2.75rem)] flex-wrap md:max-w-xs"
        @choose="sky.choose"
      />
      <div
        class="absolute right-3 bottom-3 z-10 flex max-w-[calc(50%-2.75rem)] flex-col items-end gap-1.5 text-right md:right-[calc(var(--tree-side-space)+0.75rem)] md:max-w-xs"
      >
        <TreePictureButton
          v-if="canModerate && !locked && !carrying"
          :year
          :page
          class="hidden md:block"
        />
        <!-- Only a mouse ever turns the tree, so a phone has nothing to switch. -->
        <label
          class="hidden cursor-pointer items-center gap-1.5 text-xs text-muted-foreground pointer-fine:inline-flex"
          data-slot="tree-turn-toggle"
        >
          <Checkbox v-model="turnTree" class="size-3.5" />
          {{ $t('season.tree.turn_toggle') }}
        </label>
        <TreeCountdown v-if="!locked && locksAt" :locks-at class="flex-wrap justify-end" />
      </div>
    </main>

    <aside
      class="relative z-10 min-h-0 flex-1 overflow-x-hidden overflow-y-auto border-t border-foreground/20 p-3 md:absolute md:inset-y-6 md:right-10 md:w-(--tree-panel-width) md:border-t-0 md:p-0"
    >
      <TreePanel
        ref="panel"
        v-model:draft="tree.draft"
        :year
        :locked
        :back-href="route('dashboard')"
        :ornament-count="tree.ornaments.value.length"
        :watchers="tree.members.value"
        :as-turtle="tree.asTurtle.value"
        :mine="tree.mine.value"
        :allowed-kinds="tree.mine.value.allowedKinds"
        :carrying
        :busy="tree.busy.value"
        :error="tree.error.value"
        :calendar-error="tree.calendarError.value"
        :timeline="tree.timeline.value"
        :fresh="tree.fresh.value"
        :can-moderate
        :rewards="rewards ?? null"
        :advent="calendar"
        :now
        :open-door="tree.openDoor"
        :hearted="tree.hearted.value"
        :load-hearts="tree.heartGivers"
        :me-id="me.id"
        @turtle="tree.setAsTurtle"
        @heart="tree.toggleHeart"
        @inspect="(id) => (pointedAt = id)"
        @release="(id) => pointedAt === id && (pointedAt = null)"
        @start="carrying = true"
        @cancel="cancel"
        @focus="focusOrnament"
        @find="findOrnament"
      />
      <WeatherSource v-if="liveSeason && weather" class="mt-4 block px-1 md:hidden" />
    </aside>
  </div>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useIntervalFn, useLocalStorage } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, provide, ref, useTemplateRef, watch } from 'vue';

import { Checkbox } from '@/Components/ui/checkbox';
import ForestBackdrop from '@/Features/Admin/Appearance/scenes/ForestBackdrop.vue';
import SkyClouds from '@/Features/Admin/Appearance/scenes/SkyClouds.vue';
import { shownCloudCover, type CityWeather } from '@/Features/Admin/Appearance/weather/types';
import { useCityWeather } from '@/Features/Admin/Appearance/weather/useCityWeather';
import WeatherNote from '@/Features/Admin/Appearance/weather/WeatherNote.vue';
import WeatherSource from '@/Features/Admin/Appearance/weather/WeatherSource.vue';
import AdventLauncher from '@/Features/Admin/Seasons/tree/calendar/AdventLauncher.vue';
import type { SeasonTreeProps } from '@/Features/Admin/Seasons/tree/live/useSeasonTree';
import { useSeasonTree } from '@/Features/Admin/Seasons/tree/live/useSeasonTree';
import {
  emblemTextsKey,
  type EmblemTexts,
} from '@/Features/Admin/Seasons/tree/ornament/ornamentText';
import TreePanel from '@/Features/Admin/Seasons/tree/panel/TreePanel.vue';
import TreePictureButton from '@/Features/Admin/Seasons/tree/picture/TreePictureButton.vue';
import TreeCountdown from '@/Features/Admin/Seasons/tree/TreeCountdown.vue';
import type { Point } from '@/Features/Admin/Seasons/tree/treeShape';
import TreeStage from '@/Features/Admin/Seasons/tree/TreeStage.vue';
import { isSameDay } from '@/Utils/dateTime';

// A page of its own: declaring the layout (as none) keeps admin.ts from wrapping it in the shell.
defineOptions({ layout: undefined });

const props = defineProps<
  SeasonTreeProps & {
    emblems: EmblemTexts;
    /** 0 at the season's start, 1 at the lock: how much snow has settled. */
    snowCover?: number;
    /** Preview only (Storybook): weather to show instead of fetching the chosen city's. */
    weather?: CityWeather | null;
  }
>();

const tree = useSeasonTree(props);
const { locked } = tree;
provide(
  emblemTextsKey,
  computed(() => ({ ...props.emblems, ...tree.revealedEmblems })),
);
const liveSeason = computed(() => Boolean(tree.advent.value));
const sky = useCityWeather(() => liveSeason.value && props.weather === undefined);
const weather = computed(() => (props.weather === undefined ? sky.weather.value : props.weather));
const carrying = ref(false);
/** Remembered per browser. */
const turnTree = useLocalStorage('season-tree-turn', true);
const page = useTemplateRef<HTMLElement>('page');
const panel = useTemplateRef<InstanceType<typeof TreePanel>>('panel');
const now = ref(Date.now());
useIntervalFn(() => {
  now.value = Date.now();
}, 15_000);

const calendar = computed(() => {
  const data = tree.advent.value;
  if (!data) {
    return null;
  }
  const today = data.doors.find(
    (door) => Date.parse(door.opensAt) <= now.value && isSameDay(door.opensAt, now.value),
  );
  return { ...data, today: today?.day ?? null };
});

/** Doors whose day has come and that are still shut, and whether today's is one of them. */
const advent = computed(() => {
  const waiting = (calendar.value?.doors ?? []).filter(
    (door) => !door.opened && !door.empty && Date.parse(door.opensAt) <= now.value,
  );
  const today = calendar.value?.today ?? null;
  return {
    waiting: waiting.length,
    today: waiting.some((door) => door.day === today) ? today : null,
  };
});
const focus = ref<string | null>(null);
/** The ornament whose line in the history is being pointed at. */
const pointedAt = ref<string | null>(null);

const onHang = async (rest: Point) => {
  if (tree.busy.value || locked.value) {
    return;
  }
  const saved = await tree.hang(rest);
  carrying.value = false;
  if (saved) {
    focus.value = saved.id;
  }
};

const cancel = () => {
  carrying.value = false;
  tree.dropCarry();
};

// Sync so a carry in progress drops before the lock disconnects the channel.
watch(
  locked,
  (isLocked) => {
    if (isLocked && carrying.value) {
      cancel();
    }
  },
  { flush: 'sync' },
);

/** "Rasti mano": the ornament swings and lights up for a moment, nothing opens. */
const found = ref<{ id: string; at: number } | null>(null);
const findOrnament = (id: string) => {
  found.value = { id, at: Date.now() };
};

const focusOrnament = (id: string) => {
  // Re-set so picking the same greeting twice still re-pins it.
  focus.value = null;
  requestAnimationFrame(() => {
    focus.value = id;
  });
};
</script>
