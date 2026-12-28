<template>
  <div
    class="flex flex-col gap-4 md:h-full md:landscape:[@media(max-height:500px)]:h-auto"
    data-slot="tree-panel"
  >
    <!-- The heading stands on the sky itself; only the working parts get a pane. -->
    <!-- While hanging, phones keep only the hint and the way out below the tree. -->
    <header :class="['px-1 pb-2 md:px-0', carrying && 'max-md:hidden']" data-slot="tree-header">
      <Button as-child variant="ghost" size="sm" voice="sentence" class="mb-3 gap-1.5">
        <Link :href="backHref" data-slot="tree-back">
          <ArrowLeft class="size-4" aria-hidden="true" />
          {{ $t('season.tree.back') }}
        </Link>
      </Button>
      <h1 class="u-display text-3xl">
        {{ $t('season.tree.heading') }}
      </h1>
      <p class="mt-2.5 text-xs leading-relaxed text-foreground/80" data-slot="tree-intro">
        {{ locked ? $t('season.tree.intro_locked') : $t('season.tree.intro') }}
      </p>
      <!-- While open, the countdown under the tree says when it closes. -->
      <p v-if="locked" class="mt-3 text-sm font-semibold" data-slot="season-tree-status">
        {{ $t('season.tree.locked', { year: String(year) }) }}
      </p>
      <div
        v-if="!locked && shownWatchers.length > 0"
        class="mt-3 flex items-center gap-2"
        data-slot="tree-watchers"
      >
        <span class="text-xs text-muted-foreground">{{
          $t('season.tree.watching', { count: String(shownWatchers.length) })
        }}</span>
        <div
          class="inline-flex flex-row items-center py-0.5"
          role="group"
          :aria-label="$t('Naudotojai')"
        >
          <div
            v-for="(watcher, index) in visibleWatchers"
            :key="watcher.id || index"
            class="relative flex items-center"
            :class="watcherGapClass(index)"
            :style="{ zIndex: index + 1 }"
          >
            <img
              v-if="watcher.alias"
              :src="watcher.profile_photo_path ?? TURTLE_FACE"
              :alt="watcher.name"
              :title="watcher.name"
              :class="[
                'h-5 w-8 shrink-0 object-contain',
                index > 0
                  ? '[filter:drop-shadow(-1.5px_0_0_var(--background))_drop-shadow(0_-1px_0_var(--background))_drop-shadow(0_1px_0_var(--background))]'
                  : undefined,
              ]"
              data-slot="tree-watcher-turtle"
            />
            <UserAvatar v-else :user="watcher" :size="26" />
          </div>
          <Avatar
            v-if="hiddenWatcherCount > 0"
            size="xs"
            class="relative -ml-2 ring-2 ring-background"
            :style="{ zIndex: visibleWatchers.length + 1 }"
          >
            <AvatarFallback class="text-2xs font-medium">
              +{{ hiddenWatcherCount }}
            </AvatarFallback>
          </Avatar>
        </div>
      </div>
    </header>

    <!-- No pane of its own: one compact row, so the history below gets the room. Keeps "Rasti mano" on locked trees too. -->
    <section
      v-if="!locked || mine.ornament"
      ref="yours"
      :class="['border-t border-border/60 px-1 pt-3 md:px-0', carrying && 'max-md:border-t-0']"
      data-slot="tree-yours"
    >
      <div
        :class="[
          'mb-2 flex min-h-8 items-center justify-between gap-2',
          carrying && 'max-md:hidden',
        ]"
      >
        <h2 class="u-eyebrow">
          {{ $t('season.tree.yours') }}
        </h2>
        <Button
          v-if="mine.ornament && !carrying"
          variant="ghost"
          size="sm"
          voice="sentence"
          class="h-8 gap-1.5 text-xs pointer-coarse:min-h-11"
          data-slot="tree-find-mine"
          @click="emit('find', mine.ornament.id)"
        >
          <LocateFixed class="size-3.5" aria-hidden="true" />
          {{ $t('season.tree.find_mine') }}
        </Button>
      </div>

      <template v-if="!locked">
        <div v-if="carrying" class="flex items-center justify-between gap-3">
          <p class="text-sm" role="status">
            {{ $t('season.tree.carrying_hint') }}
          </p>
          <Button
            variant="outline"
            size="sm"
            voice="sentence"
            class="shrink-0 pointer-coarse:min-h-11"
            data-slot="tree-cancel"
            @click="cancelHanging"
          >
            {{ $t('common.cancel') }}
          </Button>
        </div>

        <div v-else class="flex items-center gap-3">
          <button
            v-if="canMove"
            type="button"
            :class="[
              'group w-24 shrink-0',
              'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
              !mine.ornament && !boxOpened ? 'ornament-box-glow' : undefined,
            ]"
            :aria-label="$t('season.tree.choose_other')"
            data-slot="ornament-box"
            @click="openBox"
          >
            <OrnamentBox
              :kind="draft.kind"
              :color="draft.color"
              :second-color="draft.second_color"
              :finish="draft.finish"
              :cord="draft.cord"
              :open="choosing"
            />
          </button>
          <OrnamentBox
            v-else-if="mine.ornament"
            :kind="mine.ornament.kind"
            :color="mine.ornament.color"
            :second-color="mine.ornament.second_color"
            :finish="mine.ornament.finish"
            :cord="mine.ornament.cord"
            class="w-24 shrink-0"
          />

          <div class="flex min-w-0 flex-1 flex-col gap-2">
            <div>
              <p class="text-sm font-semibold" data-slot="tree-yours-kind">
                {{
                  ornamentText(canMove ? draft.kind : (mine.ornament?.kind ?? draft.kind), 'kind')
                }}
              </p>
              <p class="text-xs text-muted-foreground">
                <template v-if="mine.adjustUntil && isFuture(mine.adjustUntil)">
                  {{ $t('season.tree.adjust_until', { time: formatTime(mine.adjustUntil) }) }}
                </template>
                <template v-else-if="mine.rehangAt && isFuture(mine.rehangAt)">
                  {{ $t('season.tree.rehang_at', { when: formatNearDate(mine.rehangAt) }) }}
                </template>
                <template v-else>
                  {{ $t('season.tree.box_hint') }}
                </template>
              </p>
            </div>
            <div class="flex flex-wrap gap-1.5">
              <Button
                v-if="canMove"
                variant="brand"
                size="sm"
                class="flex-1"
                :disabled="busy"
                data-slot="tree-hang"
                @click="emit('start')"
              >
                {{ mine.ornament ? $t('season.tree.rehang') : $t('season.tree.hang') }}
              </Button>
              <Button
                v-if="canMove"
                variant="outline"
                size="sm"
                voice="sentence"
                class="shrink-0"
                data-slot="tree-choose-other"
                @click="openBox"
              >
                {{ $t('season.tree.choose_button') }}
              </Button>
            </div>
            <Button
              v-if="mine.ornament"
              variant="ghost"
              size="sm"
              voice="sentence"
              class="h-8 justify-start text-xs text-muted-foreground hover:text-foreground pointer-coarse:min-h-11"
              data-slot="tree-edit-greeting"
              @click="emit('focus', mine.ornament.id)"
            >
              <MessageSquare class="size-3.5" aria-hidden="true" />
              {{
                mine.ornament.greeting || mine.ornament.greeting_original
                  ? $t('season.tree.greeting_edit')
                  : $t('season.tree.greeting_write')
              }}
            </Button>
          </div>
        </div>
        <p v-if="error" class="mt-2 text-sm text-status-danger" role="alert">
          {{ error }}
        </p>

        <Dialog v-model:open="choosing">
          <!-- The collection and the controls scroll on their own on desktop; phones switch between tabs with a sticky preview strip. -->
          <DialogContent
            class="flex max-h-[94svh] flex-col gap-4 overflow-hidden sm:max-w-5xl md:h-[min(94svh,48rem)]"
            data-slot="ornament-dialog"
          >
            <DialogHeader>
              <DialogTitle>{{ $t('season.tree.choose_title') }}</DialogTitle>
              <DialogDescription>
                <span class="md:hidden">{{ $t('season.tree.choose_description_short') }}</span>
                <span class="max-md:hidden">{{ $t('season.tree.choose_description') }}</span>
              </DialogDescription>
            </DialogHeader>
            <!-- Phones: keep the chosen ornament visible at all times and toggle between collection and customization. -->
            <div
              class="flex shrink-0 items-center gap-3 border-y border-border py-2 md:hidden"
              data-slot="ornament-mobile-bar"
            >
              <OrnamentPreview
                :kind="working.kind"
                :color="working.color"
                :second-color="working.second_color"
                :finish="working.finish"
                class="size-10 shrink-0"
              />
              <span class="min-w-0 flex-1 truncate text-sm font-semibold">
                {{ ornamentText(working.kind, 'kind') }}
              </span>
              <div class="flex shrink-0 border border-border" role="tablist">
                <button
                  type="button"
                  role="tab"
                  :aria-selected="mobileBoxTab === 'choose'"
                  :class="[
                    'px-3 py-1.5 text-xs font-semibold transition-colors u-touch',
                    mobileBoxTab === 'choose'
                      ? 'bg-foreground text-background'
                      : 'text-muted-foreground hover:text-foreground',
                  ]"
                  data-slot="ornament-tab-choose"
                  @click="mobileBoxTab = 'choose'"
                >
                  {{ $t('season.tree.tab_choose') }}
                </button>
                <button
                  type="button"
                  role="tab"
                  :aria-selected="mobileBoxTab === 'customize'"
                  :class="[
                    'border-l border-border px-3 py-1.5 text-xs font-semibold transition-colors u-touch',
                    mobileBoxTab === 'customize'
                      ? 'bg-foreground text-background'
                      : 'text-muted-foreground hover:text-foreground',
                  ]"
                  data-slot="ornament-tab-customize"
                  @click="mobileBoxTab = 'customize'"
                >
                  {{ $t('season.tree.tab_customize') }}
                </button>
              </div>
            </div>
            <div
              class="-mx-2 grid u-scrollbar-thin min-h-0 flex-1 gap-8 overflow-y-scroll px-2 md:grid-cols-2 md:gap-10 md:overflow-hidden"
            >
              <OrnamentChooser
                v-model:kind="working.kind"
                :class="mobileBoxTab !== 'choose' && 'max-md:hidden'"
                :color="working.color"
                :second-color="working.second_color"
                :allowed-kinds
                :doors="advent?.doors"
                :now
                @open-calendar="openCalendarFromBox"
              />
              <OrnamentCustomizer
                v-model:color="working.color"
                v-model:second-color="working.second_color"
                v-model:string-length="working.string_length"
                v-model:finish="working.finish"
                v-model:cord="working.cord"
                :class="mobileBoxTab !== 'customize' && 'max-md:hidden'"
                :kind="working.kind"
                :allowed-looks="mine.allowedLooks"
                :rewards
              />
            </div>
            <DialogFooter class="shrink-0 gap-2 border-t border-border pt-3">
              <Button variant="ghost" voice="sentence" @click="choosing = false">
                {{ $t('common.cancel') }}
              </Button>
              <Button
                variant="brand"
                :disabled="busy"
                data-slot="ornament-dialog-hang"
                @click="hangFromBox"
              >
                {{ mine.ornament ? $t('season.tree.rehang') : $t('season.tree.hang') }}
              </Button>
            </DialogFooter>
          </DialogContent>
        </Dialog>
      </template>
    </section>

    <!-- The advent calendar, a door a day. On wide screens (xl+) its house stands beside the tree instead (AdventLauncher). -->
    <section
      v-if="advent"
      :class="['border-t border-border/60 px-1 pt-2 xl:hidden', carrying && 'max-md:hidden']"
      data-slot="tree-advent"
    >
      <h2 class="u-eyebrow mb-1">
        {{ $t('season.calendar.title') }}
      </h2>
      <div class="flex items-center gap-2">
        <button
          type="button"
          :class="[
            'group relative w-16 shrink-0 transition-transform duration-300 ease-out hover:-translate-y-1 motion-reduce:transition-none',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
          ]"
          data-slot="advent-open-icon"
          @click="calendarOpen = true"
        >
          <span class="sr-only">{{ $t('season.calendar.open') }}</span>
          <AdventHouseIcon :today="todayWaiting" class="mx-auto w-14" />
        </button>
        <div class="flex min-w-0 flex-1 flex-col gap-1">
          <div>
            <p class="text-sm font-semibold" data-slot="advent-status">
              {{ adventStatusText }}
            </p>
            <p class="text-xs text-muted-foreground">
              {{ $t('season.calendar.opened_count', { count: String(openedDoorCount) }) }}
            </p>
          </div>
          <Button
            :variant="waitingDoorCount > 0 ? 'brand' : 'outline'"
            size="sm"
            class="w-full"
            data-slot="advent-open"
            @click="calendarOpen = true"
          >
            {{ $t('season.calendar.open') }}
          </Button>
        </div>
      </div>
    </section>
    <Dialog v-if="advent" v-model:open="calendarOpen">
      <DialogContent class="max-h-[94svh] overflow-y-auto sm:max-w-lg" data-slot="advent-dialog">
        <DialogHeader>
          <DialogTitle>{{ $t('season.calendar.title') }}</DialogTitle>
          <DialogDescription class="sr-only">
            {{ $t('season.calendar.intro') }}
          </DialogDescription>
        </DialogHeader>
        <AdventCalendar
          :doors="advent.doors"
          :today="advent.today"
          :now
          :open="openDoor"
          :can-hang="!locked && canMove"
          :error="calendarError ?? error"
          @choose="chooseFound"
        />
      </DialogContent>
    </Dialog>

    <section
      :class="[pane, 'md:min-h-0 md:flex-1 md:overflow-y-auto', carrying && 'max-md:hidden']"
      data-slot="tree-timeline"
    >
      <div class="mb-2 flex items-baseline justify-between gap-2">
        <h2 class="u-eyebrow">
          {{ $t('season.tree.timeline') }}
        </h2>
        <span class="text-xs text-muted-foreground" data-slot="tree-count">
          {{ $t('season.tree.count', { count: String(ornamentCount) }) }}
        </span>
      </div>
      <p v-if="timeline.length === 0" class="text-sm text-muted-foreground">
        {{ $t('season.tree.timeline_empty') }}
      </p>
      <TransitionGroup
        v-else
        tag="ol"
        name="season-timeline"
        class="-mx-2 flex flex-col divide-y divide-border"
      >
        <li
          v-for="ornament in timeline"
          :key="ornament.id"
          class="flex items-start"
          :data-fresh="fresh.has(ornament.id) || undefined"
        >
          <button
            type="button"
            :class="[
              'flex min-w-0 flex-1 gap-3 px-2 py-3 text-left transition-colors duration-700',
              'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
              fresh.has(ornament.id) ? 'bg-brand/5' : undefined,
            ]"
            @pointerenter="emit('inspect', ornament.id)"
            @pointerleave="emit('release', ornament.id)"
            @focus="emit('inspect', ornament.id)"
            @blur="emit('release', ornament.id)"
            @click="emit('focus', ornament.id)"
          >
            <OrnamentPreview
              :kind="ornament.kind"
              :color="ornament.color"
              :second-color="ornament.second_color"
              :finish="ornament.finish"
              class="mt-0.5 h-10 w-8 shrink-0"
            />
            <span class="flex min-w-0 flex-col gap-0.5">
              <span class="text-sm">
                <span class="font-semibold">{{ ornament.user.name }}</span>
                {{ ornamentText(ornament.kind, 'hung') }}
              </span>
              <span class="text-xs text-muted-foreground">
                <template v-if="ornament.tenant">{{ ornament.tenant }} · </template
                >{{ formatNearDate(ornament.hung_at) }}
              </span>
              <span v-if="ornament.greeting" class="mt-1 text-sm">„{{ ornament.greeting }}“</span>
              <span
                v-else-if="ornament.greeting_hidden && (canModerate || ornament.user.id === meId)"
                class="mt-1 text-xs text-muted-foreground italic"
                >{{ $t('season.tree.greeting_hidden') }}</span
              >
            </span>
          </button>
          <!-- Hearts: given right from the list, filled once you have. -->
          <HeartGiversHoverCard
            v-if="!locked && ornament.user.id !== meId"
            :ornament-id="ornament.id"
            :hearts="ornament.hearts"
            :load="loadHearts"
          >
            <Button
              variant="ghost"
              size="sm"
              voice="sentence"
              class="relative mt-2 mr-1 h-8 shrink-0 gap-1 px-2 text-xs pointer-coarse:min-h-11 pointer-coarse:min-w-11"
              :aria-pressed="hearted.has(ornament.id)"
              data-slot="timeline-heart"
              @click="emit('heart', ornament.id)"
            >
              <span class="sr-only">{{
                $t(hearted.has(ornament.id) ? 'season.tree.heart_remove' : 'season.tree.heart_add')
              }}</span>
              <Heart
                :class="[
                  'size-3.5',
                  hearted.has(ornament.id) ? 'fill-brand text-brand' : 'text-muted-foreground',
                ]"
                aria-hidden="true"
              />
              <span class="tabular-nums">{{ ornament.hearts }}</span>
            </Button>
          </HeartGiversHoverCard>
          <HeartGiversHoverCard
            v-else-if="ornament.hearts > 0"
            :ornament-id="ornament.id"
            :hearts="ornament.hearts"
            :load="loadHearts"
          >
            <span
              class="mt-3.5 mr-3 inline-flex shrink-0 items-center gap-1 text-xs text-muted-foreground"
            >
              <Heart
                :class="[
                  'size-3.5',
                  hearted.has(ornament.id) ? 'fill-brand text-brand' : undefined,
                ]"
                aria-hidden="true"
              />
              <span class="tabular-nums">{{ ornament.hearts }}</span>
            </span>
          </HeartGiversHoverCard>
        </li>
      </TransitionGroup>
    </section>

    <div
      v-if="!locked"
      :class="[
        'flex shrink-0 items-center justify-between gap-2 px-1 py-0.5 md:px-0',
        carrying && 'max-md:hidden',
      ]"
      data-slot="tree-turtle"
    >
      <div class="flex min-w-0 flex-1 items-center gap-1.5">
        <label :for="turtleControlId" class="flex min-w-0 cursor-pointer items-center gap-2 py-1">
          <img :src="TURTLE_FACE" alt="" class="h-4 w-7 shrink-0 object-contain" />
          <span class="truncate text-xs font-medium text-foreground/85">{{
            $t('season.tree.alias_toggle')
          }}</span>
        </label>
        <TooltipProvider :delay-duration="150">
          <Tooltip>
            <TooltipTrigger as-child>
              <button
                type="button"
                :class="[
                  'relative inline-flex size-6 shrink-0 items-center justify-center rounded-sm text-muted-foreground transition-colors',
                  'hover:bg-foreground/[0.07] hover:text-foreground pointer-coarse:after:absolute pointer-coarse:after:-inset-2.5',
                  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                ]"
                :aria-label="$t('season.tree.alias_hint')"
                data-slot="tree-turtle-hint"
              >
                <Info class="size-3.5" aria-hidden="true" />
              </button>
            </TooltipTrigger>
            <TooltipContent class="max-w-xs" data-slot="tree-turtle-tooltip">
              {{ $t('season.tree.alias_hint') }}
            </TooltipContent>
          </Tooltip>
        </TooltipProvider>
      </div>
      <Checkbox
        :id="turtleControlId"
        :model-value="asTurtle"
        size="md"
        class="border-foreground/25 bg-transparent"
        @update:model-value="emit('turtle', $event === true)"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Heart, Info, LocateFixed, MessageSquare } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, useId, useTemplateRef, watch } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { Avatar, AvatarFallback } from '@/Components/ui/avatar';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { formatTime } from '@/Utils/dateTime';

import AdventCalendar from '../calendar/AdventCalendar.vue';
import AdventHouseIcon from '../calendar/AdventHouseIcon.vue';
import type {
  AdventData,
  HeartGiver,
  OrnamentDraft,
  SeasonRewardsData,
  SeasonTreeMine,
  TreeOrnamentData,
} from '../live/types';
import type { TreeMember } from '../live/useSeasonTreeChannel';
import HeartGiversHoverCard from '../ornament/HeartGiversHoverCard.vue';
import { useOrnamentText } from '../ornament/ornamentText';
import type { OrnamentKind } from '../ornament/types';
import { BULB_SWATCHES, VUSA_BAUBLE } from '../ornament/types';
import OrnamentBox from './OrnamentBox.vue';
import OrnamentChooser from './OrnamentChooser.vue';
import OrnamentCustomizer from './OrnamentCustomizer.vue';
import OrnamentPreview from './OrnamentPreview.vue';

const { formatNearDate } = useDateFormatter();

const ornamentText = useOrnamentText();

const props = defineProps<{
  year: number;
  locked: boolean;
  backHref: string;
  ornamentCount: number;
  watchers: TreeMember[];
  /** Playing as the turtle: others see it, not you, carrying and touching ornaments. */
  asTurtle?: boolean;
  mine: SeasonTreeMine;
  allowedKinds: OrnamentKind[];
  carrying: boolean;
  busy: boolean;
  error: string | null;
  calendarError?: string | null;
  /** Every hanging, newest first. */
  timeline: TreeOrnamentData[];
  /** Just hung or moved, highlighted for a few seconds. */
  fresh: Set<string>;
  canModerate: boolean;
  rewards: SeasonRewardsData | null;
  /** This season's calendar; absent on an old tree. */
  advent: AdventData | null;
  now: number;
  openDoor: (day: number) => Promise<OrnamentKind | null>;
  /** Ornaments you have given a heart. */
  hearted: Set<string>;
  /** Who left an ornament's hearts, for the hover card on its count. */
  loadHearts?: (id: string) => Promise<HeartGiver[]>;
  meId: string;
}>();

const draft = defineModel<OrnamentDraft>('draft', { required: true });

/** Public file, bound so the bundler leaves the path alone. */
const TURTLE_FACE = '/logos/emblems/turtle-santa.svg';
const MAX_WATCHERS = 5;
const turtleControlId = useId();

/** Localise masked watchers to the viewer's own language and keep the turtle face attached. */
const shownWatchers = computed(() =>
  props.watchers.map((watcher) =>
    watcher.alias
      ? {
          ...watcher,
          name: $t('season.tree.alias_name'),
          profile_photo_path: watcher.profile_photo_path ?? TURTLE_FACE,
        }
      : watcher,
  ),
);
const visibleWatchers = computed(() => shownWatchers.value.slice(0, MAX_WATCHERS));
const hiddenWatcherCount = computed(() => Math.max(0, shownWatchers.value.length - MAX_WATCHERS));

const watcherGapClass = (index: number) => {
  if (index === 0) {
    return '';
  }
  const current = visibleWatchers.value[index];
  const previous = visibleWatchers.value[index - 1];
  if (current?.alias && previous?.alias) {
    return '-ml-3.5';
  }
  return '-ml-2 [&_[data-slot=avatar]]:ring-2 [&_[data-slot=avatar]]:ring-background [&_[data-slot=avatar]]:bg-background';
};

const emit = defineEmits<{
  start: [];
  cancel: [];
  focus: [id: string];
  /** "Rasti mano": just show where yours hangs. */
  find: [id: string];
  heart: [id: string];
  /** Pointing at a line in the history points at its ornament on the tree. */
  inspect: [id: string];
  release: [id: string];
  turtle: [on: boolean];
}>();

/** Frosted panes over the winter sky: still square and hairlined, but the forest shows through. */
const pane = [
  'border border-border/70 bg-card/55 p-5 backdrop-blur-md',
  'shadow-[0_10px_30px_-12px_rgb(0_0_0/0.18)] dark:bg-card/45 dark:shadow-[0_10px_30px_-12px_rgb(0_0_0/0.6)]',
].join(' ');

const choosing = ref(false);
const mobileBoxTab = ref<'choose' | 'customize'>('choose');
const calendarOpen = ref(false);

/** Today's door, while it is still shut. */
const todayWaiting = computed(() => {
  const door = props.advent?.doors.find((candidate) => candidate.day === props.advent?.today);
  return door && !door.opened && !door.empty ? door.day : null;
});

const openedDoorCount = computed(
  () => (props.advent?.doors ?? []).filter((door) => door.opened).length,
);
const playableDoorCount = computed(
  () => (props.advent?.doors ?? []).filter((door) => !door.empty).length,
);
const waitingDoorCount = computed(
  () =>
    (props.advent?.doors ?? []).filter(
      (door) => !door.opened && !door.empty && Date.parse(door.opensAt) <= props.now,
    ).length,
);

const adventStatusText = computed(() => {
  if (todayWaiting.value) {
    return $t('season.calendar.today_hint', { day: String(todayWaiting.value) });
  }
  if (waitingDoorCount.value > 0) {
    return $t('season.calendar.waiting_hint', { count: String(waitingDoorCount.value) });
  }
  if (playableDoorCount.value > 0 && openedDoorCount.value >= playableDoorCount.value) {
    return $t('season.calendar.all_done');
  }
  return $t('season.calendar.all_open');
});

const isFuture = (iso: string) => Date.parse(iso) > props.now;

/** Before the first hang, inside the adjust window, or once the cooldown is over. */
const canMove = computed(() => {
  if (!props.mine.ornament) {
    return true;
  }
  if (props.mine.adjustUntil && isFuture(props.mine.adjustUntil)) {
    return true;
  }
  return !(props.mine.rehangAt && isFuture(props.mine.rehangAt));
});

/** The dialog works on a copy, so closing it without hanging changes nothing. */
const working = ref<OrnamentDraft>({ ...draft.value });

/** The box glows like the advent house until it has been opened once, so it reads as something to press. */
const boxOpened = ref(false);

const openBox = () => {
  boxOpened.value = true;
  mobileBoxTab.value = 'choose';
  working.value = { ...draft.value };
  choosing.value = true;
};

/** A found ornament goes straight into the box's dialog, ready to dress and hang. */
const chooseFound = (kind: OrnamentKind) => {
  calendarOpen.value = false;
  mobileBoxTab.value = 'customize';
  working.value = { ...draft.value, kind };
  choosing.value = true;
};

const openCalendarFromBox = () => {
  choosing.value = false;
  calendarOpen.value = true;
};

const openCalendar = () => {
  calendarOpen.value = true;
};

defineExpose({ openCalendar });

const yours = useTemplateRef<HTMLElement>('yours');

/** Hiding the rest reset the phone's scroll, so bring the selection back into view. */
const cancelHanging = async () => {
  emit('cancel');
  await nextTick();
  yours.value?.scrollIntoView?.({ block: 'nearest' });
};

const hangFromBox = () => {
  Object.assign(draft.value, working.value);
  choosing.value = false;
  emit('start');
};

// Switching to a bauble needs a colour it can have; the other kinds ignore it.
watch(
  () => working.value.kind,
  (kind) => {
    if (kind === 'bulb' && !working.value.color) {
      working.value.color = BULB_SWATCHES[0];
    }
    if (kind === 'bulb-vusa' && !VUSA_BAUBLE.some((way) => way.glass === working.value.color)) {
      working.value.color = VUSA_BAUBLE[0].glass;
      working.value.second_color = null;
    }
  },
);

watch(
  () => props.locked,
  (isLocked) => {
    if (isLocked) {
      choosing.value = false;
    }
  },
);
</script>

<style scoped>
.ornament-box-glow {
  animation: ornament-box-glow 2.4s ease-in-out infinite;
}

@keyframes ornament-box-glow {
  0%,
  100% {
    filter: drop-shadow(0 0 2px color-mix(in oklch, var(--season-light-glow) 40%, transparent));
  }
  50% {
    filter: drop-shadow(0 0 8px color-mix(in oklch, var(--season-light-glow) 60%, transparent));
  }
}

@media (prefers-reduced-motion: reduce) {
  .ornament-box-glow {
    animation: none;
    filter: drop-shadow(0 0 6px color-mix(in oklch, var(--season-light-glow) 50%, transparent));
  }
}

:global(html.reduce-motion) .ornament-box-glow {
  animation: none;
  filter: drop-shadow(0 0 6px color-mix(in oklch, var(--season-light-glow) 50%, transparent));
}

/* New entries slide in at the top of the timeline; nothing moves under reduced motion. */
.season-timeline-enter-active,
.season-timeline-move {
  transition:
    transform 0.4s ease,
    opacity 0.4s ease;
}

.season-timeline-enter-from {
  opacity: 0;
  transform: translateY(-8px);
}

@media (prefers-reduced-motion: reduce) {
  .season-timeline-enter-active,
  .season-timeline-move {
    transition: none;
  }
}

:global(html.reduce-motion) .season-timeline-enter-active,
:global(html.reduce-motion) .season-timeline-move {
  transition: none;
}
</style>
