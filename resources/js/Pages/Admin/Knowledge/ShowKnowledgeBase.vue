<template>
  <OverviewPage :title="$t('learning.pages.knowledge')" :lead="$t('learning.wiki.lead')">
    <div class="max-w-3xl space-y-3">
      <WikiSearchField
        v-model="query"
        :label="$t('learning.wiki.search_label')"
        :placeholder="$t('learning.wiki.search_placeholder')"
      />
      <p v-if="query.trim()" class="text-sm text-muted-foreground" aria-live="polite">
        {{
          results.length
            ? transChoice('learning.wiki.results', results.length, {
                count: String(results.length),
              })
            : $t('learning.wiki.no_results', { query: query.trim() })
        }}
      </p>
    </div>

    <section
      v-if="query.trim()"
      :aria-label="$t('learning.wiki.search_label')"
      data-slot="wiki-results"
      class="max-w-3xl"
    >
      <WikiPageList :pages="results" :section-of />
    </section>

    <template v-else>
      <Link
        v-if="reading.total"
        :href="`${route('learningPath.show')}#reading`"
        :class="[PANEL_CLASS, ROW_LINK_CLASS, 'max-w-3xl items-center! hover:bg-foreground/[0.05]']"
        data-slot="wiki-reading"
      >
        <component
          :is="reading.done === reading.total ? CheckCheck : BookOpenCheck"
          class="size-5 shrink-0 text-muted-foreground"
          aria-hidden="true"
        />
        <span class="font-semibold text-foreground">{{ $t('learning.path.reading') }}</span>
        <span class="ml-auto text-sm text-muted-foreground tabular-nums"
          >{{ reading.done }}/{{ reading.total }}</span
        >
        <ArrowRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
      </Link>

      <div class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_18rem] lg:gap-x-14">
        <section
          aria-labelledby="wiki-sections"
          class="min-w-0 space-y-6"
          data-slot="wiki-sections"
        >
          <h2
            id="wiki-sections"
            class="text-2xs font-semibold tracking-widest text-muted-foreground uppercase"
          >
            {{ $t('learning.wiki.sections') }}
          </h2>
          <div class="grid gap-x-10 gap-y-10 md:grid-cols-2">
            <section
              v-for="section in portals"
              :id="`section-${section.id}`"
              :key="section.id"
              class="min-w-0 scroll-mt-24"
              :aria-labelledby="`portal-${section.id}`"
            >
              <h3
                :id="`portal-${section.id}`"
                class="border-t-2 border-foreground pt-3 text-lg leading-tight font-semibold text-foreground"
              >
                <Link
                  v-if="section.id !== 'other'"
                  :href="route('knowledgeSections.show', section.id)"
                  class="underline decoration-transparent underline-offset-4 hover:decoration-foreground"
                >
                  {{ section.title }}
                </Link>
                <template v-else>
                  {{ section.title }}
                </template>
              </h3>
              <p v-if="section.description" class="mt-1 text-sm text-muted-foreground">
                {{ section.description }}
              </p>
              <WikiPageList :pages="visiblePages(section)" dense :done-ids="done" class="mt-3" />
              <Button
                v-if="section.pages.length > SECTION_PREVIEW && !expanded.has(section.id)"
                variant="ghost"
                voice="sentence"
                size="sm"
                class="mt-1 -ml-3"
                @click="expand(section.id)"
              >
                {{ $t('learning.wiki.section_more', { count: String(section.pages.length) }) }}
              </Button>
            </section>
          </div>
          <EmptyState
            v-if="!portals.length"
            :title="$t('learning_library.knowledge.empty_title')"
            :description="$t('learning_library.knowledge.empty_description')"
          />
        </section>

        <aside class="space-y-10" data-slot="wiki-aside">
          <section v-if="recent.length" aria-labelledby="wiki-recent" class="space-y-3">
            <h2
              id="wiki-recent"
              class="text-2xs font-semibold tracking-widest text-muted-foreground uppercase"
            >
              {{ $t('learning.wiki.recent') }}
            </h2>
            <WikiPageList :pages="recent" dense :done-ids="done" />
          </section>
          <nav v-if="letters.length" aria-labelledby="wiki-letters" class="space-y-3">
            <h2
              id="wiki-letters"
              class="text-2xs font-semibold tracking-widest text-muted-foreground uppercase"
            >
              {{ $t('learning.pages.alphabet') }}
            </h2>
            <ul class="flex flex-wrap gap-1">
              <li v-for="letter in letters" :key="letter">
                <Link
                  :href="`${route('knowledgeItems.alphabet')}#${letterAnchor(letter)}`"
                  :class="letterChipClass"
                >
                  {{ letter }}
                </Link>
              </li>
            </ul>
          </nav>
        </aside>
      </div>
    </template>
  </OverviewPage>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, BookOpenCheck, CheckCheck } from '@lucide/vue';
import { trans as $t, transChoice } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { EmptyState } from '@/Components/Patterns';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import {
  groupByLetter,
  letterAnchor,
  letterChipClass,
} from '@/Features/Admin/Knowledge/wikiAlphabet';
import WikiPageList from '@/Features/Admin/Knowledge/WikiPageList.vue';
import WikiSearchField from '@/Features/Admin/Knowledge/WikiSearchField.vue';
import { searchWiki } from '@/Search/admin/wikiSearch';
import { KnowledgeItemKind } from '@/Types/enums';
import type { WikiIndexEntry, WikiPageSummary, WikiSection } from '@/Types/learning';

const props = defineProps<{
  /** How much of the assigned reading is done; the list itself is on Mokymosi kelias. */
  reading: { done: number; total: number };
  index: WikiIndexEntry[];
  sections: WikiSection[];
  doneIds?: string[];
}>();
const done = computed(() => new Set(props.doneIds ?? []));

const SECTION_PREVIEW = 5;

const query = ref('');
const results = computed(() => searchWiki(props.index, query.value));
const sectionTitles = computed(
  () => new Map(props.sections.map((section) => [section.id, section.title])),
);
const sectionOf = (summary: WikiPageSummary) => {
  const entry = props.index.find((candidate) => candidate.id === summary.id);
  const section = entry?.sectionId ? (sectionTitles.value.get(entry.sectionId) ?? null) : null;
  return summary.kind === KnowledgeItemKind.Material
    ? [$t('learning.kinds.material'), section].filter(Boolean).join(' · ')
    : section;
};
const { formatDate } = useDateFormatter();
const terms = computed(() => props.index.filter((entry) => entry.kind === KnowledgeItemKind.Term));

const expanded = ref<Set<string>>(new Set());
const portals = computed(() =>
  [
    ...props.sections.map((section) => ({
      ...section,
      pages: props.index
        .filter((entry) => entry.sectionId === section.id)
        .sort((a, b) => a.order - b.order || a.id.localeCompare(b.id)),
    })),
    {
      id: 'other',
      title: $t('learning.wiki.unsorted'),
      description: '',
      pages: props.index.filter((entry) => !entry.sectionId),
    },
  ].filter((section) => section.pages.length),
);
const visiblePages = (section: { id: string; pages: WikiIndexEntry[] }) =>
  expanded.value.has(section.id) ? section.pages : section.pages.slice(0, SECTION_PREVIEW);
function expand(id: string): void {
  expanded.value = new Set([...expanded.value, id]);
}

const recent = computed(() =>
  [...props.index]
    .filter((entry) => entry.updatedAt)
    .sort((a, b) => (b.updatedAt ?? '').localeCompare(a.updatedAt ?? ''))
    .slice(0, 5),
);
const letters = computed(() => groupByLetter(terms.value).map((group) => group.letter));
</script>
