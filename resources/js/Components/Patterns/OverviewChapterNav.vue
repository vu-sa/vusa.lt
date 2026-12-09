<template>
  <!-- A direct child of the page column, so it stays stuck for the whole page. -->
  <nav
    ref="root"
    :aria-label="label"
    :class="[
      STICKY_UNDER_CHROME_CLASS,
      // Translucent, so a tinted or seasonal page shows through instead of a solid stripe.
      'bg-background/70 backdrop-blur-md',
      // In the page it is a rounded band on the background; stuck, it spans the column with a hairline under it.
      stuck ? '-mx-4 px-4 shadow-[inset_0_-1px_var(--border)] sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8' : 'rounded-md max-md:px-2',
    ]"
    :data-stuck="stuck || undefined"
    data-slot="overview-chapter-nav"
  >
    <div class="flex min-h-12 items-center gap-3 pointer-coarse:min-h-14">
      <ul class="hidden min-w-0 overflow-x-auto [scrollbar-width:none] md:flex [&::-webkit-scrollbar]:hidden">
        <li v-for="chapter in chapters" :key="chapter.id">
          <a
            :href="`#${chapter.id}`"
            :aria-current="chapter.id === active ? 'location' : undefined"
            :data-chapter-link="chapter.id"
            :class="[
              'inline-flex h-12 shrink-0 items-center gap-2 border-b-2 px-3 pointer-coarse:h-14',
              'text-xs font-semibold uppercase tracking-wide whitespace-nowrap',
              'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
              chapter.id === active ? 'border-brand text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground',
            ]"
            @click.prevent="go(chapter.id)"
          >
            <component :is="chapter.icon" v-if="chapter.icon" class="size-4 shrink-0" aria-hidden="true" />
            {{ chapter.label }}
          </a>
        </li>
      </ul>

      <label :for="selectId" class="sr-only">{{ label }}</label>
      <NativeSelect
        :id="selectId"
        class="min-w-0 flex-1 md:hidden"
        size="sm"
        :model-value="active ?? undefined"
        :options="chapters.map(chapter => ({ value: chapter.id, label: chapter.label }))"
        @update:model-value="value => value != null && go(String(value))"
      />

      <div v-if="$slots.end" class="flex min-w-0 shrink-0 items-center gap-3 md:ml-auto md:shrink">
        <slot name="end" :stuck />
      </div>
    </div>

    <slot name="below" :stuck />
  </nav>
</template>

<script setup lang="ts">
import { useEventListener } from '@vueuse/core';
import { computed, nextTick, onMounted, ref, useId, watch, type Component } from 'vue';

import { NativeSelect } from '@/Components/ui/native-select';

import { STICKY_UNDER_CHROME_CLASS } from './sectionSpacing';

export interface OverviewChapter {
  /** The id of the element the chapter starts at, and its #hash. */
  id: string;
  label: string;
  icon?: Component;
}

/** Jump links for a long overview that stick under the chrome and follow the reader's scroll. */
const props = defineProps<{
  chapters: OverviewChapter[];
  /** Names the navigation for assistive tech. */
  label: string;
}>();

defineSlots<{
  /** Beside the links, e.g. a summary of the filters scrolled out of view; `stuck` says whether they are. */
  end?: (props: { stuck: boolean }) => unknown;
  /** Under the links while the band is stuck, e.g. the filters reopened. */
  below?: (props: { stuck: boolean }) => unknown;
}>();

const emit = defineEmits<{
  /** The band started or stopped sticking, e.g. to fold away what `below` reopened. */
  stuck: [stuck: boolean];
}>();

const root = ref<HTMLElement | null>(null);
const selectId = useId();
const spied = ref<string | null>(null);
const stuck = ref(false);
const active = computed(() => spied.value ?? props.chapters[0]?.id ?? null);

/** Room left between the band and a chapter's heading after a jump. */
const GAP = 24;

const scroller = computed<HTMLElement | null>(() => root.value?.closest<HTMLElement>('[data-slot="admin-scroll-area"]')
  ?? (typeof document === 'undefined' ? null : (document.scrollingElement ?? document.documentElement) as HTMLElement));

const isDocumentScroller = (area: HTMLElement | null): boolean => area === document.scrollingElement || area === document.documentElement;

function chromeBottom(area: HTMLElement): number {
  const top = isDocumentScroller(area) ? 0 : area.getBoundingClientRect().top;
  return top + (Number.parseFloat(getComputedStyle(area).getPropertyValue('--shell-chrome-height')) || 0);
}

const bandBottom = (): number => root.value?.getBoundingClientRect().bottom ?? 0;

function update(): void {
  const area = scroller.value;
  if (!area || !root.value) {
    return;
  }
  stuck.value = area.scrollTop > 0 && root.value.getBoundingClientRect().top <= chromeBottom(area) + 1;

  if (props.chapters.length === 0) {
    return;
  }
  if (area.scrollTop > 0 && area.scrollTop + area.clientHeight >= area.scrollHeight - 2) {
    spied.value = props.chapters.at(-1)?.id ?? null;
    return;
  }
  const threshold = bandBottom() + GAP + 1;
  const passed = props.chapters.filter(chapter => (document.getElementById(chapter.id)?.getBoundingClientRect().top ?? Infinity) <= threshold);
  spied.value = passed.at(-1)?.id ?? null;
}

/** Repeats the jump while the band is still moving towards where it sticks, so the chapter lands under it. */
function scrollTo(id: string): boolean {
  const area = scroller.value;
  const target = document.getElementById(id);
  if (!area || !target) {
    return false;
  }
  for (let attempt = 0; attempt < 3; attempt++) {
    const before = area.scrollTop;
    area.scrollTop += target.getBoundingClientRect().top - bandBottom() - GAP;
    if (Math.abs(area.scrollTop - before) < 1) {
      break;
    }
  }
  return true;
}

function go(id: string): void {
  if (!scrollTo(id)) {
    return;
  }
  spied.value = id;
  history.replaceState(history.state, '', `#${id}`);
}

useEventListener(() => (isDocumentScroller(scroller.value) ? window : scroller.value), 'scroll', update, { passive: true });
useEventListener(typeof window === 'undefined' ? null : window, 'resize', update, { passive: true });
watch(stuck, value => emit('stuck', value));

/** A shared link opens at its chapter once the chapter has rendered (statistics arrive deferred). */
let pendingHash = typeof window === 'undefined' ? '' : decodeURIComponent(window.location.hash.slice(1));

watch(() => props.chapters.map(chapter => chapter.id).join(','), async () => {
  await nextTick();
  if (pendingHash && props.chapters.some(chapter => chapter.id === pendingHash) && document.getElementById(pendingHash)) {
    go(pendingHash);
    pendingHash = '';
  }
  update();
}, { immediate: true });

onMounted(update);

defineExpose({ go });
</script>
