<template>
  <Dialog :open="isOpen" @update:open="$emit('update:is-open', $event)">
    <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl lg:max-w-3xl xl:max-w-4xl">
      <DialogHeader>
        <DialogTitle class="flex items-center gap-2">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            class="h-5 w-5 text-muted-foreground"
            viewBox="0 0 20 20"
            fill="currentColor"
          >
            <path
              fill-rule="evenodd"
              d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
              clip-rule="evenodd"
            />
          </svg>
          {{ $t('Laiko juostos legenda') }}
        </DialogTitle>
        <DialogDescription>
          {{ $t('Susipažink su laiko juostos simboliais ir jų reikšmėmis') }}
        </DialogDescription>
      </DialogHeader>

      <div class="space-y-6 py-4">
        <!-- Sections flow into balanced columns, so a long one does not leave a gap beside it. -->
        <div class="gap-x-10 lg:columns-2" data-slot="gantt-legend-sections">
          <!-- Meetings Section -->
          <div class="mb-6 break-inside-avoid space-y-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
              <component :is="MeetingIcon" class="h-4 w-4" />
              {{ $t('Posėdžiai') }}
            </h3>
            <div class="grid gap-2 pl-6" data-slot="gantt-legend-meeting-statuses">
              <div
                v-for="entry in meetingStatusEntries"
                :key="entry.key"
                class="flex items-center gap-3"
              >
                <svg viewBox="0 0 20 20" class="size-4 shrink-0" aria-hidden="true">
                  <path :d="entry.path" :fill="entry.color" />
                  <g v-if="entry.mark" transform="translate(9 9)">
                    <circle
                      cx="5.5"
                      cy="5.5"
                      r="5.5"
                      :fill="entry.color"
                      :stroke="colors.meetingMarkInk"
                    />
                    <path
                      :d="entry.mark"
                      fill="none"
                      :stroke="colors.meetingMarkInk"
                      stroke-width="4"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      transform="scale(0.4583)"
                    />
                  </g>
                </svg>
                <div>
                  <span class="text-sm font-medium">{{ entry.label }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ entry.hint }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-6 break-inside-avoid space-y-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
              <component :is="MeetingIcon" class="h-4 w-4" />
              {{ $t('visak.gantt.legend.types') }}
            </h3>
            <div class="grid gap-2 pl-6">
              <div
                v-for="entry in meetingTypeEntries"
                :key="entry.key"
                class="flex items-center gap-3"
              >
                <svg viewBox="0 0 20 20" class="size-4 shrink-0" aria-hidden="true">
                  <path :d="entry.path" :fill="colors.meetingComplete" />
                </svg>
                <span class="text-sm">{{ entry.label }}</span>
              </div>
            </div>
          </div>

          <!-- Coverage Section -->
          <div class="mb-6 break-inside-avoid space-y-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
              <component :is="Bell" class="h-4 w-4" />
              {{ $t('Atstovavimo padengimas') }}
            </h3>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <div class="flex shrink-0 items-center">
                  <CalendarOff class="h-3 w-3 text-status-attention" />
                  <span class="relative h-3 w-4 overflow-hidden border border-status-attention/40">
                    <svg class="absolute inset-0 h-full w-full" preserveAspectRatio="none">
                      <pattern
                        id="legend-checkin-stripes"
                        patternUnits="userSpaceOnUse"
                        width="3"
                        height="3"
                        patternTransform="rotate(-45)"
                      >
                        <rect width="3" height="3" fill="transparent" />
                        <line
                          x1="0"
                          y1="0"
                          x2="0"
                          y2="3"
                          stroke="currentColor"
                          stroke-width="1.5"
                          class="text-status-attention/30"
                        />
                      </pattern>
                      <rect width="100%" height="100%" fill="url(#legend-checkin-stripes)" />
                    </svg>
                  </span>
                  <CalendarOff class="h-3 w-3 text-status-attention" />
                </div>
                <div>
                  <span class="text-sm font-medium">{{ $t('Pranešimas apie nebuvimą') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{
                      $t('Laikotarpis, kai institucija neturi posėdžių ir buvo pranešta apie tai')
                    }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <div
                  class="h-3 w-6 shrink-0 border"
                  :style="{
                    background: colors.safetyBandFlat,
                    borderColor: colors.safetyBandStroke,
                  }"
                />
                <div>
                  <span class="text-sm font-medium">{{ $t('Saugumo zona') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{
                      $t(
                        'Pusė institucijos periodiškumo prieš ir po posėdžio, kai atstovavimas laikomas padengtu',
                      )
                    }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-6 break-inside-avoid space-y-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
              <MailQuestion class="size-4" aria-hidden="true" />
              {{ $t('activity_requests.gantt.legend_title') }}
            </h3>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <span
                  class="flex h-4 w-8 shrink-0 items-center justify-center border border-dashed border-status-info bg-status-info/12"
                >
                  <MailQuestion class="size-3 bg-background text-status-info" aria-hidden="true" />
                </span>
                <div>
                  <span class="text-sm font-medium">{{
                    $t('activity_requests.campaigns.activity_confirmation')
                  }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('activity_requests.gantt.legend_confirmation') }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <span class="relative shrink-0">
                  <svg viewBox="0 0 20 20" class="size-4" aria-hidden="true">
                    <path :d="icons.filled" :fill="colors.activityRequest" />
                  </svg>
                  <MailQuestion
                    class="absolute -top-1.5 -right-1.5 size-2.5 bg-background text-status-info"
                    aria-hidden="true"
                  />
                </span>
                <div>
                  <span class="text-sm font-medium">{{
                    $t('activity_requests.campaigns.missing_meetings')
                  }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('activity_requests.gantt.legend_records') }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Institution Indicators Section -->
          <div class="mb-6 break-inside-avoid space-y-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
              <component :is="InstitutionIcon" class="h-4 w-4" />
              {{ $t('Institucijų indikatoriai') }}
            </h3>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <Globe class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                <div>
                  <span class="text-sm font-medium">{{ $t('Vieši posėdžiai') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Institucija, kurios posėdžiai yra viešai prieinami') }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <Link2 class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                <div>
                  <span class="text-sm font-medium">{{ $t('Susijusi institucija') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Institucija, kurios veikla susijusi su tavo institucijomis') }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Duty Members Section -->
          <div class="mb-6 break-inside-avoid space-y-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
              <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-4 w-4"
                viewBox="0 0 20 20"
                fill="currentColor"
              >
                <path
                  fill-rule="evenodd"
                  d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"
                  clip-rule="evenodd"
                />
              </svg>
              {{ $t('Nariai') }}
            </h3>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <div class="flex -space-x-1">
                  <span
                    class="inline-block h-4 w-4 shrink-0 rounded-full bg-muted ring-1 ring-input"
                  />
                  <span
                    class="inline-block h-4 w-4 shrink-0 rounded-full bg-muted ring-1 ring-input"
                  />
                </div>
                <div>
                  <span class="text-sm font-medium">{{ $t('Nario pradžia') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Atstovo pareigų pradžios data institucijoje') }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <div class="relative h-4 w-6 shrink-0 overflow-hidden">
                  <svg class="absolute inset-0 h-full w-full" preserveAspectRatio="none">
                    <pattern
                      id="legend-stripes"
                      patternUnits="userSpaceOnUse"
                      width="4"
                      height="4"
                      patternTransform="rotate(45)"
                    >
                      <rect width="4" height="4" fill="currentColor" class="text-muted" />
                      <line
                        x1="0"
                        y1="0"
                        x2="0"
                        y2="4"
                        stroke="currentColor"
                        stroke-width="2"
                        class="text-status-danger/30"
                      />
                    </pattern>
                    <rect width="100%" height="100%" fill="url(#legend-stripes)" />
                  </svg>
                </div>
                <div>
                  <span class="text-sm font-medium">{{ $t('Be aktyvių narių') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Laikotarpis, kai institucija neturėjo aktyvių atstovų') }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Time Indicators Section -->
          <div class="mb-6 break-inside-avoid space-y-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
              <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-4 w-4"
                viewBox="0 0 20 20"
                fill="currentColor"
              >
                <path
                  fill-rule="evenodd"
                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z"
                  clip-rule="evenodd"
                />
              </svg>
              {{ $t('Laiko indikatoriai') }}
            </h3>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <span class="inline-block h-5 w-0.5 shrink-0 bg-brand" />
                <div>
                  <span class="text-sm font-medium">{{ $t('Šiandienos linija') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Vertikali linija, rodanti dabartinę datą') }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <span
                  class="inline-block h-5 w-0.5 shrink-0"
                  style="
                    background: repeating-linear-gradient(
                      to bottom,
                      var(--muted-foreground) 0px,
                      var(--muted-foreground) 3px,
                      transparent 3px,
                      transparent 6px
                    );
                  "
                />
                <div>
                  <span class="text-sm font-medium">{{ $t('Centro linija') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Rodo, kokią datą matai ekrano centre') }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Vacation Periods Section -->
          <div class="mb-6 break-inside-avoid space-y-3">
            <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
              <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-4 w-4"
                viewBox="0 0 20 20"
                fill="currentColor"
              >
                <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
              </svg>
              {{ $t('Atostogų periodai') }}
            </h3>
            <div class="grid gap-2 pl-6 sm:grid-cols-3">
              <div class="flex items-center gap-3">
                <span
                  class="inline-block h-4 w-6 shrink-0 border"
                  :style="{
                    background: colors.vacationSummer,
                    borderColor: colors.vacationSummerStroke,
                  }"
                />
                <div>
                  <span class="text-sm font-medium">{{ $t('Vasara') }}</span>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <span
                  class="inline-block h-4 w-6 shrink-0 border"
                  :style="{
                    background: colors.vacationWinter,
                    borderColor: colors.vacationWinterStroke,
                  }"
                />
                <div>
                  <span class="text-sm font-medium">{{ $t('Žiema') }}</span>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <span
                  class="inline-block h-4 w-6 shrink-0 border"
                  :style="{
                    background: colors.vacationEaster,
                    borderColor: colors.vacationEasterStroke,
                  }"
                />
                <div>
                  <span class="text-sm font-medium">{{ $t('Velykos') }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Keyboard Shortcuts Section -->
        <div class="space-y-3 bg-(--inset) p-4">
          <h3 class="flex items-center gap-2 text-sm font-semibold text-foreground">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              class="h-4 w-4"
              viewBox="0 0 20 20"
              fill="currentColor"
            >
              <path
                fill-rule="evenodd"
                d="M3 5a2 2 0 012-2h10a2 2 0 012 2v8a2 2 0 01-2 2h-2.22l.123.489.804.804A1 1 0 0113 18H7a1 1 0 01-.293-1.707l.804-.804L7.22 15H5a2 2 0 01-2-2V5zm5.771 7H5V5h10v7H8.771z"
                clip-rule="evenodd"
              />
            </svg>
            {{ $t('Klaviatūros spartieji klavišai') }}
          </h3>
          <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <div class="flex items-center gap-2 text-sm">
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold">←</kbd>
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold">→</kbd>
              <span class="text-muted-foreground">{{ $t('Slinkti savaitę') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold"
                >Shift</kbd
              >
              <span class="text-muted-foreground">+</span>
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold">←</kbd>
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold">→</kbd>
              <span class="text-muted-foreground">{{ $t('Slinkti mėnesį') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold">↑</kbd>
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold">↓</kbd>
              <span class="text-muted-foreground">{{ $t('Slinkti vertikaliai') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold">+</kbd>
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold">-</kbd>
              <span class="text-muted-foreground">{{ $t('Keisti mastelį') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold"
                >Home</kbd
              >
              <span class="text-muted-foreground">{{ $t('Eiti į šiandien') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold"
                >PgUp</kbd
              >
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold"
                >PgDn</kbd
              >
              <span class="text-muted-foreground">{{ $t('Slinkti 3 mėnesius') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="rounded-sm border bg-background px-2 py-0.5 text-xs font-semibold"
                >Shift</kbd
              >
              <span class="text-muted-foreground">+</span>
              <span class="text-muted-foreground">{{ $t('vilkimas') }}</span>
              <span class="text-muted-foreground">{{ $t('Sukurti pranešimą apie nebuvimą') }}</span>
            </div>
          </div>
        </div>

        <!-- Interaction Tips -->
        <div class="space-y-2 bg-(--inset) p-3">
          <h3 class="text-sm font-semibold text-foreground">
            {{ $t('Patarimai') }}
          </h3>
          <ul
            class="list-disc columns-1 gap-6 space-y-1 pl-4 text-xs text-muted-foreground sm:columns-2"
          >
            <li>{{ $t('Paspausk ant susitikimo taško, kad peržiūrėtum susitikimo detales') }}</li>
            <li>{{ $t('Paspausk ant tuščios vietos eilutėje, kad sukurtum naują susitikimą') }}</li>
            <li>
              {{ $t('Naudok mastelio slankiklį, kad priartintum ar atitolintum laiko juostą') }}
            </li>
            <li>{{ $t('Slink horizontaliai, kad naršytum per laikotarpius') }}</li>
          </ul>
        </div>
      </div>

      <DialogFooter>
        <Button variant="outline" @click="$emit('update:is-open', false)">
          {{ $t('common.close') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { Bell, Globe, Link2, CalendarOff, MailQuestion } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { InstitutionIcon, MeetingIcon } from '@/Components/icons';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { meetingAlignmentStatuses, meetingCompletionStatuses } from '@/Constants/statuses';
import { entityText } from '@/Utils/entityText';

import { ganttColors as colors } from './ganttColors';
import { MEETING_ICON_PATHS, VOTE_MARK_PATHS } from './renderers/renderMeetings';

defineProps<{
  isOpen: boolean;
}>();

const icons = MEETING_ICON_PATHS['in-person'];

/** In the order the chart decides a meeting's colour (renderMeetings), with the tooltip's status words. */
const meetingStatusEntries = computed(
  (): {
    key: string;
    path: string;
    color: string;
    mark?: string;
    label: string;
    hint: string;
  }[] => [
    {
      key: 'aligned',
      path: icons.filled,
      color: colors.meetingAligned,
      mark: VOTE_MARK_PATHS.all_match,
      label: $t(meetingAlignmentStatuses.all_match.label),
      hint: $t('visak.gantt.legend.aligned_hint'),
    },
    {
      key: 'mixed',
      path: icons.filled,
      color: colors.meetingMixed,
      mark: VOTE_MARK_PATHS.mixed,
      label: $t(meetingAlignmentStatuses.mixed.label),
      hint: $t('visak.gantt.legend.mixed_hint'),
    },
    {
      key: 'misaligned',
      path: icons.filled,
      color: colors.meetingMisaligned,
      mark: VOTE_MARK_PATHS.all_mismatch,
      label: $t(meetingAlignmentStatuses.all_mismatch.label),
      hint: $t('visak.gantt.legend.misaligned_hint'),
    },
    {
      key: 'complete',
      path: icons.filled,
      color: colors.meetingComplete,
      label: $t(meetingCompletionStatuses.complete.label),
      hint: $t('visak.gantt.legend.complete_hint'),
    },
    {
      key: 'incomplete',
      path: icons.filled,
      color: colors.meetingIncomplete,
      label: $t(meetingCompletionStatuses.incomplete.label),
      hint: $t('visak.gantt.legend.incomplete_hint'),
    },
    {
      key: 'no-items',
      path: icons.regular,
      color: colors.meetingNoItems,
      label: $t(meetingCompletionStatuses.no_items.label),
      hint: entityText('empty', 'agendaItem'),
    },
    {
      key: 'no-access',
      path: icons.filled,
      color: colors.meetingUnauthorized,
      label: $t('Nėra prieigos'),
      hint: $t('visak.gantt.legend.no_access_hint'),
    },
  ],
);

const meetingTypeEntries = [
  {
    key: 'in-person',
    path: MEETING_ICON_PATHS['in-person'].filled,
    label: $t('visak.gantt.legend.in_person'),
  },
  { key: 'remote', path: MEETING_ICON_PATHS.remote.filled, label: $t('visak.gantt.legend.remote') },
  { key: 'email', path: MEETING_ICON_PATHS.email.filled, label: $t('visak.gantt.legend.email') },
];

defineEmits<{
  'update:is-open': [value: boolean];
}>();
</script>
