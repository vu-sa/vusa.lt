<template>
  <details v-if="disclosure" :class="PANEL_CLASS" data-slot="wiki-contents">
    <summary
      class="flex min-h-11 cursor-pointer items-center gap-2 px-4 py-2 text-sm font-semibold focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
    >
      <List class="size-4 text-muted-foreground" aria-hidden="true" />{{
        $t('learning.wiki.contents')
      }}
    </summary>
    <ul class="border-t border-border/60 py-1">
      <li v-for="heading in headings" :key="heading.id">
        <a
          :href="`#${heading.id}`"
          :class="[
            'flex min-h-11 items-center px-4 text-sm',
            heading.level === 3 && 'pl-8 text-muted-foreground',
          ]"
          >{{ heading.title }}</a
        >
      </li>
    </ul>
  </details>
  <nav
    v-else
    ref="nav"
    class="space-y-2"
    :aria-label="$t('learning.wiki.contents')"
    data-slot="wiki-contents"
  >
    <p class="text-2xs font-semibold tracking-widest text-muted-foreground uppercase">
      {{ $t('learning.wiki.contents') }}
    </p>
    <ul class="border-l border-border">
      <li v-for="heading in headings" :key="heading.id">
        <a
          :href="`#${heading.id}`"
          :aria-current="heading.id === activeId ? 'location' : undefined"
          :class="[
            '-ml-px block border-l-2 py-1 text-sm leading-snug transition-colors',
            heading.level === 3 ? 'pl-6' : 'pl-3',
            heading.id === activeId
              ? 'border-brand-fill font-semibold text-foreground'
              : 'border-transparent text-muted-foreground hover:text-foreground',
          ]"
          >{{ heading.title }}</a
        >
      </li>
    </ul>
  </nav>
</template>

<script setup lang="ts">
import { List } from '@lucide/vue';
import { useEventListener, useThrottleFn } from '@vueuse/core';
import { onMounted, ref, shallowRef, watch } from 'vue';

import { PANEL_CLASS } from '@/Components/Patterns/panel';

import type { ArticleHeading } from './articleHeadings';

const props = defineProps<{
  headings: ArticleHeading[];
  /** A closed disclosure above the text, for phones. */
  disclosure?: boolean;
}>();

/** How far below the top edge a heading counts as reached; past the shell bars. */
const READING_LINE = 160;
const nav = ref<HTMLElement | null>(null);
const scrollArea = shallowRef<HTMLElement | null>(null);
const activeId = ref<string | null>(null);

function update(): void {
  const top = scrollArea.value?.getBoundingClientRect().top ?? 0;
  const reached = props.headings.filter((heading) => {
    const element = document.getElementById(heading.id);
    return element && element.getBoundingClientRect().top - top <= READING_LINE;
  });
  activeId.value = (reached.at(-1) ?? props.headings[0])?.id ?? null;
}

onMounted(() => {
  scrollArea.value = nav.value?.closest<HTMLElement>('[data-slot="admin-scroll-area"]') ?? null;
  update();
});
useEventListener(scrollArea, 'scroll', useThrottleFn(update, 100, true), { passive: true });
watch(() => props.headings, update, { flush: 'post' });
</script>
