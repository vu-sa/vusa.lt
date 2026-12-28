<template>
  <OverviewPage
    :title="item.title"
    class="gap-8! lg:gap-10! sm:[&>[data-slot=overview-title-band]]:items-start"
  >
    <template #heading>
      <div
        :class="['grid gap-y-3', canTrack && 'grid-cols-[2.75rem_minmax(0,1fr)] gap-x-3']"
        data-slot="step-heading"
      >
        <p
          :class="['text-xs u-caps text-brand', canTrack && 'col-start-2']"
          data-slot="step-eyebrow"
        >
          {{ $t(`learning.kinds.${item.kind}`) }}
        </p>
        <LearningCompletionControl
          v-if="canTrack"
          v-model="checked"
          :step="viewerItem"
          :disabled="saving"
          class="mt-1.5 sm:mt-2.5"
        />
        <div class="min-w-0">
          <h1 class="text-3xl leading-tight font-semibold text-balance text-foreground sm:text-4xl">
            {{ item.title }}
            <!-- Inline and middle-aligned: on the baseline, the box hung below the title's letters. -->
            <abbr
              v-if="item.abbreviation"
              :title="item.title"
              class="ml-3 inline-block border border-border px-2 py-0.5 align-middle text-base leading-tight font-semibold tracking-wide no-underline sm:text-lg"
              data-testid="article-abbreviation"
              >{{ item.abbreviation }}</abbr
            >
          </h1>
          <p
            v-if="inPath || item.section"
            class="mt-2 flex flex-wrap items-center gap-x-2 text-sm text-muted-foreground"
            data-slot="step-meta"
          >
            <span
              v-if="inPath"
              :class="
                item.importance === 'essential'
                  ? 'font-semibold text-brand'
                  : 'font-semibold text-foreground'
              "
              >{{ $t(`learning.importance.${item.importance}`) }}</span
            >
            <template v-if="item.section">
              <span v-if="inPath" aria-hidden="true">·</span>
              <Link
                :href="route('knowledgeSections.show', item.section.id)"
                class="underline decoration-transparent underline-offset-4 hover:text-foreground hover:decoration-foreground"
              >
                {{ item.section.title }}
              </Link>
            </template>
          </p>
          <p v-if="failed" role="alert" class="mt-2 text-sm text-destructive">
            {{ $t('learning.path.save_failed') }}
          </p>
        </div>
      </div>
    </template>
    <template v-if="sourceHref || actions.length" #actions>
      <div class="flex flex-wrap items-center gap-2" data-slot="step-actions">
        <LearningStepAction v-if="sourceHref" :step="viewerItem" />
        <RecordActionMenu :actions trigger-size="compact" @select="onAction" />
      </div>
    </template>

    <!-- `auto 1fr` rows: the sticky aside spans both, and with two auto rows its extra height was
         shared between them, so opening a thread shrank the first row and lifted Įžvalgos. -->
    <div
      :class="[
        'grid gap-10 lg:grid-cols-[minmax(0,1fr)_17rem] lg:grid-rows-[auto_1fr] lg:gap-x-14',
        canTrack && 'sm:pl-14',
      ]"
      data-slot="step-body"
    >
      <article class="max-w-prose min-w-0 space-y-8 lg:col-start-1 lg:row-start-1">
        <WikiContents v-if="hasContents" :headings disclosure class="lg:hidden" />
        <WikiProse v-if="articleHtml" :html="articleHtml" :pages="linkedPages" />
        <section
          v-if="placements.length"
          aria-labelledby="article-structure"
          class="space-y-6"
          data-slot="article-structure"
        >
          <h2 id="article-structure" class="text-xl leading-tight font-semibold text-foreground">
            {{ $t('learning.wiki.structure') }}
          </h2>
          <figure
            v-for="place in placements"
            :key="place.graph"
            class="space-y-2"
            :data-graph="place.graph"
          >
            <figcaption class="text-sm font-semibold text-muted-foreground">
              {{ place.title[locale] }}
            </figcaption>
            <FlowGraph :graph-key="place.graph" :highlight="place.node" :articles="place.links" />
          </figure>
        </section>
        <section
          v-if="materials.length"
          aria-labelledby="article-materials"
          class="space-y-3"
          data-slot="article-materials"
        >
          <h2 id="article-materials" class="text-xl leading-tight font-semibold text-foreground">
            {{ $t('learning.wiki.materials_about') }}
          </h2>
          <WikiMaterialList :materials :done-ids="done" />
        </section>
      </article>

      <aside
        class="space-y-6 border-t border-border pt-6 lg:sticky lg:top-[calc(var(--shell-chrome-height,0px)+1.5rem)] lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:self-start lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8"
        aria-labelledby="step-about-title"
        data-slot="step-about"
      >
        <h2 id="step-about-title" class="sr-only">
          {{ $t('learning.path.about_item') }}
        </h2>
        <WikiContents v-if="hasContents" :key="item.id" :headings class="hidden lg:block" />
        <div v-if="sourceLabel && thumbnailUrl" class="space-y-2" data-slot="source-preview">
          <p class="text-2xs font-semibold tracking-widest text-muted-foreground uppercase">
            {{ $t('learning.path.source') }}
          </p>
          <component
            :is="sourceHref ? 'a' : 'div'"
            v-bind="
              sourceHref ? { href: sourceHref, target: '_blank', rel: 'noopener noreferrer' } : {}
            "
            class="group block"
          >
            <span
              :class="[
                'block aspect-3/4 w-24 shrink-0 overflow-hidden border border-border bg-muted transition-colors sm:w-28 lg:w-full',
                sourceHref && 'group-hover:border-brand group-focus-visible:border-brand',
              ]"
            >
              <img
                :src="thumbnailUrl"
                alt=""
                loading="lazy"
                decoding="async"
                class="size-full object-cover object-top"
                @error="thumbnailFailed = true"
              />
            </span>
            <span class="mt-2.5 block min-w-0 space-y-1">
              <span
                :class="[
                  'block text-sm leading-snug font-semibold text-foreground',
                  sourceHref && 'group-hover:text-brand',
                ]"
              >
                <span
                  :class="
                    sourceHref &&
                    'underline decoration-border underline-offset-4 group-hover:decoration-brand'
                  "
                  >{{ sourceLabel }}</span
                >
                <ArrowUpRight
                  v-if="sourceHref"
                  class="ml-1 inline size-3.5 align-[-1px]"
                  aria-hidden="true"
                />
              </span>
              <span v-if="item.source?.private" class="block text-xs text-muted-foreground">{{
                $t('learning.path.document_platform_only')
              }}</span>
            </span>
          </component>
        </div>
        <div v-else-if="sourceLabel" class="space-y-1">
          <p class="text-2xs font-semibold tracking-widest text-muted-foreground uppercase">
            {{ $t('learning.path.source') }}
          </p>
          <a
            v-if="sourceHref"
            :href="sourceHref"
            target="_blank"
            rel="noopener noreferrer"
            class="group inline-flex items-start gap-1.5 text-sm leading-snug font-semibold text-foreground hover:text-brand"
          >
            <span
              class="underline decoration-border underline-offset-4 group-hover:decoration-brand"
              >{{ sourceLabel }}</span
            >
            <ArrowUpRight class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
          </a>
          <p v-else class="text-sm leading-snug font-semibold">
            {{ sourceLabel }}
          </p>
          <p v-if="item.source?.private" class="text-xs text-muted-foreground">
            {{ $t('learning.path.document_platform_only') }}
          </p>
          <p
            v-else-if="item.source?.type === 'document' && !sourceHref"
            class="text-xs text-muted-foreground"
          >
            {{ $t('learning.path.document_private') }}
          </p>
        </div>

        <div v-if="subjects.length || canUpdate" class="space-y-2" data-slot="article-subjects">
          <div class="flex items-center justify-between gap-2">
            <p class="text-2xs font-semibold tracking-widest text-muted-foreground uppercase">
              {{ $t('learning.wiki.subjects') }}
            </p>
            <Button
              v-if="canUpdate"
              type="button"
              variant="ghost"
              voice="sentence"
              size="sm"
              class="-my-1"
              data-testid="edit-subjects"
              @click="subjectsOpen = true"
            >
              {{ $t('learning.wiki.subjects_edit') }}
            </Button>
          </div>
          <ul v-if="subjects.length" class="space-y-1.5">
            <li
              v-for="subject in subjects"
              :key="`${subject.type}:${subject.id}`"
              class="text-sm leading-snug"
            >
              <component
                :is="subject.url ? Link : 'span'"
                :href="subject.url ?? undefined"
                :class="[
                  'font-semibold text-foreground',
                  subject.url &&
                    'underline decoration-border underline-offset-4 hover:decoration-foreground',
                ]"
              >
                {{ subject.title }}
              </component>
              <span class="block text-xs text-muted-foreground">{{
                $t(`learning.wiki.subject_types.${subject.type}`)
              }}</span>
            </li>
          </ul>
          <p v-else class="text-xs text-muted-foreground">
            {{ $t('learning.wiki.subjects_empty') }}
          </p>
        </div>

        <section
          v-if="related.length"
          aria-labelledby="article-related"
          class="space-y-2"
          data-slot="article-related"
        >
          <h2
            id="article-related"
            class="text-2xs font-semibold tracking-widest text-muted-foreground uppercase"
          >
            {{ $t('learning.wiki.related') }}
          </h2>
          <WikiLinkPreview :pages="relatedPages">
            <WikiPageList :pages="related" :done-ids="done" dense preview class="text-sm" />
          </WikiLinkPreview>
        </section>

        <p v-if="lastChange" class="text-xs text-muted-foreground" data-slot="article-last-change">
          {{
            lastChange.name
              ? $t('learning.wiki.changed_by', {
                  name: lastChange.name,
                  date: formatDate(lastChange.date),
                })
              : $t('learning.wiki.changed_on', { date: formatDate(lastChange.date) })
          }}
        </p>
      </aside>

      <div
        id="insights"
        data-slot="record-activity"
        class="min-w-0 scroll-mt-24 self-start lg:col-start-1 lg:row-start-2"
      >
        <DiscussionPanel
          v-if="showComments"
          :key="item.id"
          commentable-type="knowledgeItem"
          :commentable-id="item.id"
          :title="$t('learning.path.insights')"
          :initial-count="item.insightsCount"
          @cancel-empty="hideComments"
        />
        <FillActionButton v-else :label="entityText('add', 'comment')" @click="revealComments" />
      </div>
    </div>

    <WikiSubjectsSheet
      v-if="canUpdate"
      v-model:open="subjectsOpen"
      :item-id="item.id"
      :subjects
      :institution-types="subjectOptions.institutionTypes"
      :duty-types="subjectOptions.dutyTypes"
      :terms="subjectOptions.terms"
      :kind="item.kind"
    />
    <ActivityLogSheet
      v-if="canUpdate"
      :key="item.id"
      v-model:open="historyOpen"
      subject-type="knowledgeItem"
      :subject-id="item.id"
      hide-trigger
    />
  </OverviewPage>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, History, Pencil } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, ref, toRef, watch } from 'vue';

import ActivityLogSheet from '@/Components/ActivityLog/ActivityLogSheet.vue';
import DiscussionPanel from '@/Components/Discussions/DiscussionPanel.vue';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { RecordActionMenu } from '@/Components/Patterns';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import FlowGraph from '@/Components/StructureGraph/FlowGraph.vue';
import { findGraph } from '@/Components/StructureGraph/registry';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { enterKnowledgeRecord } from '@/Composables/useRecordTrail';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import { articleHeadings } from '@/Features/Admin/Knowledge/articleHeadings';
import WikiContents from '@/Features/Admin/Knowledge/WikiContents.vue';
import WikiLinkPreview from '@/Features/Admin/Knowledge/WikiLinkPreview.vue';
import WikiMaterialList from '@/Features/Admin/Knowledge/WikiMaterialList.vue';
import WikiPageList from '@/Features/Admin/Knowledge/WikiPageList.vue';
import WikiProse from '@/Features/Admin/Knowledge/WikiProse.vue';
import WikiSubjectsSheet from '@/Features/Admin/Knowledge/WikiSubjectsSheet.vue';
import { useStepProgress } from '@/Features/Admin/Learning/composables/useStepProgress';
import LearningCompletionControl from '@/Features/Admin/Learning/LearningCompletionControl.vue';
import LearningStepAction from '@/Features/Admin/Learning/LearningStepAction.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type {
  KnowledgeItemData,
  LearningTypeOption,
  WikiMaterial,
  WikiPageSummary,
  WikiStructurePlacement,
  WikiSubject,
} from '@/Types/learning';
import { entityText } from '@/Utils/entityText';
import { safeHref } from '@/Utils/safeHref';
import { stripHtmlTags } from '@/Utils/String';

const props = withDefaults(
  defineProps<{
    item: KnowledgeItemData;
    commentsCount?: number;
    inPath: boolean;
    /** Any active article can be ticked as learned, on your path or not. */
    canTrack?: boolean;
    canUpdate: boolean;
    /** Who last changed the article; no name for changes older than the log. */
    lastChange?: { name: string | null; date: string } | null;
    linkedPages?: Record<string, WikiPageSummary>;
    related?: WikiPageSummary[];
    doneIds?: string[];
    subjects?: WikiSubject[];
    /** Material about this term, the viewer's own units first. */
    materials?: WikiMaterial[];
    /** The structure graphs this article sits in. */
    structures?: WikiStructurePlacement[];
    subjectOptions?: {
      institutionTypes: LearningTypeOption[];
      dutyTypes: LearningTypeOption[];
      terms: { id: string; title: string }[];
    };
  }>(),
  {
    linkedPages: () => ({}),
    related: () => [],
    subjects: () => [],
    materials: () => [],
    structures: () => [],
    subjectOptions: () => ({ institutionTypes: [], dutyTypes: [], terms: [] }),
  },
);

const { showComments, revealComments, hideComments } = useRevealedComments(
  () => props.commentsCount ?? props.item.insightsCount,
);
watch(() => props.item.id, hideComments);

const readonly = computed(() => !props.canTrack);
const locale = computed(() => (getActiveLanguage() === 'en' ? 'en' : 'lt'));
const placements = computed(() =>
  props.structures.flatMap((place) => {
    const graph = findGraph(place.graph);
    return graph ? [{ ...place, title: graph.title }] : [];
  }),
);
const done = computed(() => new Set(props.doneIds ?? []));
const relatedPages = computed(() =>
  Object.fromEntries(props.related.map((page) => [page.id, page])),
);
const { checked, saving, failed } = useStepProgress(toRef(props, 'item'), readonly);
const subjectsOpen = ref(false);
const historyOpen = ref(false);
const actions = computed<AdminRecordAction[]>(() =>
  props.canUpdate
    ? [
        {
          key: 'edit',
          label: $t('common.edit'),
          icon: Pencil,
          href: route('knowledgeItems.edit', props.item.id),
        },
        { key: 'history', group: 'view', label: $t('activity.title'), icon: History },
      ]
    : [],
);
function onAction(key: string): void {
  if (key === 'history') historyOpen.value = true;
}
const { formatDate } = useDateFormatter();
const viewerItem = computed(() =>
  props.inPath ? props.item : { ...props.item, importance: null },
);

const sourceHref = computed(() => safeHref(props.item.source?.url));
const sourceLabel = computed(() => {
  if (!props.item.source) return null;
  if (props.item.source.title) return props.item.source.title;
  try {
    return sourceHref.value ? new URL(sourceHref.value).hostname.replace(/^www\./, '') : null;
  } catch {
    return sourceHref.value ?? null;
  }
});
const thumbnailFailed = ref(false);
const thumbnailUrl = computed(() =>
  thumbnailFailed.value ? null : (props.item.source?.thumbnailUrl ?? null),
);
const hasBody = computed(() => stripHtmlTags(props.item.description).trim() !== '');
// The summary opens the article in the same voice as the rest, its bold title included, not as a separate lead.
const articleHtml = computed(
  () =>
    (props.item.summaryHtml ? `<p data-slot="article-summary">${props.item.summaryHtml}</p>` : '') +
    (hasBody.value ? props.item.description : ''),
);
// Fewer than three headings are in view anyway.
const headings = computed(() => articleHeadings(articleHtml.value));
const hasContents = computed(() => headings.value.length >= 3);
const enterTrail = () =>
  enterKnowledgeRecord({
    id: props.item.id,
    title: props.item.title,
    href: route('knowledgeItems.show', props.item.id),
  });
onMounted(enterTrail);
watch(
  () => props.item.id,
  () => {
    enterTrail();
    subjectsOpen.value = false;
    thumbnailFailed.value = false;
  },
);
</script>
