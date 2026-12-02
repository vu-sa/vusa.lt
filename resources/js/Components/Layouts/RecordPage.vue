<template>
  <div class="min-h-full">
    <Head>
      <title>{{ headTitle }}</title>
    </Head>

    <div class="mx-auto w-full max-w-[90rem]">
      <!-- Identity beside everything there is to do; the status card leads the facts right under them. -->
      <header class="pt-6 sm:pt-8">
        <div
          ref="headerGrid"
          :class="[
            'group/record-header grid min-w-0 gap-x-4 lg:gap-x-6',
            $slots.identity
              ? 'grid-cols-[auto_minmax(0,1fr)] data-[controls-layout=beside]:grid-cols-[auto_minmax(0,1fr)_auto]'
              : 'grid-cols-[minmax(0,1fr)] data-[controls-layout=beside]:grid-cols-[minmax(0,1fr)_auto]',
            // Flexible outer tracks centre the eyebrow/title/subtitle stack against a taller identity without stretching the gaps between them.
            hasInlineCompactFacts() ? 'grid-rows-[1fr_auto_auto_auto_1fr] data-[controls-layout=beside]:grid-rows-[1fr_auto_auto_auto_1fr_auto]' : 'grid-rows-[1fr_auto_auto_auto_1fr]',
          ]"
          data-controls-layout="stacked"
          data-slot="record-identity"
        >
          <div
            v-if="$slots.identity"
            class="col-start-1 row-span-5 row-start-1 shrink-0 self-center"
          >
            <slot name="identity" />
          </div>

          <!-- Rows of their own: the buttons centre on the title alone, and an expanding description never moves them. -->
          <p :class="['row-start-2 flex min-w-0 items-center gap-2 text-xs font-semibold uppercase tracking-[0.06em]', mainColumn(), eyebrowClass]" data-slot="record-eyebrow">
            <component :is="eyebrowIcon ?? entityDefinition?.icon" v-if="eyebrowIcon || entityDefinition" class="size-4 shrink-0" aria-hidden="true" />
            {{ eyebrow ?? $t(resolvedEntityLabel) }}
            <span v-if="eyebrowSrLabel" class="sr-only">{{ eyebrowSrLabel }}</span>
            <template v-if="eyebrowSuffix">
              <span aria-hidden="true">·</span>
              {{ eyebrowSuffix }}
            </template>
            <slot name="eyebrow-action" />
          </p>

          <h1
            ref="titleElement"
            :class="[
              // The clamp hides overflow; the padding keeps descenders and a link's underline on the last line.
              'row-start-3 -mb-[0.12em] min-w-0 self-center pb-[0.12em] text-balance text-foreground lg:text-pretty',
              titleVoice === 'sentence'
                ? 'leading-tight font-semibold tracking-tight'
                : 'u-display leading-[1.12] tracking-[0.02em]',
              titleSize === 'large' ? 'text-[1.75rem] sm:text-[2.125rem] xl:text-[2.5rem]' : 'text-2xl sm:text-3xl',
              titleSize === 'default' && titleVoice === 'display' && 'xl:text-[2.125rem]',
              titleExpanded ? undefined : 'line-clamp-3',
              navigation ? 'mt-3' : 'mt-1.5',
              mainColumn(),
            ]"
            data-slot="record-title"
          >
            <slot name="title">
              {{ title }}
            </slot>
          </h1>

          <div v-if="hasDetails()" :class="['row-start-4 min-w-0', mainColumn()]">
            <button
              v-if="titleOverflows || titleExpanded"
              type="button"
              class="mt-1 text-left text-sm text-muted-foreground underline underline-offset-4 hover:text-foreground pointer-coarse:min-h-11"
              :aria-expanded="titleExpanded"
              data-testid="record-title-toggle"
              @click="titleExpanded = !titleExpanded"
            >
              {{ titleExpanded ? $t('Rodyti mažiau') : $t('Rodyti daugiau') }}
            </button>
            <div v-if="$slots.subtitle" class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm empty:hidden" data-slot="record-subtitle">
              <slot name="subtitle" />
            </div>

            <div v-if="$slots.lead" class="mt-3 max-w-3xl text-sm text-muted-foreground" data-slot="record-lead">
              <slot name="lead" />
            </div>
          </div>

          <!-- Pin the stacked group below the heading so it never fills the empty first row. -->
          <div class="col-span-full row-start-6 mt-5 flex flex-wrap items-center gap-2 empty:hidden group-data-[controls-layout=beside]/record-header:contents" data-slot="record-controls">
            <div
              v-if="navigation"
              ref="navigationElement"
              :class="[
                'flex h-11 items-center rounded-md border border-border',
                // Reaches up past the eyebrow's line instead of pushing the title down.
                'group-data-[controls-layout=beside]/record-header:row-start-2 group-data-[controls-layout=beside]/record-header:-mt-5',
                'group-data-[controls-layout=beside]/record-header:h-9 group-data-[controls-layout=beside]/record-header:self-end group-data-[controls-layout=beside]/record-header:justify-self-end',
                'group-data-[controls-layout=beside]/record-header:pointer-coarse:-mt-7 group-data-[controls-layout=beside]/record-header:pointer-coarse:h-11',
                controlsColumn(),
              ]"
              data-slot="record-navigation"
            >
              <Button
                variant="ghost"
                size="icon-lg"
                voice="plain"
                class="h-full w-11"
                :disabled="!navigation.previousHref"
                :aria-label="$t('Ankstesnis įrašas')"
                @click="visit(navigation.previousHref)"
              >
                <ChevronLeft class="size-4" />
              </Button>
              <slot name="navigation-label" :navigation>
                <span class="min-w-16 px-2 text-center text-sm font-medium text-muted-foreground">
                  {{ navigation.label ?? `${navigation.position} / ${navigation.total}` }}
                </span>
              </slot>
              <Button
                variant="ghost"
                size="icon-lg"
                voice="plain"
                class="h-full w-11"
                :disabled="!navigation.nextHref"
                :aria-label="$t('Kitas įrašas')"
                @click="visit(navigation.nextHref)"
              >
                <ChevronRight class="size-4" />
              </Button>
            </div>
            <div
              ref="actionsElement"
              :class="[
                'flex flex-wrap items-center gap-2 empty:hidden',
                'group-data-[controls-layout=beside]/record-header:row-start-3 group-data-[controls-layout=beside]/record-header:justify-end group-data-[controls-layout=beside]/record-header:self-center',
                navigation ? 'group-data-[controls-layout=beside]/record-header:mt-3' : 'group-data-[controls-layout=beside]/record-header:mt-1.5',
                controlsColumn(),
              ]"
              data-slot="record-actions"
            >
              <slot v-if="primaryAction" name="primary-action" :action="primaryAction">
                <ActionControl :action="primaryAction" primary @select="emit('action', $event)" />
              </slot>
              <RecordNextActions v-if="actionsPlacement === 'title'" :actions="nextActions" :fill="fillActions" />
              <slot name="actions" />
              <RecordActionMenu :actions="menuActions" trigger-size="default" @select="selectOverflow" />
            </div>
          </div>
          <RecordFactStrip
            v-if="hasInlineCompactFacts()"
            :facts="allFacts"
            :density="factsDensity"
            :class="[
              'col-span-full row-start-7 mt-5 lg:col-[2/-1]',
              'group-data-[controls-layout=beside]/record-header:row-start-6',
              !hasDetails() && 'group-data-[controls-layout=beside]/record-header:mt-3',
            ]"
          >
            <template
              v-for="fact in allFacts.filter(item => Boolean($slots[slotOf(item)]))"
              :key="fact.key"
              #[`fact-${fact.key}`]="slotProps"
            >
              <slot :name="slotOf(fact)" v-bind="slotProps" />
            </template>
          </RecordFactStrip>
        </div>
      </header>

      <RecordFactStrip v-if="allFacts.length && !hasInlineCompactFacts()" :facts="allFacts" :density="factsDensity" class="mt-5">
        <template
          v-for="fact in allFacts.filter(item => Boolean($slots[slotOf(item)]))"
          :key="fact.key"
          #[`fact-${fact.key}`]="slotProps"
        >
          <slot :name="slotOf(fact)" v-bind="slotProps" />
          <span v-if="factsDensity === 'default' && fact.key === 'status' && fact.detail" class="mt-0.5 block text-xs leading-snug font-normal text-muted-foreground" data-slot="fact-detail">{{ fact.detail }}</span>
        </template>
      </RecordFactStrip>

      <div v-if="actionsPlacement === 'below' && !inlineBodyActions()" :class="[hasInlineCompactFacts() ? 'mt-5' : 'mt-3', 'empty:hidden']" data-slot="record-next-actions">
        <RecordNextActions layout="strip" :actions="nextActions" :fill="fillActions">
          <template v-if="$slots['next-actions']" #default>
            <slot name="next-actions" />
          </template>
        </RecordNextActions>
      </div>

      <div v-if="$slots.alert" class="mt-4 empty:hidden" data-slot="record-alert">
        <slot name="alert" />
      </div>

      <div v-if="hasTabs" ref="tabsAnchor" aria-hidden="true" />
      <!-- Sticky under the shell chrome, at its section tabs' height and padding, so a long section never strands its tabs off screen. -->
      <nav
        v-if="hasTabs"
        ref="tabsNav"
        :class="[
          'sticky top-[var(--shell-chrome-height,0px)] z-30 mt-7 hidden shadow-[inset_0_-1px_var(--border)] md:block',
          'bg-transparent backdrop-blur-sm [.a11y-contrast_&]:bg-background [.a11y-contrast_&]:backdrop-blur-none',
        ]"
        :aria-label="$t('Įrašo skyriai')"
      >
        <div ref="tabList" role="tablist" class="flex overflow-x-auto overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
          <button
            v-for="section in sections"
            :id="`record-tab-${recordId}-${section.value}`"
            :key="section.value"
            type="button"
            role="tab"
            :aria-selected="section.value === currentSection"
            :aria-controls="`record-panel-${recordId}-${section.value}`"
            :tabindex="section.value === currentSection ? 0 : -1"
            :data-section="section.value"
            :class="[
              'inline-flex h-10 shrink-0 items-center gap-2 border-b-2 px-3 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring pointer-coarse:h-11',
              'text-xs font-semibold uppercase tracking-wide whitespace-nowrap',
              section.value === currentSection
                ? 'border-brand text-foreground'
                : 'border-transparent text-muted-foreground hover:text-foreground',
            ]"
            @click="selectSection(section.value)"
            @keydown="onTabKeydown"
          >
            <component :is="section.icon" v-if="section.icon" class="size-4 shrink-0" aria-hidden="true" />
            {{ section.label }}
            <span v-if="section.count" class="text-xs font-normal">{{ section.count }}</span>
          </button>
        </div>
      </nav>

      <!-- The phone selector and desktop tabs share the same section state. -->
      <div
        v-if="hasTabs"
        :class="[
          'sticky top-[var(--shell-chrome-height,0px)] z-30 mt-7 border-b border-border py-3 md:hidden',
          'bg-transparent backdrop-blur-sm [.a11y-contrast_&]:bg-background [.a11y-contrast_&]:backdrop-blur-none',
        ]"
        data-slot="record-section-switcher"
      >
        <label :for="switcherId" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
          {{ $t('Rodyti') }}
        </label>
        <NativeSelect :id="switcherId" :model-value="mobileSection" :options="switcherOptions" @update:model-value="pickMobileSection" @change="selectSection(($event.target as HTMLSelectElement).value)" />
      </div>

      <div :class="$slots.aside ? 'lg:grid lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-10' : undefined">
        <!-- At least a screen tall below the tabs, so a short section never pulls the page up under the reader;
             the comments count towards it, so they follow the first section instead of a screen below it. -->
        <div
          :class="[
            'min-w-0',
            hasTabs && 'md:min-h-[calc(var(--shell-scroll-height,100svh)-var(--shell-chrome-height,0px)-4.5rem)]',
            inlineBodyActions() && 'mt-12',
          ]"
          data-slot="record-body"
        >
          <div v-if="inlineBodyActions()" class="mb-6 empty:hidden" data-slot="record-next-actions">
            <RecordNextActions layout="strip" :actions="nextActions" :fill="fillActions">
              <template v-if="$slots['next-actions']" #default>
                <slot name="next-actions" />
              </template>
            </RecordNextActions>
          </div>
          <div
            :class="[!inlineBodyActions() && RECORD_BODY_GAP_CLASS, 'space-y-10', sectionLayout !== 'stacked' && 'md:space-y-0']"
            data-slot="record-sections"
          >
            <section
              v-for="section in sections"
              :id="`record-panel-${recordId}-${section.value}`"
              :key="section.value"
              :class="[
                sectionLayout === 'stacked' ? undefined : section.value === currentSection ? 'md:block' : 'md:hidden',
                hasTabs && section.value !== mobileSection && 'max-md:hidden',
                'scroll-mt-[calc(var(--shell-chrome-height,0px)+1rem)]',
              ]"
              :role="hasTabs && isDesktop ? 'tabpanel' : undefined"
              :aria-labelledby="hasTabs && isDesktop ? `record-tab-${recordId}-${section.value}` : `record-section-${recordId}-${section.value}`"
            >
              <h2
                v-if="!section.hideHeading"
                :id="`record-section-${recordId}-${section.value}`"
                :class="[
                  'mb-4 flex items-center gap-2 text-xl font-semibold text-foreground',
                  sectionLayout !== 'stacked' && 'md:hidden',
                  hasTabs && 'max-md:sr-only',
                ]"
              >
                <component :is="section.icon" v-if="section.icon" class="size-5 shrink-0 text-muted-foreground" aria-hidden="true" />
                {{ section.label }}
              </h2>
              <slot :name="section.value" :tabbed="hasTabs" />
            </section>
          </div>

          <!-- Hidden, not unmounted, so the thread and any draft survive a tab switch. -->
          <section
            v-if="$slots.activity"
            class="mt-12"
            :class="{
              'md:hidden': hasTabs && currentSection !== sections[0]?.value,
              'max-md:hidden': hasTabs && mobileSection !== sections[0]?.value,
            }"
            data-slot="record-activity"
          >
            <slot name="activity" />
          </section>
        </div>

        <!-- The shell's sticky chrome sits inside the same scroll area, so offset by its height. -->
        <aside v-if="$slots.aside" :class="[inlineBodyActions() ? 'mt-12' : 'mt-8', 'lg:sticky lg:top-[calc(var(--shell-chrome-height,0px)+1.5rem)] lg:self-start']">
          <slot name="aside" />
        </aside>
      </div>

      <slot />

      <ActivityLogSheet
        v-if="historySubject"
        v-model:open="historyOpen"
        :subject-type="historySubject.type"
        :subject-id="historySubject.id"
        hide-trigger
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { Component } from 'vue';
import { computed, nextTick, provide, ref, useId, useSlots, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useMediaQuery, useResizeObserver } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronLeft, ChevronRight, History } from '@lucide/vue';

import RecordActionMenu from '@/Components/Patterns/RecordActionMenu.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { QUIET_EMPTY_STATE_KEY } from '@/Components/Patterns/emptyState';
import { RECORD_BODY_GAP_CLASS } from '@/Components/Patterns/sectionSpacing';
import { RecordFactStrip, RecordNextActions, type RecordFact, type RecordNextAction } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { NativeSelect } from '@/Components/ui/native-select';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import ActivityLogSheet from '@/Components/ActivityLog/ActivityLogSheet.vue';
import type { StatusPresentation } from '@/Constants/statusIcons';

import ActionControl from './RecordPageAction.vue';

export type { RecordFact } from '@/Components/Patterns/RecordFactStrip.vue';

export interface RecordPageSection {
  value: string;
  label: string;
  count?: number | null;
  icon?: Component;
  /** Suppresses the mobile section heading when the slot renders its own `OverviewSection`s. */
  hideHeading?: boolean;
}

export type RecordAction = AdminRecordAction;

export interface RecordNavigationContext {
  position: number;
  total: number;
  previousHref?: string | null;
  nextHref?: string | null;
  /** Replaces "3 / 12", e.g. while stepping through only the incomplete items. */
  label?: string;
}

const props = withDefaults(defineProps<{
  title: string;
  entityType: string;
  /** Names a type that has no `ModelEnum` entry (support requests). */
  entityLabel?: string;
  /** Replaces the entity's name in the eyebrow, e.g. an institution's type. */
  eyebrow?: string;
  eyebrowSuffix?: string | null;
  eyebrowIcon?: Component;
  eyebrowClass?: string;
  /** Says what the eyebrow's colour means. */
  eyebrowSrLabel?: string;
  status?: StatusPresentation;
  /** What the status rests on, in a few words beside it. */
  statusDetail?: string | null;
  /** Links that part of `statusDetail`; compact facts only. */
  statusDetailLink?: RecordFact['detailLink'];
  statusLabel?: string;
  facts?: RecordFact[];
  /** 'compact': one-line cards as wide as their content. */
  factsDensity?: 'default' | 'compact';
  sections?: RecordPageSection[];
  sectionLayout?: 'auto' | 'stacked';
  primaryAction?: RecordAction;
  /** Steps the record needs, beside the primary action. */
  nextActions?: RecordNextAction[];
  /** Optional additions, gathered behind "+ Pridėti" beside the title. */
  fillActions?: RecordNextAction[];
  /** 'below': steps and additions are named in a row under the facts; 'content': the page places that row in a section itself. */
  actionsPlacement?: 'title' | 'below' | 'content';
  overflowActions?: RecordAction[];
  navigation?: RecordNavigationContext;
  /** Adds "Pakeitimų istorija" to ⋯: rarely needed, so it never takes room in the page. */
  historySubject?: { type: string; id: string };
  /** Long sentence titles (agenda items) read better unshouted than in the display face. */
  titleVoice?: 'display' | 'sentence';
  titleSize?: 'default' | 'large';
  /** Query key (e.g. `tab`) that records the open section, so a tab change is a step back can undo. */
  sectionQueryKey?: string;
}>(), {
  entityLabel: undefined,
  eyebrow: undefined,
  eyebrowSuffix: undefined,
  eyebrowIcon: undefined,
  eyebrowClass: 'text-brand',
  eyebrowSrLabel: undefined,
  status: undefined,
  statusDetail: undefined,
  statusDetailLink: undefined,
  statusLabel: undefined,
  facts: () => [],
  factsDensity: 'default',
  sections: () => [],
  sectionLayout: 'auto',
  primaryAction: undefined,
  nextActions: () => [],
  fillActions: () => [],
  actionsPlacement: 'title',
  overflowActions: () => [],
  navigation: undefined,
  historySubject: undefined,
  titleVoice: 'display',
  titleSize: 'default',
  sectionQueryKey: undefined,
});

const emit = defineEmits<{
  action: [key: string];
}>();

const slots = useSlots();
// Functions, not computeds: slots are not reactive, and a page's `v-if` slot comes and goes.
const mainColumn = () => (slots.identity ? 'col-start-2' : 'col-start-1');
const controlsColumn = () => (slots.identity ? 'group-data-[controls-layout=beside]/record-header:col-start-3' : 'group-data-[controls-layout=beside]/record-header:col-start-2');
const hasInlineCompactFacts = () => Boolean(slots.identity) && props.factsDensity === 'compact' && allFacts.value.length > 0;
const inlineBodyActions = () => props.actionsPlacement === 'below' && !hasTabs.value && Boolean(slots.aside);

provide(QUIET_EMPTY_STATE_KEY, true);

const recordId = useId();
const currentSection = defineModel<string>('section', { default: '' });
const hasTabs = computed(() => props.sectionLayout !== 'stacked' && props.sections.length >= 2);

if (!currentSection.value && props.sections.length) {
  currentSection.value = props.sections[0]!.value;
}

// A deep link (`?tab=files`) opens that section, whatever the page would start on.
if (props.sectionQueryKey) {
  const linked = new URL(usePage().url || window.location.href, window.location.origin).searchParams.get(props.sectionQueryKey);
  if (linked && linked !== currentSection.value && props.sections.some(section => section.value === linked)) {
    currentSection.value = linked;
  }
}

const isDesktop = useMediaQuery('(min-width: 768px)');
const switcherId = useId();
// A link to a section other than the first (`?tab=`) opens just that section on a phone too.
const mobileSection = computed({ get: () => currentSection.value, set: (value) => {
  currentSection.value = value;
} });
const switcherOptions = computed(() => [
  ...props.sections.map(section => ({
    value: section.value,
    label: section.count ? `${section.label} · ${section.count}` : section.label,
  })),
]);

watch(() => props.sections, (sections) => {
  if (!sections.some(section => section.value === mobileSection.value)) {
    const fallback = sections[0]?.value ?? '';
    if (props.sectionQueryKey) {
      const url = new URL(page.url || window.location.href, window.location.origin);
      url.searchParams.delete(props.sectionQueryKey);
      router.replace({ url: `${url.pathname}${url.search}${url.hash}`, preserveState: true, preserveScroll: true });
    }
    currentSection.value = fallback;
  }
});

// --- The open section in the URL: each tab change is a history entry --------------------------

const page = usePage();

const sectionInUrl = (url: string) => {
  if (!props.sectionQueryKey) {
    return null;
  }
  const value = new URL(url || window.location.href, window.location.origin).searchParams.get(props.sectionQueryKey);

  return props.sections.some(section => section.value === value) ? value : props.sections[0]?.value ?? null;
};

/** A section the reader picked: shown, and remembered as a step in the browser history. */
const selectSection = (value: string) => {
  currentSection.value = value;
};

const recordSection = (value: string) => {
  if (!props.sectionQueryKey) {
    return;
  }
  const url = new URL(page.url || window.location.href, window.location.origin);
  url.searchParams.set(props.sectionQueryKey, value);
  const next = `${url.pathname}${url.search}${url.hash}`;
  if (next !== page.url) {
    // A client-side entry: no request, and the reveal below decides the scroll.
    router.push({ url: next, preserveScroll: true, preserveState: true });
  }
};

// Back and forward restore the URL; follow it without pushing again.
watch(() => page.url, (url, previous) => {
  const requested = props.sectionQueryKey ? new URL(url || window.location.href, window.location.origin).searchParams.get(props.sectionQueryKey) : null;
  if (requested && !props.sections.some(section => section.value === requested)) {
    const normalized = new URL(url || window.location.href, window.location.origin);
    normalized.searchParams.delete(props.sectionQueryKey!);
    router.replace({ url: `${normalized.pathname}${normalized.search}${normalized.hash}`, preserveState: true, preserveScroll: true });
  }
  const value = sectionInUrl(url);
  if ((previous !== undefined || requested !== null) && value && value !== currentSection.value) {
    currentSection.value = value;
  }
}, { immediate: true });

const pickMobileSection = (value: string | number | null | undefined) => {
  if (value != null) selectSection(String(value));
};

const tabsAnchor = ref<HTMLElement | null>(null);
const tabList = ref<HTMLElement | null>(null);

/** Keeps the new section's top in view: a stuck tab bar would otherwise leave the reader mid-page or below a short section. */
const revealSection = (value: string) => {
  if (!isDesktop.value) {
    document.getElementById(`record-panel-${recordId}-${value}`)?.scrollIntoView({ block: 'start' });
    return;
  }

  const anchor = tabsAnchor.value;
  const scrollArea = anchor?.closest<HTMLElement>('[data-slot="admin-scroll-area"]');
  if (anchor && scrollArea) {
    const chrome = Number.parseFloat(getComputedStyle(scrollArea).getPropertyValue('--shell-chrome-height')) || 0;
    const anchorTop = scrollArea.scrollTop + anchor.getBoundingClientRect().top - scrollArea.getBoundingClientRect().top - chrome;
    if (scrollArea.scrollTop > anchorTop) {
      scrollArea.scrollTop = anchorTop;
    }
  }

  const list = tabList.value;
  const tab = [...(list?.querySelectorAll<HTMLElement>('[role="tab"]') ?? [])].find(element => element.dataset.section === value);
  if (list && tab) {
    if (tab.offsetLeft < list.scrollLeft) {
      list.scrollLeft = tab.offsetLeft;
    }
    else if (tab.offsetLeft + tab.offsetWidth > list.scrollLeft + list.clientWidth) {
      list.scrollLeft = tab.offsetLeft + tab.offsetWidth - list.clientWidth;
    }
  }
};

watch(currentSection, (value, previous) => {
  if (value && previous && value !== sectionInUrl(page.url || window.location.href)) recordSection(value);
  if (hasTabs.value && value && previous) {
    void nextTick(() => revealSection(value));
  }
});

const onTabKeydown = (event: KeyboardEvent) => {
  const index = props.sections.findIndex(section => section.value === currentSection.value);
  const last = props.sections.length - 1;
  const next = {
    ArrowRight: index >= last ? 0 : index + 1,
    ArrowLeft: index <= 0 ? last : index - 1,
    Home: 0,
    End: last,
  }[event.key];
  if (next === undefined) {
    return;
  }

  event.preventDefault();
  selectSection(props.sections[next]!.value);
  void nextTick(() => tabList.value?.querySelector<HTMLElement>('[aria-selected="true"]')?.focus());
};

const historyOpen = ref(false);

const headerGrid = ref<HTMLElement | null>(null);
const actionsElement = ref<HTMLElement | null>(null);
const navigationElement = ref<HTMLElement | null>(null);
const titleElement = ref<HTMLElement | null>(null);
const titleExpanded = ref(false);
const titleOverflows = ref(false);

const measureTitle = () => {
  const element = titleElement.value;
  if (element && !titleExpanded.value) {
    // Ascenders and descenders poke a few pixels past a tight line box, so only a hidden
    // half-line or more counts as a fourth line.
    const lineHeight = Number.parseFloat(getComputedStyle(element).lineHeight) || 24;
    titleOverflows.value = element.scrollHeight - element.clientHeight > lineHeight / 2;
  }
};

const hasDetails = () => titleOverflows.value || titleExpanded.value || Boolean(slots.subtitle || slots.lead);

const measureHeader = () => {
  const grid = headerGrid.value;
  const title = titleElement.value;
  const actions = actionsElement.value;
  if (grid && title && actions) {
    grid.dataset.controlsLayout = 'stacked';
    if (actions.clientWidth || navigationElement.value) {
      // Use a steady reading width so a wider stacked headline cannot make the actions drop again.
      const previousInlineSize = title.style.inlineSize;
      title.style.inlineSize = '48rem';
      const referenceHeight = title.scrollHeight;
      title.style.inlineSize = previousInlineSize;
      grid.dataset.controlsLayout = 'beside';
      const actionWidths = Array.from(actions.children, child => child.getBoundingClientRect().width).filter(Boolean);
      const gap = Number.parseFloat(getComputedStyle(actions).columnGap) || 0;
      const singleRowWidth = actionWidths.reduce((total, width) => total + width, 0) + gap * Math.max(0, actionWidths.length - 1);

      const titleNeedsSpace = title.scrollHeight > referenceHeight + 1 || title.scrollWidth > title.clientWidth + 1;
      if (titleNeedsSpace || singleRowWidth > actions.getBoundingClientRect().width + 1 || grid.scrollWidth > grid.clientWidth + 1) {
        grid.dataset.controlsLayout = 'stacked';
      }
    }
  }

  measureTitle();
};

useResizeObserver([headerGrid, titleElement, actionsElement, navigationElement], measureHeader);
watch(() => props.title, () => {
  titleExpanded.value = false;
  requestAnimationFrame(measureHeader);
});

const menuActions = computed<RecordAction[]>(() => {
  if (!props.historySubject) {
    return props.overflowActions;
  }

  // Before the destructive entries, which conventionally close the menu.
  const history: RecordAction = { key: '__history', label: $t('activity.title'), icon: History };
  const firstDestructive = props.overflowActions.findIndex(action => action.destructive);

  return firstDestructive === -1
    ? [...props.overflowActions, history]
    : [...props.overflowActions.slice(0, firstDestructive), history, ...props.overflowActions.slice(firstDestructive)];
});

const allFacts = computed<RecordFact[]>(() => (props.status
  ? [{ key: 'status', label: props.statusLabel ?? $t('Būsena'), status: props.status, detail: props.statusDetail, detailLink: props.statusDetailLink }, ...props.facts]
  : props.facts));
/** The status card is filled by `#status`, every other fact by `#fact-<key>`. */
const slotOf = (fact: RecordFact) => (fact.key === 'status' ? 'status' : `fact-${fact.key}`);

const entityDefinition = computed(() => getEntityTypeDefinition(props.entityType));
const resolvedEntityLabel = computed(() => props.entityLabel ?? entityDefinition.value?.label ?? 'Įrašas');
const headTitle = computed(() => `${props.title} · ${$t(resolvedEntityLabel.value)} · VU SA`);

const visit = (href?: string | null) => {
  if (href) {
    router.visit(href);
  }
};

const selectOverflow = (key: string) => {
  if (key === '__history') historyOpen.value = true;
  else emit('action', key);
};
</script>
