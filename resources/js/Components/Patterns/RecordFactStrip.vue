<template>
  <div
    v-if="facts.length"
    :class="cn('flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between lg:gap-6', props.class)"
    data-slot="record-facts"
  >
    <dl
      v-for="group in factGroups"
      :key="group.slot"
      :aria-label="group.label"
      :class="group.listClass"
      :data-slot="group.slot"
    >
      <div
        v-for="fact in group.facts"
        :key="fact.key"
        :class="cardClasses(fact, group.kind)"
        :data-fact="fact.key"
        :data-fact-group="group.kind"
        :data-status-role="fact.status?.role ?? fact.tone"
      >
        <dt
          :class="[
            'flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.06em] leading-none',
            fact.labelClass ?? 'text-muted-foreground',
          ]"
          :aria-label="fact.labelIcon ? fact.label : undefined"
        >
          <component :is="fact.labelIcon" v-if="fact.labelIcon" class="size-3.5 shrink-0" aria-hidden="true" />
          <template v-else>
            {{ fact.label }}
          </template>
        </dt>

        <dd class="mt-1.5 min-w-0 text-sm font-medium leading-snug text-foreground">
          <slot :name="`fact-${fact.key}`" :fact>
            <template v-if="fact.status">
              <span :class="['flex items-center gap-1.5 font-semibold', statusRoleParts[fact.status.role].text]">
                <component :is="fact.status.icon" class="size-4 shrink-0" aria-hidden="true" />
                <span :class="fact.truncate ? 'min-w-0 truncate' : undefined" :title="fact.truncate ? $t(fact.status.label) : undefined">
                  {{ $t(fact.status.label) }}
                </span>
              </span>
              <span v-if="fact.detail" class="mt-0.5 block text-xs font-normal text-muted-foreground" data-slot="fact-detail">
                {{ fact.detail }}
              </span>
            </template>
            <a
              v-else-if="safeHref(fact.href) && fact.external"
              :href="safeHref(fact.href)"
              target="_blank"
              rel="noopener noreferrer"
              :class="[FACT_LINK_CLASS, fact.truncate && 'block truncate']"
              :title="fact.truncate && fact.value != null ? String(fact.value) : undefined"
            >
              {{ fact.value }}
            </a>
            <Link
              v-else-if="safeHref(fact.href)"
              :href="safeHref(fact.href)"
              :class="[FACT_LINK_CLASS, fact.truncate && 'block truncate']"
              :title="fact.truncate && fact.value != null ? String(fact.value) : undefined"
            >
              {{ fact.value }}
            </Link>
            <span
              v-else
              :class="fact.truncate ? 'block truncate' : undefined"
              :title="fact.truncate && fact.value != null ? String(fact.value) : undefined"
            >
              {{ fact.value }}
            </span>
            <span v-if="!fact.status && fact.detail" class="mt-0.5 block text-xs font-normal text-muted-foreground" data-slot="fact-detail">
              {{ fact.detail }}
            </span>
          </slot>
        </dd>
      </div>
    </dl>
  </div>
</template>

<script setup lang="ts">
import { computed, type Component, type HTMLAttributes } from 'vue';
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import { statusRoleFrostedSurface, statusRoleParts, type StatusPresentation, type StatusRole } from '@/Constants/statusIcons';
import { safeHref } from '@/Utils/safeHref';
import { cn } from '@/Utils/Shadcn/utils';

export type RecordFactGroup = 'status' | 'meta';

export interface RecordFact {
  key: string;
  label: string;
  labelIcon?: Component;
  value?: string | number | null;
  /** Placement: 'status' anchors left; 'meta' sits right. Defaults to 'status' when `status` is set. */
  group?: RecordFactGroup;
  /** Semantic status surface & border without an inline status icon/label (e.g. visibility). */
  tone?: StatusRole;
  surfaceClass?: string;
  borderClass?: string;
  labelClass?: string;
  href?: string;
  /** Opens in a new tab (e.g. the public page); internal hrefs are Inertia visits. */
  external?: boolean;
  /** Truncates long single-line values with ellipsis and a title tooltip. */
  truncate?: boolean;
  /** Renders the fact as a status: the card takes the role's frosted surface & border, the value its icon and ink. */
  status?: StatusPresentation;
  /** A quiet line under the value, e.g. what a status rests on. */
  detail?: string | null;
}

const props = defineProps<{
  facts: RecordFact[];
  class?: HTMLAttributes['class'];
}>();

const FACT_LINK_CLASS = 'text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand';

const isStatusFact = (fact: RecordFact): boolean =>
  fact.group === 'status' || (fact.group === undefined && Boolean(fact.status));

const statusFacts = computed(() => props.facts.filter(isStatusFact));
const metaFacts = computed(() => props.facts.filter(fact => !isStatusFact(fact)));

const factGroups = computed(() => {
  const groups: Array<{
    kind: RecordFactGroup;
    slot: 'record-facts-status' | 'record-facts-meta';
    label: string;
    facts: RecordFact[];
    listClass: string[];
  }> = [];

  if (statusFacts.value.length) {
    groups.push({
      kind: 'status',
      slot: 'record-facts-status',
      label: $t('Būsena'),
      facts: statusFacts.value,
      listClass: ['flex max-w-full flex-wrap items-start gap-2.5 lg:shrink-0'],
    });
  }

  if (metaFacts.value.length) {
    groups.push({
      kind: 'meta',
      slot: 'record-facts-meta',
      label: $t('Pagrindinė informacija'),
      facts: metaFacts.value,
      listClass: [
        'flex min-w-0 flex-1 flex-wrap items-start gap-2.5',
        // Push concise metadata flush right opposite status; let longer sets stay left-aligned to avoid ragged wrapped rows.
        statusFacts.value.length && metaFacts.value.length <= 4 ? 'lg:justify-end' : 'lg:justify-start',
      ],
    });
  }

  return groups;
});

const cardClasses = (fact: RecordFact, group: RecordFactGroup) => {
  const role = fact.status?.role ?? fact.tone;

  return [
    'flex min-w-0 max-w-full flex-col self-start rounded-lg border px-3.5 py-2.5 backdrop-blur-sm transition-colors',
    '[.a11y-contrast_&]:backdrop-blur-none',
    group === 'status' ? 'sm:max-w-[22rem]' : 'sm:max-w-[18rem]',
    role && !fact.surfaceClass
      ? [statusRoleFrostedSurface[role], statusRoleParts[role].border]
      : [
          fact.surfaceClass ?? 'bg-card/60 [.a11y-contrast_&]:bg-card',
          fact.borderClass ?? (role ? statusRoleParts[role].border : 'border-border/80'),
        ],
  ];
};
</script>
