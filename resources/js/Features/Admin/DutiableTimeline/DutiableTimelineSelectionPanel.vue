<template>
  <section
    data-slot="dutiable-timeline-selection"
    class="flex h-full min-h-0 flex-col gap-2 overflow-y-auto p-3"
  >
    <p class="text-2xs font-semibold tracking-wide text-muted-foreground uppercase">
      {{ $t('dutiables.timeline.dock.selection') }}
      <span v-if="selectedCount > 1">({{ selectedCount }})</span>
    </p>

    <p v-if="!row" class="py-4 text-center text-xs text-muted-foreground">
      {{ $t('dutiables.timeline.inspector.empty') }}
    </p>

    <!--
      Several rows selected: the panel stops describing one of them and becomes a bulk
      form. Dates are typed rather than dragged — a drag has no meaning across rows that
      start in different years.
    -->
    <template v-else-if="selectedRows.length > 1">
      <p class="text-xs text-muted-foreground">
        {{
          $t('dutiables.timeline.dock.multi_hint', {
            editable: editableCount,
            total: selectedRows.length,
          })
        }}
      </p>

      <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,10rem),1fr))] gap-2">
        <div class="space-y-1">
          <Label for="bulk-start" class="text-xs text-muted-foreground">
            {{ $t('dutiables.timeline.inspector.start_date') }}
          </Label>
          <DatePicker
            id="bulk-start"
            size="xs"
            :aria-label="$t('dutiables.timeline.inspector.start_date')"
            :model-value="bulkStart"
            :disabled="editableCount === 0"
            clearable
            @update:model-value="(date) => (bulkStart = toIsoDay(date) ?? null)"
          />
        </div>

        <div class="space-y-1">
          <Label for="bulk-end" class="text-xs text-muted-foreground">
            {{ $t('dutiables.timeline.inspector.end_date') }}
          </Label>
          <DatePicker
            id="bulk-end"
            size="xs"
            :aria-label="$t('dutiables.timeline.inspector.end_date')"
            :model-value="bulkEnd"
            :disabled="editableCount === 0"
            clearable
            @update:model-value="(date) => (bulkEnd = toIsoDay(date) ?? null)"
          />
        </div>
      </div>

      <div class="mt-auto flex flex-wrap items-center gap-1.5 pt-1">
        <Button
          size="xs"
          :disabled="editableCount === 0 || (bulkStart === null && bulkEnd === null)"
          @click="runBulkDates"
        >
          {{ $t('dutiables.timeline.actions.apply_dates', { count: editableCount }) }}
        </Button>

        <Button v-if="editableCount > 0" size="xs" variant="outline" @click="emit('align')">
          <CalendarCheck class="size-3.5" />
          {{ $t('dutiables.timeline.actions.align') }}
        </Button>

        <AlertDialog v-if="canMerge" @update:open="(open) => open && mergePreview.execute()">
          <AlertDialogTrigger as-child>
            <Button size="xs" variant="outline">
              <Merge class="size-3.5" />
              {{ $t('common.merge') }}
            </Button>
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle>{{
                $t('dutiables.timeline.actions.merge_title')
              }}</AlertDialogTitle>
              <AlertDialogDescription>
                {{
                  $t('dutiables.timeline.actions.merge_description', {
                    count: selectedRows.length,
                    holder: selectedRows[0].holder_name ?? '—',
                    duty: timelineDutyName(selectedRows[0], usePage().props.app.locale),
                    start: mergedSpan.start,
                    end: mergedSpan.end,
                  })
                }}
                <span
                  v-if="selectedRows.some((entry) => entry.derived_ids.length > 0)"
                  class="mt-2 block text-status-attention"
                  >{{ $t('dutiables.timeline.review.merge_warning') }}</span
                >
                <span
                  v-for="seat in mergePreview.data.value?.derived ?? []"
                  :key="seat.id"
                  class="mt-1 block"
                >
                  {{ seat.duty_name }} · {{ seat.start_date }} → {{ seat.end_date ?? '∞' }}
                </span>
                <span v-if="mergeLosesExtras" class="mt-2 block text-destructive">
                  {{ $t('dutiables.timeline.actions.merge_extras_warning') }}
                </span>
              </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
              <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
              <AlertDialogAction
                :disabled="!mergePreview.isSuccess.value || mergePreview.isFetching.value"
                @click="
                  emit(
                    'merge',
                    selectedRows.map((entry) => entry.id),
                    mergePreview.data.value?.fingerprint,
                  )
                "
              >
                {{ $t('common.merge') }}
              </AlertDialogAction>
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>

        <p v-else class="text-xs text-muted-foreground">
          {{ $t('dutiables.timeline.actions.merge_hint') }}
        </p>
      </div>
    </template>

    <template v-else>
      <div class="space-y-0.5">
        <div class="flex items-center gap-1.5">
          <Link
            :href="route('users.show', row.holder_id)"
            class="truncate text-sm font-semibold hover:underline"
          >
            {{ row.holder_name }}
          </Link>
          <Badge v-if="row.tenant_shortname" variant="secondary" class="shrink-0">
            {{ row.tenant_shortname }}
          </Badge>
          <Badge v-if="row.is_derived" variant="outline" class="shrink-0">
            {{ $t('dutiables.timeline.inspector.ex_officio') }}
          </Badge>
          <DutiableExtrasBadge v-if="row.extras" :extras="row.extras" />
        </div>
        <Link
          :href="route('duties.show', row.duty_id)"
          class="block truncate text-xs text-muted-foreground hover:underline"
        >
          {{ timelineDutyName(row, usePage().props.app.locale) }}
        </Link>
      </div>

      <Alert v-if="row.is_derived" class="py-2">
        <AlertDescription class="space-y-1.5 text-xs">
          <p>
            {{
              $t(
                row.detachable
                  ? 'dutiables.timeline.review.detach_explanation'
                  : 'dutiables.timeline.inspector.ex_officio_managed',
                { duty: timelineSourceDutyName(row, usePage().props.app.locale) },
              )
            }}
          </p>
          <AlertDialog v-if="row.detachable">
            <AlertDialogTrigger as-child>
              <Button size="xs" variant="outline" voice="sentence">
                {{ $t('dutiables.timeline.review.detach') }}
              </Button>
            </AlertDialogTrigger>
            <AlertDialogContent>
              <AlertDialogHeader>
                <AlertDialogTitle destructive>
                  {{ $t('dutiables.timeline.review.detach') }}
                </AlertDialogTitle>
                <AlertDialogDescription>{{
                  $t('dutiables.timeline.review.detach_description')
                }}</AlertDialogDescription>
              </AlertDialogHeader>
              <AlertDialogFooter>
                <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
                <AlertDialogAction variant="destructive" @click="reviewAssignment('detach')">
                  {{ $t('dutiables.timeline.review.confirm') }}
                </AlertDialogAction>
              </AlertDialogFooter>
            </AlertDialogContent>
          </AlertDialog>
          <Button
            v-if="row.source"
            size="xs"
            variant="outline"
            @click="emit('select-source', row.source.id)"
          >
            {{ $t('dutiables.timeline.inspector.select_source') }}
          </Button>
        </AlertDescription>
      </Alert>

      <Alert v-else-if="!row.editable" variant="destructive" class="py-2">
        <AlertDescription class="text-xs">
          {{ $t('dutiables.timeline.inspector.not_editable') }}
        </AlertDescription>
      </Alert>

      <section
        v-if="row.editable && !row.is_derived && row.review_sources?.length"
        class="space-y-2 border-t border-border pt-2"
      >
        <p class="text-xs text-muted-foreground">
          {{ $t('dutiables.timeline.review.explanation') }}
        </p>
        <AlertDialog v-for="choice in reviewChoices" :key="choice.id">
          <AlertDialogTrigger as-child>
            <Button size="xs" variant="outline">
              {{ choice.label }}
            </Button>
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle>{{ choice.label }}</AlertDialogTitle>
              <AlertDialogDescription>{{ choice.description }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
              <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
              <AlertDialogAction @click="reviewAssignment(choice.id)">
                {{ $t('dutiables.timeline.review.confirm') }}
              </AlertDialogAction>
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>
      </section>

      <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,10rem),1fr))] gap-2">
        <div class="space-y-1">
          <Label for="selection-start" class="text-xs text-muted-foreground">
            {{ $t('dutiables.timeline.inspector.start_date') }}
          </Label>
          <DatePicker
            id="selection-start"
            size="xs"
            :aria-label="$t('dutiables.timeline.inspector.start_date')"
            :model-value="dates.start_date"
            :disabled="!canEdit"
            @update:model-value="(date) => onStart(toIsoDay(date) ?? null)"
          />
        </div>

        <div class="space-y-1">
          <Label for="selection-end" class="text-xs text-muted-foreground">
            {{ $t('dutiables.timeline.inspector.end_date') }}
          </Label>
          <DatePicker
            id="selection-end"
            size="xs"
            :aria-label="$t('dutiables.timeline.inspector.end_date')"
            :model-value="dates.end_date"
            :disabled="!canEdit"
            clearable
            @update:model-value="(date) => onEnd(toIsoDay(date) ?? null)"
          />
          <label class="flex items-center gap-2 text-xs text-muted-foreground">
            <Switch
              :model-value="openEnded"
              :disabled="!canEdit"
              @update:model-value="onOpenEnded"
            />
            {{ $t('dutiables.timeline.inspector.open_ended_toggle') }}
          </label>
        </div>
      </div>

      <!-- Spelled out rather than left to the tooltip: on the selected row these are the
           details a merge or a delete would silently take with it. -->
      <dl v-if="row.extras" class="space-y-0.5 bg-(--inset) px-2 py-1.5">
        <div v-if="row.extras.email" class="flex gap-1.5 text-xs">
          <dt class="shrink-0 text-muted-foreground">
            {{ $t('dutiables.timeline.extras.email') }}:
          </dt>
          <dd class="min-w-0 truncate">
            {{ row.extras.email }}
          </dd>
        </div>
        <div v-if="row.extras.study_program" class="flex gap-1.5 text-xs">
          <dt class="shrink-0 text-muted-foreground">
            {{ $t('dutiables.timeline.extras.study_program') }}:
          </dt>
          <dd class="min-w-0 truncate">
            {{ row.extras.study_program }}
          </dd>
        </div>
        <div v-if="row.extras.study_program_note" class="flex gap-1.5 text-xs">
          <dt class="shrink-0 text-muted-foreground">
            {{ $t('dutiables.timeline.extras.study_program_note') }}:
          </dt>
          <dd class="min-w-0 truncate">
            {{ row.extras.study_program_note }}
          </dd>
        </div>
        <div v-if="row.extras.description" class="flex gap-1.5 text-xs">
          <dt class="shrink-0 text-muted-foreground">
            {{ $t('dutiables.timeline.extras.description') }}:
          </dt>
          <dd class="min-w-0 truncate">
            {{ row.extras.description }}
          </dd>
        </div>
        <div
          v-if="row.extras.photo || row.extras.original_duty_name"
          class="flex gap-1.5 text-xs text-muted-foreground"
        >
          <span v-if="row.extras.photo">{{ $t('dutiables.timeline.extras.photo_set') }}</span>
          <span v-if="row.extras.original_duty_name">{{
            $t('dutiables.timeline.extras.original_duty_name_set')
          }}</span>
        </div>
      </dl>

      <div class="mt-auto flex items-center gap-1.5 pt-1">
        <Button v-if="canEdit" size="xs" variant="outline" @click="emit('align')">
          <CalendarCheck class="size-3.5" />
          {{ $t('dutiables.timeline.actions.align') }}
        </Button>

        <Popover v-if="canEdit" v-model:open="closeOpen">
          <PopoverTrigger as-child>
            <Button size="xs" variant="outline">
              <CalendarX class="size-3.5" />
              {{ $t('dutiables.timeline.actions.close') }}
            </Button>
          </PopoverTrigger>
          <PopoverContent align="start" class="w-60 space-y-2 p-3">
            <Label class="text-xs text-muted-foreground">
              {{ $t('dutiables.timeline.actions.close_end_date') }}
            </Label>
            <DatePicker
              size="xs"
              :aria-label="$t('dutiables.timeline.actions.close_end_date')"
              :model-value="closeEndDate"
              @update:model-value="(date) => (closeEndDate = toIsoDay(date) ?? null)"
            />
            <Button size="xs" variant="ghost" class="w-full" @click="closeEndDate = yesterday">
              {{ $t('dutiables.timeline.actions.close_yesterday', { date: yesterday }) }}
            </Button>
            <p class="text-xs text-muted-foreground">
              {{ $t('dutiables.timeline.actions.close_hint') }}
            </p>
            <Button size="xs" class="w-full" :disabled="closeEndDate === null" @click="runClose">
              {{ $t('dutiables.timeline.actions.close_run') }}
            </Button>
          </PopoverContent>
        </Popover>

        <!-- Icon-only so the row stays one line in the 20rem panel; the label is the tooltip. -->
        <Button
          as="a"
          :href="row.edit_url"
          target="_blank"
          rel="noopener"
          size="icon-sm"
          variant="outline"
          class="ml-auto"
          :aria-label="entityText('edit', 'dutiable')"
          :title="entityText('edit', 'dutiable')"
        >
          <ExternalLink class="size-3.5" />
        </Button>

        <AlertDialog v-if="canEdit">
          <AlertDialogTrigger as-child>
            <Button
              size="icon-sm"
              variant="outline"
              class="text-destructive hover:border-destructive hover:text-destructive"
              :aria-label="$t('common.remove')"
              :title="$t('common.remove')"
            >
              <Trash2 class="size-3.5" />
            </Button>
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle destructive>
                {{ $t('dutiables.timeline.actions.remove_title') }}
              </AlertDialogTitle>
              <AlertDialogDescription>
                {{
                  $t('dutiables.timeline.actions.remove_description', {
                    holder: row.holder_name ?? '—',
                    duty: timelineDutyName(row, usePage().props.app.locale),
                  })
                }}
              </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
              <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
              <AlertDialogAction variant="destructive" @click="emit('remove', row.id)">
                {{ $t('common.remove') }}
              </AlertDialogAction>
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>
      </div>
    </template>
  </section>
</template>

<script setup lang="ts">
import { router, Link, usePage } from '@inertiajs/vue3';
import { CalendarCheck, CalendarX, ExternalLink, Merge, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { Alert, AlertDescription } from '@/Components/ui/alert';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/Components/ui/alert-dialog';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { DatePicker } from '@/Components/ui/date-picker';
import { Label } from '@/Components/ui/label';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { Switch } from '@/Components/ui/switch';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';
import { useApiMutation } from '@/Composables/useApi';
import { toIsoDay } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

import { resolveCadenceFor } from './composables/useDutiableDiagnostics';
import DutiableExtrasBadge from './DutiableExtrasBadge.vue';
import { timelineDutyName, timelineSourceDutyName } from './dutyNames';
import type { ParsedCadence, ParsedRow, StagedDates } from './types';

const props = defineProps<{
  row: ParsedRow | null;
  staged: Map<string, StagedDates>;
  /** Every selected row, so the panel can act on the whole set rather than the active one. */
  selectedRows: ParsedRow[];
}>();

const emit = defineEmits<{
  stage: [rowId: string, dates: StagedDates];
  'select-source': [rowId: string];
  align: [];
  close: [endDate: string];
  remove: [rowId: string];
  reviewed: [];
  merge: [rowIds: string[], fingerprint?: string];
  'set-dates': [dates: { start_date: string | null; end_date: string | null }];
}>();

const selectedCount = computed(() => props.selectedRows.length);
const editableCount = computed(() => props.selectedRows.filter((entry) => entry.editable).length);

const bulkStart = ref<string | null>(null);
const bulkEnd = ref<string | null>(null);

// A new selection is a new question; carrying the previous answer over would let a stray
// click apply dates the user typed for a different set of rows.
watch(
  () => props.selectedRows.map((entry) => entry.id).join(','),
  () => {
    bulkStart.value = null;
    bulkEnd.value = null;
  },
);

/**
 * Mergeable only within one holder's stints on one duty under one tenant — the same
 * grouping MergeDutiables::isMergeable() enforces server-side, mirrored here so the
 * button is absent rather than rejected.
 */
const canMerge = computed(() => {
  if (selectedCount.value < 2 || editableCount.value !== selectedCount.value) return false;

  const keys = new Set(
    props.selectedRows.map((entry) =>
      [entry.duty_id, entry.holder_id, entry.tenant_id ?? ''].join('|'),
    ),
  );

  return keys.size === 1 && props.selectedRows.every((entry) => !entry.is_derived);
});

/**
 * CollapseOverlappingDutiables only backfills a field the survivor is *missing*, so a
 * loser's email or programme is dropped whenever the survivor already has one of its own.
 */
const mergeLosesExtras = computed(() => {
  const withExtras = props.selectedRows.filter((entry) => entry.extras !== null);

  return withExtras.length > 1;
});

/** What the merged row would span: earliest start, latest end, open-ended if any is. */
const mergedSpan = computed(() => {
  const starts = props.selectedRows.map((entry) => entry.start_date).sort();
  const ends = props.selectedRows.map((entry) => entry.end_date);

  return {
    start: starts[0] ?? '—',
    end: ends.includes(null) ? '∞' : ([...ends].sort().at(-1) ?? '—'),
  };
});

function runBulkDates(): void {
  emit('set-dates', { start_date: bulkStart.value, end_date: bulkEnd.value });
}

const closeOpen = ref(false);
const closeEndDate = ref<string | null>(null);

/**
 * The rest of the system ends a duty at yesterday's date (DutyController's
 * endDateDutiables), so the quick option offers exactly that rather than today.
 */
const yesterday = computed(() => {
  const date = new Date();
  date.setDate(date.getDate() - 1);

  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
});

/** A derived row's dates are mirrored from its source and are never editable here. */
const mergePreview = useApiMutation<{
  fingerprint: string;
  derived: { id: string; duty_name: string; start_date: string; end_date: string | null }[];
}>(
  route('dutiables.timeline.mergePreview'),
  'POST',
  computed(() => ({ row_ids: props.selectedRows.map((row) => row.id) })),
);
const reviewGuard = useAccessChangeGuard();
const reviewChoices = computed(() => [
  ...(props.row?.assignment_origin === 'manual'
    ? []
    : [
        {
          id: 'manual',
          label: $t('dutiables.timeline.review.keep'),
          description: $t('dutiables.timeline.review.keep_description'),
        },
      ]),
  ...(props.row?.review_sources ?? []).map((source) => ({
    id: source.id,
    label: $t('dutiables.timeline.review.convert', { duty: source.name }),
    description: $t('dutiables.timeline.review.convert_description', {
      start: source.start_date,
      end: source.end_date ?? '∞',
    }),
  })),
]);

function reviewAssignment(choice: string): void {
  if (!props.row) return;
  const rowId = props.row.id;
  reviewGuard.guardedSubmit((acknowledge) =>
    router.post(
      route('dutiables.reviewExOfficio', rowId),
      {
        acknowledge_access_change: acknowledge,
        decision: choice === 'manual' || choice === 'detach' ? choice : 'convert',
        source_id: choice === 'manual' || choice === 'detach' ? null : choice,
        acknowledge: true,
      },
      { preserveScroll: true, onSuccess: () => emit('reviewed') },
    ),
  );
}

const canEdit = computed(() => props.row !== null && props.row.editable);

/** What the row will be saved as: the staged value when one exists, else the stored one. */
const dates = computed<StagedDates>(() => {
  if (!props.row) return { start_date: '', end_date: null };

  return (
    props.staged.get(props.row.id) ?? {
      start_date: props.row.start_date,
      end_date: props.row.end_date,
    }
  );
});

const openEnded = computed(() => dates.value.end_date === null);

/** The term that closing an open-ended row defaults to, by the same rule the server uses. */
const cadence = computed<ParsedCadence | null>(() =>
  props.row ? resolveCadenceFor(props.row, dates.value.start_date) : null,
);

function stage(next: Partial<StagedDates>): void {
  if (!props.row || !canEdit.value) return;

  emit('stage', props.row.id, { ...dates.value, ...next });
}

function onStart(value: string | null): void {
  if (value !== null) stage({ start_date: value });
}

function onEnd(value: string | null): void {
  stage({ end_date: value });
}

function onOpenEnded(value: boolean): void {
  if (value) {
    stage({ end_date: null });

    return;
  }

  // Closing an open-ended row needs a concrete date; the cadence end is the one the
  // user is measuring against anyway.
  stage({ end_date: cadence.value?.end_date ?? dates.value.start_date });
}

function runClose(): void {
  if (closeEndDate.value === null) return;

  emit('close', closeEndDate.value);
  closeOpen.value = false;
}

function pad(value: number): string {
  return String(value).padStart(2, '0');
}
</script>
