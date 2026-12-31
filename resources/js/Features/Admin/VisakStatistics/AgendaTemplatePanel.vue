<template>
  <ChartPanel
    :title="template.label"
    :icon="FileCheck2"
    :views
    :table
    :summary
    data-testid="agenda-template-panel"
  >
    <template #default="{ view }">
      <dl class="flex flex-wrap gap-x-8 gap-y-3">
        <div v-for="figure in figures" :key="figure.key" class="flex flex-col-reverse gap-1">
          <dt class="text-xs text-muted-foreground">
            {{ figure.label }}
          </dt>
          <dd class="text-2xl leading-none font-semibold tabular-nums">
            {{ figure.value }}
          </dd>
        </div>
      </dl>
      <template v-if="template.items.length > 0">
        <StateKey :items="stateKey" square />
        <StateClusters :groups="groupsBy(view)" square wide :size="24" :label="template.label" />
      </template>
      <p v-else class="py-2 text-sm text-muted-foreground">
        {{ $t('visak.statistics.panels.template.empty') }}
      </p>
    </template>
    <template #info>
      <p>{{ $t('visak.statistics.panels.template.about') }}</p>
      <p v-if="template.items.some(differs)">
        {{ $t('visak.statistics.panels.template.split') }}
      </p>
      <p>{{ $t('visak.statistics.panels.template.access') }}</p>
      <p v-if="template.plain">
        {{ $t('visak.statistics.panels.template.plain_note') }}
      </p>
    </template>
  </ChartPanel>
</template>

<script setup lang="ts">
import { FileCheck2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import ChartPanel from '@/Components/Statistics/ChartPanel.vue';
import type { MarkState, PlotState } from '@/Components/Statistics/charts/plotTones';
import StateClusters from '@/Components/Statistics/charts/StateClusters.vue';
import StateKey from '@/Components/Statistics/charts/StateKey.vue';
import { formatRecordDate } from '@/Utils/dateTime';

import { markStates, MIN_VOTES } from './statisticsViews';
import type { TemplateRecord, TemplateStatistics } from './types';

/** Shown once a body type that offers the template is picked. Any template works: it names its own groupings. */
const props = defineProps<{
  template: TemplateStatistics;
  tenants: Array<{ id: number; shortname: string }>;
  single: boolean;
}>();

const UNIT = 'unit';
const text = (key: string) => $t(`visak.statistics.panels.template.${key}`);

const views = computed(() =>
  props.template.items.length === 0
    ? [{ id: UNIT, label: text('unit') }]
    : [
        ...props.template.dimensions.map(({ key, label }) => ({ id: key, label })),
        ...(props.single ? [] : [{ id: UNIT, label: text('unit') }]),
      ],
);

const voteState = (vote: string): PlotState =>
  vote === 'positive' ? 'good' : vote === 'negative' ? 'bad' : 'mid';
const stateOf = ({ decision }: TemplateRecord): MarkState =>
  decision === null ? 'open' : voteState(decision);
const differs = (item: TemplateRecord) =>
  item.decision !== null && item.student_vote !== null && item.decision !== item.student_vote;

/** A percentage of a handful of people says more than is known, so few are shown as a count. */
function share(part: number, whole: number): string {
  return whole >= MIN_VOTES ? `${Math.round((part / whole) * 100)}%` : `${part} / ${whole}`;
}

const figures = computed(() => {
  const { items, plain } = props.template;
  const decided = items.filter((item) => item.decision !== null);
  const compared = decided.filter((item) => item.student_vote !== null);
  const waiting = items.filter((item) => item.passed === 'waiting').length;
  const listed = items.filter((item) => item.passed === 'listed').length;

  return [
    { key: 'considered', value: String(items.length), shown: true },
    {
      key: 'accepted',
      value: share(decided.filter((item) => item.decision === 'positive').length, decided.length),
      shown: decided.length > 0,
    },
    {
      key: 'aligned',
      value: share(compared.filter((item) => !differs(item)).length, compared.length),
      shown: compared.length > 0,
    },
    { key: 'waiting', value: String(waiting), shown: waiting > 0 },
    { key: 'listed', value: String(listed), shown: listed > 0 },
    { key: 'plain', value: String(plain ?? 0), shown: Boolean(plain) },
  ]
    .filter(({ shown }) => shown)
    .map(({ key, value }) => ({ key, value, label: text(key) }));
});

/** The students' vote, only where it adds something to the decision. */
const secondOf = (item: TemplateRecord) =>
  item.student_vote !== null && differs(item) ? voteState(item.student_vote) : undefined;

const stateKey = computed(() => [
  ...markStates
    .filter((state) => props.template.items.some((item) => stateOf(item) === state))
    .map((state) => ({ state, label: text(state) })),
  ...props.template.items
    .filter(differs)
    .slice(0, 1)
    .map((item) => ({ state: stateOf(item), second: secondOf(item), label: text('differs') })),
]);

/** Items by the chosen field in the field's own order, so a filter never reshuffles the groups. */
function split(view: string): Array<{ key: string; label: string; items: TemplateRecord[] }> {
  const options =
    view === UNIT
      ? props.tenants.map(({ id, shortname }) => ({ value: String(id), label: shortname }))
      : (props.template.dimensions.find(({ key }) => key === view)?.options ?? []);
  const valueOf = (item: TemplateRecord) =>
    view === UNIT ? String(item.tenant_id) : item.values[view];
  const known = new Set(options.map(({ value }) => value));

  return [
    ...options.map(({ value, label }) => ({
      key: value,
      label,
      items: props.template.items.filter((item) => valueOf(item) === value),
    })),
    {
      key: 'unknown',
      label: text('unknown'),
      items: props.template.items.filter((item) => !known.has(valueOf(item) ?? '')),
    },
  ].filter(({ items }) => items.length > 0);
}

const groupsBy = (view: string) =>
  split(view).map(({ key, label, items }) => ({
    key,
    label,
    figure: String(items.length),
    marks: markStates.flatMap((state) =>
      items
        .filter((item) => stateOf(item) === state)
        .map((item) => ({
          state,
          second: secondOf(item),
          href: item.url,
          title: item.title,
          note: `${item.institution} · ${formatRecordDate(item.date)}`,
          entries: [
            { key: 'decision', label: text('decision'), value: text(state) },
            ...(item.student_vote === null
              ? []
              : [
                  {
                    key: 'students',
                    label: text('students'),
                    value: text(`vote.${voteState(item.student_vote)}`),
                  },
                ]),
          ],
        })),
    ),
  }));

const table = computed(() => [
  ['', ...markStates.map(text), text('differs'), $t('common.total')],
  ...views.value
    .flatMap(({ id }) => split(id))
    .map(({ label, items }) => [
      label,
      ...markStates.map((state) => items.filter((item) => stateOf(item) === state).length),
      items.filter(differs).length,
      items.length,
    ]),
]);

const summary = computed(() =>
  figures.value.map(({ label, value }) => `${label}: ${value}`).join(', '),
);
</script>
