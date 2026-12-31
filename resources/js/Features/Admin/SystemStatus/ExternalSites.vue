<template>
  <section data-testid="external-sites" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
      <h2 class="text-lg font-semibold text-foreground">
        {{ $t('sistema.overview.checks.external_sites') }}
      </h2>
      <SectionHeaderAction
        :href="sites.dashboard_url"
        external
        :icon="ExternalLink"
        :label="$t('sistema.external_sites.open')"
      />
    </div>

    <p v-if="sites.state === 'unavailable'" class="text-sm text-status-attention" role="status">
      {{ $t('sistema.external_sites.unavailable') }}
      <template v-if="sites.checked_at">
        {{ $t('sistema.external_sites.last_data', { date: formatNearDate(sites.checked_at) }) }}
      </template>
    </p>

    <ul v-if="sites.monitors.length" class="divide-y divide-border border-y border-border">
      <li
        v-for="monitor in sites.monitors"
        :key="monitor.id"
        class="flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between md:gap-6"
      >
        <div class="flex min-w-0 items-start justify-between gap-3 md:flex-1 md:justify-start">
          <div class="min-w-0 md:order-last">
            <a
              :href="monitor.href"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center font-medium break-words text-foreground u-touch hover:underline"
            >
              {{ monitor.name }}
            </a>
            <p v-if="monitor.address" class="truncate text-sm text-muted-foreground">
              {{ monitor.address.replace(/^https?:\/\//, '') }}
            </p>
          </div>
          <div class="shrink-0 md:w-36">
            <StatusBadge :status="statuses[monitor.status]" />
          </div>
        </div>
        <dl class="grid grid-cols-2 gap-4 text-sm md:w-96 md:shrink-0">
          <div>
            <dt class="text-muted-foreground">{{ $t('sistema.external_sites.uptime') }}</dt>
            <dd class="font-medium text-foreground tabular-nums">
              {{ formatUptime(monitor.uptime) }}
            </dd>
          </div>
          <div>
            <dt class="text-muted-foreground">{{ $t('sistema.external_sites.last_outage') }}</dt>
            <dd class="font-medium text-foreground tabular-nums">
              {{ formatOutage(monitor.last_outage) }}
            </dd>
          </div>
        </dl>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import {
  CircleCheck,
  CircleDashed,
  CirclePause,
  CircleX,
  ExternalLink,
  TriangleAlert,
} from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';

import { SectionHeaderAction, StatusBadge } from '@/Components/Patterns';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { StatusPresentation } from '@/Constants/statusIcons';

export interface ExternalSite {
  id: number;
  name: string;
  address: string | null;
  href: string;
  status: 'up' | 'down' | 'looks_down' | 'paused' | 'unknown';
  last_outage: { started_at: string; seconds: number | null } | null;
  uptime: number | null;
}
export interface ExternalSitesOverview {
  state: 'ok' | 'unavailable';
  checked_at: string | null;
  dashboard_url: string;
  monitors: ExternalSite[];
}

defineProps<{ sites: ExternalSitesOverview }>();

const { formatNearDate } = useDateFormatter();

const statuses: Record<ExternalSite['status'], StatusPresentation> = {
  up: { label: $t('Veikia'), role: 'success', icon: CircleCheck },
  down: { label: $t('Neveikia'), role: 'danger', icon: CircleX },
  looks_down: { label: $t('Reikia dėmesio'), role: 'attention', icon: TriangleAlert },
  paused: { label: $t('radio.paused'), role: 'neutral', icon: CirclePause },
  unknown: { label: $t('Nežinoma'), role: 'neutral', icon: CircleDashed },
};

const formatUptime = (uptime: number | null): string =>
  uptime === null
    ? '—'
    : new Intl.NumberFormat(getActiveLanguage(), {
        style: 'percent',
        maximumFractionDigits: 2,
      }).format(uptime / 100);

const formatDuration = (seconds: number): string => {
  const [value, unit] =
    seconds < 3600
      ? [Math.max(1, Math.round(seconds / 60)), 'minute']
      : seconds < 86400
        ? [seconds / 3600, 'hour']
        : [seconds / 86400, 'day'];

  return new Intl.NumberFormat(getActiveLanguage(), {
    style: 'unit',
    unit,
    unitDisplay: 'short',
    maximumFractionDigits: 1,
  }).format(value);
};

const formatOutage = (outage: ExternalSite['last_outage']): string => {
  if (!outage) return '—';
  const started = formatNearDate(outage.started_at);

  return outage.seconds === null ? started : `${started} · ${formatDuration(outage.seconds)}`;
};
</script>
