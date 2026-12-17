<template>
  <div class="flex flex-col gap-4" data-slot="traffic-sources">
    <p v-if="shares.length === 0" class="text-sm text-muted-foreground">
      {{ $t('analytics.sources.empty') }}
    </p>

    <template v-else>
      <p :class="compact ? 'sr-only' : 'text-sm text-muted-foreground'" data-testid="sources-summary">
        {{ summary }}
      </p>

      <div class="flex h-3 w-full overflow-hidden rounded-xs" aria-hidden="true" data-slot="traffic-sources-bar">
        <span
          v-for="share in shares"
          :key="share.group"
          :class="['h-full border-y border-r first:border-l', chartTones[share.tone].swatch]"
          :style="{ width: `${(share.visitors / totalVisitors) * 100}%` }"
        />
      </div>

      <ul :class="['grid gap-x-6 gap-y-1.5 text-sm', compact ? 'grid-cols-1' : 'sm:grid-cols-2']" data-slot="traffic-sources-legend">
        <li v-for="share in visibleShares" :key="share.group" class="flex items-center justify-between gap-3">
          <span class="flex min-w-0 items-center gap-2">
            <span :class="['inline-block size-2.5 shrink-0 border', chartTones[share.tone].swatch]" aria-hidden="true" />
            <span class="truncate">{{ $t(`analytics.sources.groups.${share.group}`) }}</span>
          </span>
          <span class="shrink-0 tabular-nums text-muted-foreground">
            <span class="font-medium text-foreground">{{ share.share }}%</span>
            · {{ share.visitors }}
          </span>
        </li>
      </ul>

      <div v-if="referrers.length > 0" class="flex flex-col gap-1.5">
        <h4 class="text-xs font-medium text-muted-foreground">
          {{ $t('analytics.sources.referrers') }}
        </h4>
        <ol class="divide-y divide-border border-y border-border text-sm" data-slot="traffic-referrers">
          <li v-for="referrer in referrers" :key="referrer.domain" class="flex items-center justify-between gap-4 py-1.5">
            <span class="truncate">{{ referrer.domain }}</span>
            <span class="shrink-0 tabular-nums">{{ referrer.visitors }}</span>
          </li>
        </ol>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { chartTones } from '@/Components/Statistics/chartTones';
import type { AnalyticsSources } from '@/Types/api.d';

import { groupChannels, leadingChannel } from './trafficSources';

const props = withDefaults(defineProps<{
  sources: AnalyticsSources;
  /** Edit-page aside: top groups only, no visible sentence (the bar and legend carry it). */
  compact?: boolean;
  referrerLimit?: number;
}>(), {
  referrerLimit: 8,
});

const COMPACT_GROUPS = 3;

const shares = computed(() => groupChannels(props.sources.channels));
const totalVisitors = computed(() => shares.value.reduce((sum, share) => sum + share.visitors, 0));
const visibleShares = computed(() => (props.compact ? shares.value.slice().sort((a, b) => b.visitors - a.visitors).slice(0, COMPACT_GROUPS) : shares.value));
const referrers = computed(() => props.sources.referrers.slice(0, props.referrerLimit));

const summary = computed(() => {
  const leader = leadingChannel(shares.value);

  return leader
    ? $t('analytics.sources.summary', { group: $t(`analytics.sources.groups.${leader.group}`).toLowerCase(), share: String(leader.share) })
    : '';
});
</script>
