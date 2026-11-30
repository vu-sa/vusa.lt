<template>
  <OverviewSection
    variant="home"
    content-ruled
    :title="$t('reservations.record.details')"
    :icon="ClipboardList"
    data-slot="reservation-details-aside"
  >
    <div class="divide-y divide-border/60 rounded-md border border-border">
      <div class="space-y-1 p-4">
        <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
          {{ $t('Laikotarpis') }}
        </p>
        <p class="text-sm font-medium text-foreground">
          {{ dateSpan.primary }}
        </p>
        <p class="text-xs text-muted-foreground tabular-nums">
          {{ periodMeta }}
        </p>
      </div>

      <div class="space-y-3 p-4" data-slot="reservation-participants">
        <div class="flex items-center justify-between gap-2">
          <p class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
            {{ $t('reservations.show.participants') }}
            <span v-if="users.length" class="ml-1 font-normal tabular-nums">({{ users.length }})</span>
          </p>
          <SectionHeaderAction
            v-if="canAddUsers"
            :label="$t('Pridėti')"
            data-testid="aside-add-participant"
            @click="emit('add-user')"
          />
        </div>

        <ul v-if="users.length" class="space-y-2.5">
          <li
            v-for="participant in users"
            :key="participant.id"
            class="flex items-start gap-2.5"
            data-slot="reservation-participant-row"
          >
            <UserAvatar :user="participant" size="xs" class="mt-0.5 shrink-0" />
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-medium text-foreground">
                {{ participant.name }}
              </p>
              <div
                v-if="participant.email || participant.phone"
                class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-muted-foreground"
              >
                <a
                  v-if="participant.email"
                  :href="`mailto:${participant.email}`"
                  :class="[CONTACT_LINK_CLASS, 'truncate']"
                >
                  {{ participant.email }}
                </a>
                <a
                  v-if="participant.phone"
                  :href="`tel:${participant.phone}`"
                  :class="[CONTACT_LINK_CLASS, 'whitespace-nowrap tabular-nums']"
                >
                  {{ participant.phone }}
                </a>
              </div>
            </div>
          </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
          —
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-xs">
        <a
          :href="statusesHref"
          target="_blank"
          rel="noopener noreferrer"
          :class="HELP_LINK_CLASS"
        >
          <Info class="size-3.5" aria-hidden="true" />
          {{ $t('reservations.record.status_guide') }}
        </a>
        <a
          :href="rulesHref"
          target="_blank"
          rel="noopener noreferrer"
          :class="HELP_LINK_CLASS"
        >
          {{ $t('reservations.overview.rules') }}
        </a>
      </div>
    </div>
  </OverviewSection>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { ClipboardList, Info } from '@lucide/vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { OverviewSection, SectionHeaderAction } from '@/Components/Patterns';
import { useDocsHref } from '@/Composables/useDocsHref';
import { formatEventDateSpan, parseDate } from '@/Utils/dateTime';

import type { ReservationRecordUser } from './types';

const CONTACT_LINK_CLASS = [
  'inline-flex items-center underline decoration-border underline-offset-4',
  'hover:text-foreground hover:decoration-foreground pointer-coarse:min-h-11',
].join(' ');

const HELP_LINK_CLASS = [
  'inline-flex items-center gap-1 text-muted-foreground underline decoration-border underline-offset-4',
  'hover:text-foreground hover:decoration-foreground pointer-coarse:min-h-11',
].join(' ');

const props = defineProps<{
  startTime: string;
  endTime: string;
  users: ReservationRecordUser[];
  isUnresolved: boolean;
  canAddUsers: boolean;
}>();

const emit = defineEmits<{
  'add-user': [];
}>();

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

const statusesHref = useDocsHref('/rezervacijos/rezervacijos#busenos');
const rulesHref = useDocsHref('/rezervacijos/rezervacijos#susitarimai');

const dateSpan = computed(() =>
  formatEventDateSpan(props.startTime, props.endTime, { locale: locale.value }),
);

const durationLabel = computed(() => {
  const start = parseDate(props.startTime)?.getTime();
  const end = parseDate(props.endTime)?.getTime();

  if (start === undefined || end === undefined) {
    return null;
  }

  const hours = Math.max(1, Math.round((end - start) / (1000 * 60 * 60)));

  if (hours < 24) {
    return $tChoice('reservations.record.duration_hours', hours, { count: String(hours) });
  }

  const days = Math.max(1, Math.round(hours / 24));

  return $tChoice('reservations.record.duration_days', days, { count: String(days) });
});

/** Overdue is already stated in the page's top `#alert` callout — never repeat it here. */
const nonOverdueTimingCue = computed<string | null>(() => {
  if (props.isUnresolved) {
    return null;
  }

  const now = Date.now();
  const start = parseDate(props.startTime)?.getTime();
  const end = parseDate(props.endTime)?.getTime();

  if (start === undefined || end === undefined) {
    return null;
  }

  if (now > end) {
    return $t('reservations.record.timing_ended');
  }

  if (now >= start && now <= end) {
    return $t('reservations.record.timing_ongoing');
  }

  const daysUntil = Math.ceil((start - now) / (1000 * 60 * 60 * 24));

  return daysUntil <= 1
    ? $t('reservations.record.timing_starts_soon')
    : $tChoice('reservations.record.timing_starts_in', daysUntil, { count: String(daysUntil) });
});

const periodMeta = computed(() =>
  [dateSpan.value.secondary, durationLabel.value, nonOverdueTimingCue.value].filter(Boolean).join(' · '),
);
</script>
