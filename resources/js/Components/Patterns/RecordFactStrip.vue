<template>
  <dl
    v-if="facts.length"
    :class="cn(
      'max-md:divide-y max-md:divide-border/60 max-md:rounded-lg max-md:border max-md:border-border/80 max-md:bg-card/60 max-md:backdrop-blur-sm',
      'max-md:[.a11y-contrast_&]:bg-card max-md:[.a11y-contrast_&]:backdrop-blur-none',
      // Equal widths across the whole row, whatever each value's length; a wrapped last row fills up too.
      'md:flex md:flex-wrap md:gap-2.5',
      props.class,
    )"
    data-slot="record-facts"
  >
    <!-- Phones get one card of label/value rows; a card per fact would push the record's content off the first screen. -->
    <div
      v-for="fact in orderedFacts"
      :key="fact.key"
      :class="[
        'min-w-0 px-3.5 py-2.5 max-md:first:rounded-t-[inherit] max-md:last:rounded-b-[inherit]',
        'max-md:grid max-md:grid-cols-[7.5rem_minmax(0,1fr)] max-md:items-baseline max-md:gap-x-3',
        'md:flex md:flex-1 md:basis-44 md:flex-col md:rounded-lg md:border md:backdrop-blur-sm md:[.a11y-contrast_&]:backdrop-blur-none',
        surfaceOf(fact),
      ]"
      :data-fact="fact.key"
      :data-status-role="fact.status?.role ?? fact.tone"
    >
      <dt :class="['text-[11px] font-semibold uppercase tracking-[0.06em] md:leading-none', fact.labelClass ?? 'text-muted-foreground']">
        {{ fact.label }}
      </dt>

      <dd class="min-w-0 text-sm font-medium leading-snug break-words text-foreground md:mt-1.5">
        <slot :name="`fact-${fact.key}`" :fact>
          <span v-if="fact.status" :class="['flex items-center gap-1.5 text-[13px] leading-snug font-semibold', statusRoleParts[fact.status.role].text]">
            <component :is="fact.status.icon" class="size-3.5 shrink-0" aria-hidden="true" />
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
          <span v-if="fact.status && fact.value != null" class="block text-xs leading-snug font-normal text-muted-foreground" data-slot="fact-value">
            {{ fact.value }}
          </span>
          <span v-if="fact.detail" class="block text-xs leading-snug font-normal text-muted-foreground" data-slot="fact-detail">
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

import { statusRoleFrostedSurface, statusRoleParts, type StatusPresentation, type StatusRole } from '@/Constants/statusIcons';
import { safeHref } from '@/Utils/safeHref';
import { cn } from '@/Utils/Shadcn/utils';

type RecordFactSize = 'short' | 'medium' | 'long';

export interface RecordFact {
  key: string;
  label: string;
  value?: string | number | null;
  /** How long the value can get, not how long it is now, so the order is the same on every record of a type. */
  size?: RecordFactSize;
  /** Tints the card in a role without a status word, e.g. who sees the record. */
  tone?: StatusRole;
  /** An identity tint, e.g. whose organ an institution is. */
  surfaceClass?: string;
  borderClass?: string;
  labelClass?: string;
  href?: string;
  /** Opens in a new tab (e.g. the public page); internal hrefs are Inertia visits. */
  external?: boolean;
  /** Tints the card in the role and shows its icon and word. */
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

/** The record's own status leads; the rest go by how long they can get. */
const rank = (fact: RecordFact) => (fact.key === 'status' ? -1 : SIZE_ORDER[fact.size ?? 'medium']);
const orderedFacts = computed(() => [...props.facts].sort((a, b) => rank(a) - rank(b)));

const surfaceOf = (fact: RecordFact) => {
  const role = fact.status?.role ?? fact.tone;

  return role
    ? [statusRoleFrostedSurface[role], statusRoleParts[role].border]
    : [fact.surfaceClass ?? 'md:bg-card/60 md:[.a11y-contrast_&]:bg-card', fact.borderClass ?? 'md:border-border/80'];
};
</script>
