<template>
  <dl
    v-if="facts.length"
    :class="cn(
      'max-md:divide-y max-md:divide-border/60 max-md:rounded-lg max-md:border max-md:border-border/80 max-md:bg-card/60 max-md:backdrop-blur-sm',
      'max-md:[.a11y-contrast_&]:bg-card max-md:[.a11y-contrast_&]:backdrop-blur-none',
      'md:flex md:flex-wrap md:items-stretch md:gap-2.5',
      props.class,
    )"
    data-slot="record-facts"
  >
    <!-- Phones get one card of label/value rows; a card per fact would push the record's content off the first screen. -->
    <div
      v-for="fact in orderedFacts"
      :key="fact.key"
      :class="[
        'min-w-0 px-3.5 py-2.5',
        'max-md:grid max-md:grid-cols-[7.5rem_minmax(0,1fr)] max-md:items-baseline max-md:gap-x-3',
        'md:flex md:max-w-full md:flex-col md:rounded-lg md:border md:border-border/80 md:bg-card/60 md:backdrop-blur-sm',
        'md:[.a11y-contrast_&]:bg-card md:[.a11y-contrast_&]:backdrop-blur-none',
        fact.size !== 'long' && 'md:max-w-[22rem]',
      ]"
      :data-fact="fact.key"
      :data-status-role="fact.status?.role"
    >
      <dt :class="['text-[11px] font-semibold uppercase tracking-[0.06em] md:leading-none', fact.labelClass ?? 'text-muted-foreground']">
        {{ fact.label }}
      </dt>

      <dd class="min-w-0 text-sm font-medium leading-snug break-words text-foreground md:mt-1.5">
        <slot :name="`fact-${fact.key}`" :fact>
          <span v-if="fact.status" :class="['flex items-center gap-1.5 font-semibold', statusRoleParts[fact.status.role].text]">
            <component :is="fact.status.icon" class="size-4 shrink-0" aria-hidden="true" />
            {{ $t(fact.status.label) }}
          </span>
          <a
            v-else-if="safeHref(fact.href) && fact.external"
            :href="safeHref(fact.href)"
            target="_blank"
            rel="noopener noreferrer"
            :class="FACT_LINK_CLASS"
          >
            {{ fact.value }}
          </a>
          <Link v-else-if="safeHref(fact.href)" :href="safeHref(fact.href)" :class="FACT_LINK_CLASS">
            {{ fact.value }}
          </Link>
          <span v-else>{{ fact.value }}</span>
          <!-- A status names the state; its value (when it happened) still has to be readable. -->
          <span v-if="fact.status && fact.value != null" class="mt-0.5 block text-xs font-normal text-muted-foreground" data-slot="fact-value">
            {{ fact.value }}
          </span>
          <span v-if="fact.detail" class="mt-0.5 block text-xs font-normal text-muted-foreground" data-slot="fact-detail">
            {{ fact.detail }}
          </span>
        </slot>
      </dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
import { computed, type HTMLAttributes } from 'vue';
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';

import { statusRoleParts, type StatusPresentation } from '@/Constants/statusIcons';
import { safeHref } from '@/Utils/safeHref';
import { cn } from '@/Utils/Shadcn/utils';

export type RecordFactSize = 'short' | 'medium' | 'long';

export interface RecordFact {
  key: string;
  label: string;
  value?: string | number | null;
  /** How long the value can get, not how long it is now, so the order is the same on every record of a type. */
  size?: RecordFactSize;
  labelClass?: string;
  href?: string;
  /** Opens in a new tab (e.g. the public page); internal hrefs are Inertia visits. */
  external?: boolean;
  /** A secondary state, e.g. a sync. The record's own status belongs under its title. */
  status?: StatusPresentation;
  /** A quiet line under the value, e.g. what it rests on. */
  detail?: string | null;
}

const props = defineProps<{
  facts: RecordFact[];
  class?: HTMLAttributes['class'];
}>();

const FACT_LINK_CLASS = 'text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand';

const SIZE_ORDER: Record<RecordFactSize, number> = { short: 0, medium: 1, long: 2 };

const orderedFacts = computed(() => [...props.facts].sort((a, b) =>
  SIZE_ORDER[a.size ?? 'medium'] - SIZE_ORDER[b.size ?? 'medium']));
</script>
