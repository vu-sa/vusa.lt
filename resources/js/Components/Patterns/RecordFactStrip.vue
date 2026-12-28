<template>
  <dl
    v-if="facts.length"
    :class="
      cn(
        density === 'compact'
          ? 'flex flex-wrap gap-2'
          : [
              'max-md:divide-y max-md:divide-border/60 max-md:u-panel',
              // Equal widths across the whole row, whatever each value's length; a wrapped last row fills up too.
              'md:flex md:flex-wrap md:gap-2.5',
            ],
        props.class,
      )
    "
    data-slot="record-facts"
  >
    <!-- Phones get one card of label/value rows; a card per fact would push the record's content off the first screen. -->
    <div
      v-for="fact in orderedFacts"
      :key="fact.key"
      :class="[
        density === 'compact'
          ? fact.plain
            ? 'flex min-h-9 max-w-full min-w-0 items-center px-1.5 py-1.5'
            : 'flex min-h-9 max-w-full min-w-0 items-center rounded-lg border px-3 py-1.5 backdrop-blur-sm [.a11y-contrast_&]:backdrop-blur-none'
          : [
              'min-w-0 px-3.5 py-2.5 max-md:first:rounded-t-[inherit] max-md:last:rounded-b-[inherit]',
              'max-md:grid max-md:grid-cols-[7.5rem_minmax(0,1fr)] max-md:items-baseline max-md:gap-x-3',
              'md:flex md:flex-1 md:basis-44 md:flex-col md:rounded-lg md:border md:backdrop-blur-sm md:[.a11y-contrast_&]:backdrop-blur-none',
            ],
        fact.plain ? undefined : surfaceOf(fact),
      ]"
      :data-fact="fact.key"
      :data-status-role="fact.status?.role ?? fact.tone"
    >
      <dt
        :class="
          density === 'compact'
            ? 'sr-only'
            : 'text-2xs u-caps text-muted-foreground md:leading-none'
        "
      >
        {{ fact.label }}
      </dt>

      <dd
        :class="[
          'min-w-0 leading-snug font-medium break-words text-foreground',
          density === 'compact' ? 'text-[13px]' : 'text-sm md:mt-1',
        ]"
      >
        <slot :name="`fact-${fact.key}`" :fact>
          <span v-if="density === 'compact'" class="flex items-center gap-2">
            <component
              :is="fact.status?.icon ?? fact.icon"
              v-if="fact.status || fact.icon"
              :class="[
                'size-4 shrink-0',
                fact.status ? statusRoleParts[fact.status.role].text : 'text-muted-foreground',
              ]"
              aria-hidden="true"
            />
            <!-- Icon and colour carry the state; when a detail reads on its own, the word stays for screen readers. -->
            <span class="min-w-0">
              <span
                v-if="fact.status"
                :class="
                  fact.detail
                    ? 'sr-only'
                    : [statusRoleParts[fact.status.role].text, 'font-semibold']
                "
                >{{ $t(fact.status.label) }}{{ fact.detail ? '. ' : '' }}</span
              >
              <span
                v-if="fact.status && !fact.detail && fact.value != null"
                class="mx-1.5 text-muted-foreground"
                aria-hidden="true"
                >·</span
              >
              <template v-for="(part, index) in detailParts(fact)" :key="index"
                ><Link v-if="part.href" :href="part.href" :class="DETAIL_LINK_CLASS">{{
                  part.text
                }}</Link><template v-else>{{ part.text }}</template></template
              >
            </span>
          </span>
          <span
            v-else-if="fact.status"
            :class="[
              'flex items-center gap-1.5 text-[13px] leading-snug font-semibold',
              statusRoleParts[fact.status.role].text,
            ]"
          >
            <component :is="fact.status.icon" class="size-3.5 shrink-0" aria-hidden="true" />
            {{ $t(fact.status.label) }}
          </span>
          <a
            v-else-if="safeHref(fact.href) && fact.external"
            :href="safeHref(fact.href)"
            target="_blank"
            rel="noopener noreferrer"
            :class="[FACT_LINK_CLASS, 'inline-flex items-center gap-1.5']"
          >
            <span>{{ fact.value }}</span>
            <ExternalLink
              class="size-3.5 shrink-0"
              aria-hidden="true"
              data-slot="external-link-icon"
            />
          </a>
          <Link
            v-else-if="safeHref(fact.href)"
            :href="safeHref(fact.href)"
            :class="FACT_LINK_CLASS"
          >
            {{ fact.value }}
          </Link>
          <span v-else>{{ fact.value }}</span>
          <template v-if="density === 'default'">
            <!-- A status names the state; its value (when it happened) still has to be readable. -->
            <span
              v-if="fact.status && fact.value != null"
              class="mt-0.5 block text-xs leading-snug font-normal text-muted-foreground"
              data-slot="fact-value"
            >
              {{ fact.value }}
            </span>
            <span
              v-if="fact.detail"
              class="mt-0.5 block text-xs leading-snug font-normal text-muted-foreground"
              data-slot="fact-detail"
            >
              {{ fact.detail }}
            </span>
          </template>
        </slot>
      </dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, type Component, type HTMLAttributes } from 'vue';

import {
  statusRoleFrostedSurface,
  statusRoleParts,
  type StatusPresentation,
  type StatusRole,
} from '@/Constants/statusIcons';
import { safeHref } from '@/Utils/safeHref';
import { cn } from '@/Utils/Shadcn/utils';

type RecordFactSize = 'short' | 'medium' | 'long';

export interface RecordFact {
  key: string;
  label: string;
  value?: string | number | null;
  /** Leads the value in a compact card, which shows no label. */
  icon?: Component;
  /** How long the value can get, not how long it is now, so the order is the same on every record of a type. */
  size?: RecordFactSize;
  /** Tints the card in a role without a status word, e.g. who sees the record. */
  tone?: StatusRole;
  /** Renders as plain inline text in a compact strip — no card border or surface. */
  plain?: boolean;
  href?: string;
  /** Opens in a new tab (e.g. the public page); internal hrefs are Inertia visits. */
  external?: boolean;
  /** Tints the card in the role and shows its icon and word. */
  status?: StatusPresentation;
  /** A quiet line under the value, e.g. what it rests on. */
  detail?: string | null;
  /** Links the part of `detail` that reads as `text`, in a compact card. */
  detailLink?: { text: string; href: string } | null;
}

const props = withDefaults(
  defineProps<{
    facts: RecordFact[];
    /** 'compact': one-line cards as wide as their content, labelled for screen readers only. */
    density?: 'default' | 'compact';
    class?: HTMLAttributes['class'];
  }>(),
  {
    density: 'default',
    class: undefined,
  },
);

const FACT_LINK_CLASS =
  'text-brand underline decoration-brand/40 underline-offset-4 hover:decoration-brand';

/** Underlined only: the card's tint already carries the colour. */
const DETAIL_LINK_CLASS =
  'relative underline decoration-foreground/40 underline-offset-4 before:absolute before:-inset-y-3 before:inset-x-0 hover:decoration-foreground';

const SIZE_ORDER: Record<RecordFactSize, number> = { short: 0, medium: 1, long: 2 };

/** The record's own status leads; the rest go by how long they can get. */
const rank = (fact: RecordFact) => (fact.key === 'status' ? -1 : SIZE_ORDER[fact.size ?? 'medium']);
const orderedFacts = computed(() => [...props.facts].sort((a, b) => rank(a) - rank(b)));

const detailParts = (
  fact: RecordFact,
): { text: string | number | null | undefined; href?: string }[] => {
  const href = safeHref(fact.detailLink?.href);
  const [before, ...after] =
    fact.detail && fact.detailLink?.text ? fact.detail.split(fact.detailLink.text) : [];

  return href && fact.detailLink && after.length
    ? [
        { text: before },
        { text: fact.detailLink.text, href },
        { text: after.join(fact.detailLink.text) },
      ]
    : [{ text: fact.detail ?? fact.value }];
};

const surfaceOf = (fact: RecordFact) => {
  const role = fact.status?.role ?? fact.tone;

  return role
    ? [statusRoleFrostedSurface[role], statusRoleParts[role].border]
    : props.density === 'compact'
      ? 'u-panel-ground border-border/80'
      : 'md:u-panel-ground md:border-border/80';
};
</script>
