<template>
  <Dialog :open="isOpen" @update:open="$emit('update:is-open', $event)">
    <DialogContent class="sm:max-w-2xl lg:max-w-3xl xl:max-w-4xl max-h-[90vh] overflow-y-auto">
      <DialogHeader>
        <DialogTitle class="flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-muted-foreground" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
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
            <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
              <component :is="MeetingIcon" class="h-4 w-4" />
              {{ $t('Posėdžiai') }}
            </h4>
            <div class="grid gap-2 pl-6" data-slot="gantt-legend-meeting-statuses">
              <div v-for="entry in meetingStatusEntries" :key="entry.key" class="flex items-center gap-3">
                <svg viewBox="0 0 20 20" class="size-4 shrink-0" aria-hidden="true">
                  <path :d="entry.path" :fill="entry.color" />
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
            <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
              <component :is="MeetingIcon" class="h-4 w-4" />
              {{ $t('visak.gantt.legend.types') }}
            </h4>
            <div class="grid gap-2 pl-6">
              <div v-for="entry in meetingTypeEntries" :key="entry.key" class="flex items-center gap-3">
                <svg viewBox="0 0 20 20" class="size-4 shrink-0" aria-hidden="true">
                  <path :d="entry.path" :fill="colors.meetingComplete" />
                </svg>
                <span class="text-sm">{{ entry.label }}</span>
              </div>
            </div>
          </div>

          <!-- Coverage Section -->
          <div class="mb-6 break-inside-avoid space-y-3">
            <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
              <component :is="Bell" class="h-4 w-4" />
              {{ $t('Atstovavimo padengimas') }}
            </h4>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <div class="flex items-center shrink-0">
                  <CalendarOff class="w-3 h-3 text-amber-600 dark:text-amber-400" />
                  <span class="w-4 h-3 relative overflow-hidden border border-amber-500/40">
                    <svg class="absolute inset-0 w-full h-full" preserveAspectRatio="none">
                      <pattern id="legend-checkin-stripes" patternUnits="userSpaceOnUse" width="3" height="3" patternTransform="rotate(-45)">
                        <rect width="3" height="3" fill="transparent" />
                        <line x1="0" y1="0" x2="0" y2="3" stroke="currentColor" stroke-width="1.5" class="text-amber-400/30 dark:text-amber-400/20" />
                      </pattern>
                      <rect width="100%" height="100%" fill="url(#legend-checkin-stripes)" />
                    </svg>
                  </span>
                  <CalendarOff class="w-3 h-3 text-amber-600 dark:text-amber-400" />
                </div>
                <div>
                  <span class="text-sm font-medium">{{ $t('Pranešimas apie nebuvimą') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Laikotarpis, kai institucija neturi posėdžių ir buvo pranešta apie tai') }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <div class="w-6 h-3 shrink-0 bg-emerald-500/15 border border-emerald-500/35" />
                <div>
                  <span class="text-sm font-medium">{{ $t('Saugumo zona') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Pusė institucijos periodiškumo prieš ir po posėdžio, kai atstovavimas laikomas padengtu') }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-6 break-inside-avoid space-y-3">
            <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
              <MailQuestion class="size-4" aria-hidden="true" />
              {{ $t('activity_requests.gantt.legend_title') }}
            </h4>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <span class="flex h-4 w-8 shrink-0 items-center justify-center border border-dashed border-status-info bg-status-info/12">
                  <MailQuestion class="size-3 bg-background text-status-info" aria-hidden="true" />
                </span>
                <div>
                  <span class="text-sm font-medium">{{ $t('activity_requests.campaigns.activity_confirmation') }}</span>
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
                  <MailQuestion class="absolute -right-1.5 -top-1.5 size-2.5 bg-background text-status-info" aria-hidden="true" />
                </span>
                <div>
                  <span class="text-sm font-medium">{{ $t('activity_requests.campaigns.missing_meetings') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('activity_requests.gantt.legend_records') }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Institution Indicators Section -->
          <div class="mb-6 break-inside-avoid space-y-3">
            <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
              <component :is="InstitutionIcon" class="h-4 w-4" />
              {{ $t('Institucijų indikatoriai') }}
            </h4>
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
            <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
              </svg>
              {{ $t('Nariai') }}
            </h4>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <div class="flex -space-x-1">
                  <span class="inline-block w-4 h-4 rounded-full bg-zinc-300 dark:bg-zinc-600 ring-1 ring-zinc-400 dark:ring-zinc-500 shrink-0" />
                  <span class="inline-block w-4 h-4 rounded-full bg-zinc-300 dark:bg-zinc-600 ring-1 ring-zinc-400 dark:ring-zinc-500 shrink-0" />
                </div>
                <div>
                  <span class="text-sm font-medium">{{ $t('Nario pradžia') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Atstovo pareigų pradžios data institucijoje') }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <div class="w-6 h-4 shrink-0 relative overflow-hidden">
                  <svg class="absolute inset-0 w-full h-full" preserveAspectRatio="none">
                    <pattern id="legend-stripes" patternUnits="userSpaceOnUse" width="4" height="4" patternTransform="rotate(45)">
                      <rect width="4" height="4" fill="currentColor" class="text-zinc-100 dark:text-zinc-800" />
                      <line x1="0" y1="0" x2="0" y2="4" stroke="currentColor" stroke-width="2" class="text-red-400/30 dark:text-red-400/40" />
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
            <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
              </svg>
              {{ $t('Laiko indikatoriai') }}
            </h4>
            <div class="grid gap-2 pl-6">
              <div class="flex items-center gap-3">
                <span class="inline-block w-0.5 h-5 bg-brand shrink-0" />
                <div>
                  <span class="text-sm font-medium">{{ $t('Šiandienos linija') }}</span>
                  <p class="text-xs text-muted-foreground">
                    {{ $t('Vertikali linija, rodanti dabartinę datą') }}
                  </p>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <span class="inline-block w-0.5 h-5 shrink-0" style="background: repeating-linear-gradient(to bottom, rgb(239 68 68 / 0.6) 0px, rgb(239 68 68 / 0.6) 3px, transparent 3px, transparent 6px);" />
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
            <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
              </svg>
              {{ $t('Atostogų periodai') }}
            </h4>
            <div class="grid gap-2 pl-6 sm:grid-cols-3">
              <div class="flex items-center gap-3">
                <span class="inline-block w-6 h-4 bg-amber-400/20 border border-amber-400/25 shrink-0" />
                <div>
                  <span class="text-sm font-medium">{{ $t('Vasara') }}</span>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <span class="inline-block w-6 h-4 bg-blue-300/20 border border-blue-300/25 shrink-0" />
                <div>
                  <span class="text-sm font-medium">{{ $t('Žiema') }}</span>
                </div>
              </div>
              <div class="flex items-center gap-3">
                <span class="inline-block w-6 h-4 bg-violet-300/20 border border-violet-300/25 shrink-0" />
                <div>
                  <span class="text-sm font-medium">{{ $t('Velykos') }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Keyboard Shortcuts Section -->
        <div class="p-4 bg-(--inset) space-y-3">
          <h4 class="text-sm font-semibold text-foreground flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M3 5a2 2 0 012-2h10a2 2 0 012 2v8a2 2 0 01-2 2h-2.22l.123.489.804.804A1 1 0 0113 18H7a1 1 0 01-.293-1.707l.804-.804L7.22 15H5a2 2 0 01-2-2V5zm5.771 7H5V5h10v7H8.771z" clip-rule="evenodd" />
            </svg>
            {{ $t('Klaviatūros spartieji klavišai') }}
          </h4>
          <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <div class="flex items-center gap-2 text-sm">
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">←</kbd>
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">→</kbd>
              <span class="text-muted-foreground">{{ $t('Slinkti savaitę') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">Shift</kbd>
              <span class="text-muted-foreground">+</span>
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">←</kbd>
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">→</kbd>
              <span class="text-muted-foreground">{{ $t('Slinkti mėnesį') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">↑</kbd>
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">↓</kbd>
              <span class="text-muted-foreground">{{ $t('Slinkti vertikaliai') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">+</kbd>
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">-</kbd>
              <span class="text-muted-foreground">{{ $t('Keisti mastelį') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">Home</kbd>
              <span class="text-muted-foreground">{{ $t('Eiti į šiandien') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">PgUp</kbd>
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">PgDn</kbd>
              <span class="text-muted-foreground">{{ $t('Slinkti 3 mėnesius') }}</span>
            </div>
            <div class="flex items-center gap-2 text-sm">
              <kbd class="px-2 py-0.5 text-xs font-semibold rounded-sm bg-background border">Shift</kbd>
              <span class="text-muted-foreground">+</span>
              <span class="text-muted-foreground">{{ $t('vilkimas') }}</span>
              <span class="text-muted-foreground">{{ $t('Sukurti pranešimą apie nebuvimą') }}</span>
            </div>
          </div>
        </div>

        <!-- Interaction Tips -->
        <div class="p-3 bg-(--inset) space-y-2">
          <h4 class="text-sm font-semibold text-foreground">
            {{ $t('Patarimai') }}
          </h4>
          <ul class="text-xs text-muted-foreground space-y-1 list-disc pl-4 columns-1 sm:columns-2 gap-6">
            <li>{{ $t('Paspausk ant susitikimo taško, kad peržiūrėtum susitikimo detales') }}</li>
            <li>{{ $t('Paspausk ant tuščios vietos eilutėje, kad sukurtum naują susitikimą') }}</li>
            <li>{{ $t('Naudok mastelio slankiklį, kad priartintum ar atitolintum laiko juostą') }}</li>
            <li>{{ $t('Slink horizontaliai, kad naršytum per laikotarpius') }}</li>
          </ul>
        </div>
      </div>

      <DialogFooter>
        <Button variant="outline" @click="$emit('update:is-open', false)">
          {{ $t('Uždaryti') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useMutationObserver } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { Bell, Globe, Link2, CalendarOff, MailQuestion } from '@lucide/vue';

import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { Button } from '@/Components/ui/button';
import { InstitutionIcon, MeetingIcon } from '@/Components/icons';
import { meetingAlignmentStatuses, meetingCompletionStatuses } from '@/Constants/statuses';

import { getGanttColors, isDarkModeActive, type GanttColors } from './ganttColors';
import { MEETING_ICON_PATHS } from './renderers/renderMeetings';

const props = defineProps<{
  isOpen: boolean;
}>();

// The swatches follow the theme the chart is drawn in, also when it changes while the legend is open.
const colors = ref<GanttColors>(getGanttColors(isDarkModeActive()));
const readTheme = () => {
  colors.value = getGanttColors(isDarkModeActive());
};
watch(() => props.isOpen, (open) => {
  if (open) readTheme();
});
useMutationObserver(() => (typeof document === 'undefined' ? null : document.documentElement), readTheme, { attributes: true, attributeFilter: ['class'] });

const icons = MEETING_ICON_PATHS['in-person'];

/** In the order the chart decides a meeting's colour (renderMeetings), with the tooltip's status words. */
const meetingStatusEntries = computed(() => [
  { key: 'aligned', path: icons.filled, color: colors.value.meetingAligned, label: $t(meetingAlignmentStatuses.all_match.label), hint: $t('visak.gantt.legend.aligned_hint') },
  { key: 'mixed', path: icons.filled, color: colors.value.meetingMixed, label: $t(meetingAlignmentStatuses.mixed.label), hint: $t('visak.gantt.legend.mixed_hint') },
  { key: 'misaligned', path: icons.filled, color: colors.value.meetingMisaligned, label: $t(meetingAlignmentStatuses.all_mismatch.label), hint: $t('visak.gantt.legend.misaligned_hint') },
  { key: 'complete', path: icons.filled, color: colors.value.meetingComplete, label: $t(meetingCompletionStatuses.complete.label), hint: $t('visak.gantt.legend.complete_hint') },
  { key: 'incomplete', path: icons.filled, color: colors.value.meetingIncomplete, label: $t(meetingCompletionStatuses.incomplete.label), hint: $t('visak.gantt.legend.incomplete_hint') },
  { key: 'no-items', path: icons.regular, color: colors.value.meetingNoItems, label: $t(meetingCompletionStatuses.no_items.label), hint: $t('visak.gantt.legend.no_items_hint') },
  { key: 'no-access', path: icons.filled, color: colors.value.meetingUnauthorized, label: $t('Nėra prieigos'), hint: $t('visak.gantt.legend.no_access_hint') },
]);

const meetingTypeEntries = [
  { key: 'in-person', path: MEETING_ICON_PATHS['in-person'].filled, label: $t('visak.gantt.legend.in_person') },
  { key: 'remote', path: MEETING_ICON_PATHS.remote.filled, label: $t('visak.gantt.legend.remote') },
  { key: 'email', path: MEETING_ICON_PATHS.email.filled, label: $t('visak.gantt.legend.email') },
];

defineEmits<{
  'update:is-open': [value: boolean];
}>();
</script>
