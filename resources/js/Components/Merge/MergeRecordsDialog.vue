<template>
  <Dialog :open @update:open="close">
    <DialogContent
      class="max-h-[85dvh] max-w-[calc(100%-2rem)] grid-cols-[minmax(0,1fr)] overflow-y-auto sm:max-w-xl"
    >
      <DialogHeader>
        <DialogTitle>{{ $t('Sujungti įrašus') }}</DialogTitle>
        <DialogDescription>
          <template v-if="type === 'institutions'">
            {{ $t('institutions.merge.confirm') }} {{ $t('institutions.merge.reorganised') }}
          </template>
          <template v-else>
            {{
              $t(
                'Pasirink įrašą, kurį paliksi. Kiti pasirinkti įrašai bus panaikinti, o jų ryšiai perkelti į paliekamą įrašą.',
              )
            }}
          </template>
        </DialogDescription>
      </DialogHeader>

      <div class="space-y-4">
        <div v-if="records.length > 1" class="space-y-2">
          <p class="text-sm font-medium">
            {{ $t('Paliekamas įrašas') }}
          </p>
          <div class="grid gap-2">
            <Button
              v-for="record in records"
              :key="String(record.id)"
              :data-merge-target="String(record.id)"
              :variant="String(targetId) === String(record.id) ? 'secondary' : 'outline'"
              :disabled="!isKeepable(record)"
              class="h-auto min-w-0 justify-start px-3 py-2 text-left"
              @click="targetId = record.id"
            >
              <slot name="record-media" :record />
              <span class="min-w-0">
                <span class="block truncate">{{ record.label }}</span>
                <span
                  v-if="record.context"
                  class="block truncate text-xs font-normal text-muted-foreground"
                  >{{ record.context }}</span
                >
              </span>
            </Button>
          </div>
        </div>

        <template v-else>
          <div v-if="records[0]" class="text-sm" data-slot="merge-source">
            <p class="font-medium">
              {{ $t('Sujungiamas įrašas') }}
            </p>
            <div class="mt-1.5 flex items-center gap-3">
              <slot name="record-media" :record="records[0]" />
              <div class="min-w-0">
                <p class="break-words">
                  {{ records[0].label }}
                </p>
                <p v-if="records[0].context" class="text-xs text-muted-foreground">
                  {{ records[0].context }}
                </p>
              </div>
            </div>
          </div>
          <label class="block space-y-2">
            <span class="block text-sm font-medium">{{ $t('Sujungti su…') }}</span>
            <Input v-model="query" :placeholder="$t('Ieškoti pagal pavadinimą')" />
          </label>
          <div v-if="isSearching" class="text-sm text-muted-foreground">
            {{ $t('Ieškoma…') }}
          </div>
          <div v-else-if="candidates.length" class="grid gap-2">
            <Button
              v-for="candidate in candidates"
              :key="String(candidate.id)"
              :variant="String(targetId) === String(candidate.id) ? 'secondary' : 'outline'"
              class="h-auto min-w-0 justify-start px-3 py-2 text-left"
              @click="targetId = candidate.id"
            >
              <slot name="record-media" :record="candidate" />
              <span class="min-w-0">
                <span class="block truncate">{{ candidate.label }}</span>
                <span
                  v-if="candidate.context"
                  class="block truncate text-xs font-normal text-muted-foreground"
                  >{{ candidate.context }}</span
                >
              </span>
            </Button>
          </div>
          <p v-else-if="searchFeedback" role="status" class="text-sm text-muted-foreground">
            {{ searchFeedback }}
          </p>
        </template>

        <Alert v-if="warnings.length" variant="attention" data-slot="merge-warnings">
          <AlertDescription>
            <ul class="space-y-1">
              <li v-for="warning in warnings" :key="warning">
                {{ $t(`institutions.merge.${warning}`) }}
              </li>
            </ul>
          </AlertDescription>
        </Alert>
        <Alert v-if="checkFailed" variant="attention" data-slot="merge-check-failed">
          <AlertDescription>
            <p>{{ $t('institutions.merge.check_failed') }}</p>
            <Button variant="outline" size="sm" @click="checkSelection">
              {{ $t('common.try_again') }}
            </Button>
          </AlertDescription>
        </Alert>
        <slot v-if="targetId" name="details" :target-id />
        <p
          v-if="(type === 'institutions' || type === 'duties') && submissionError"
          role="alert"
          class="text-sm text-destructive"
        >
          {{ submissionError }}
        </p>
      </div>

      <DialogFooter>
        <Button variant="outline" @click="close">
          {{ $t('common.cancel') }}
        </Button>
        <Button
          variant="brand"
          voice="sentence"
          data-slot="merge-submit"
          :disabled="!targetId || isSubmitting || submitDisabled || !isChecked"
          @click="submit"
        >
          {{ $t('common.merge') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

import { Alert, AlertDescription } from '@/Components/ui/alert';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { apiRequest } from '@/Composables/apiRequest';

export interface MergeRecord {
  id: string | number;
  label: string;
  context?: string | null;
  /** Thumbnails for the `record-media` slot. */
  photos?: string[];
  /** Institutions only: what changes for the merged ones, as `institutions.merge.*` keys. */
  warnings?: string[];
}

const props = defineProps<{
  open: boolean;
  type: 'users' | 'duties' | 'study-programs' | 'tags' | 'reservations' | 'institutions';
  records: MergeRecord[];
  submitUrl: string;
  targetField: string;
  sourceField: string;
  /** Ids that may be kept; every record when omitted. */
  keepableIds?: (string | number)[];
  /** Sent along with the ids, e.g. a choice made in the details slot. */
  extraPayload?: Record<string, unknown>;
  submitDisabled?: boolean;
  /** Preselected kept record, e.g. from a "merge into this one" link. */
  initialTargetId?: string | number | null;
}>();

const emit = defineEmits<{
  close: [];
  merged: [];
  failed: [errors: Record<string, string>];
  targetChange: [id: string | number | null];
}>();

const query = ref('');
const candidates = ref<MergeRecord[]>([]);
const searchFeedback = ref('');
const submissionError = ref('');
const searchLabels = computed(() =>
  props.type === 'institutions'
    ? { noMatch: 'institutions.merge.no_match', failed: 'institutions.merge.search_failed' }
    : { noMatch: 'reservations.merge.no_match', failed: 'reservations.merge.search_failed' },
);
const supportsSearchFeedback = () => props.type === 'reservations' || props.type === 'institutions';
const targetId = ref<string | number | null>(null);
const isSearching = ref(false);
const isSubmitting = ref(false);
let searchGeneration = 0;
let searchTimeout: ReturnType<typeof setTimeout> | undefined;

const sourceIds = computed(() =>
  props.records.map((record) => record.id).filter((id) => String(id) !== String(targetId.value)),
);

const selectionWarnings = ref<string[] | null>(null);
const checkFailed = ref(false);
let checkGeneration = 0;
const warnings = computed(
  () =>
    candidates.value.find((candidate) => String(candidate.id) === String(targetId.value))
      ?.warnings ??
    selectionWarnings.value ??
    [],
);
const needsCheck = computed(
  () => props.type === 'institutions' && Boolean(targetId.value) && props.records.length > 1,
);
/** Merging can publish meetings, so it waits until the warnings for this very choice are known. */
const isChecked = computed(() => !needsCheck.value || selectionWarnings.value !== null);

// Records picked in the list know nothing about publicity, so the server compares them with the kept one.
const checkSelection = async () => {
  const generation = ++checkGeneration;
  selectionWarnings.value = null;
  checkFailed.value = false;
  if (!needsCheck.value) return;

  const { ok, data } = await apiRequest<MergeRecord[]>(
    route('api.v1.admin.mergeCandidates.index', {
      type: props.type,
      source_ids: sourceIds.value,
      target_id: targetId.value,
    }),
  );
  if (generation !== checkGeneration) return;
  if (ok) selectionWarnings.value = data?.[0]?.warnings ?? [];
  else checkFailed.value = true;
};
watch([targetId, () => props.records.map(({ id }) => id).join()], checkSelection);

const isKeepable = (record: MergeRecord) =>
  !props.keepableIds || props.keepableIds.some((id) => String(id) === String(record.id));

watch(
  () => props.open,
  (open) => {
    searchGeneration += 1;
    clearTimeout(searchTimeout);
    isSearching.value = false;
    if (!open) {
      return;
    }

    query.value = '';
    submissionError.value = '';
    searchFeedback.value = '';
    candidates.value = [];
    // With a single possible target there is nothing to choose; a lone record still needs one from the search.
    const keepable = props.records.length > 1 ? props.records.filter(isKeepable) : [];
    const initial = keepable.find((record) => String(record.id) === String(props.initialTargetId));
    targetId.value =
      initial?.id ??
      (props.keepableIds && keepable.length === 1 ? (keepable[0]?.id ?? null) : null);
  },
  { immediate: true },
);

watch(targetId, (id) => emit('targetChange', id), { immediate: true });

const search = () => {
  if (supportsSearchFeedback()) {
    targetId.value = null;
    candidates.value = [];
  }
  const generation = ++searchGeneration;
  clearTimeout(searchTimeout);
  isSearching.value = false;
  searchFeedback.value = '';

  if (query.value.trim().length < 2) {
    candidates.value = [];
    return;
  }

  searchTimeout = setTimeout(async () => {
    isSearching.value = true;

    try {
      const url = route('api.v1.admin.mergeCandidates.index', {
        type: props.type,
        source_ids: props.records.map((record) => record.id),
        query: query.value.trim(),
      });
      const { data, body, message, status } = await apiRequest<MergeRecord[]>(url);
      if (status === 0) throw new TypeError(message ?? 'Network error');
      if (body === null) throw new SyntaxError('Unexpected end of JSON input');
      if (generation !== searchGeneration) return;
      candidates.value = data ?? [];
      if (supportsSearchFeedback() && candidates.value.length === 0) {
        searchFeedback.value =
          status === 200 ? $t(searchLabels.value.noMatch) : $t(searchLabels.value.failed);
      }
    } catch {
      if (generation === searchGeneration) {
        candidates.value = [];
        if (supportsSearchFeedback()) searchFeedback.value = $t(searchLabels.value.failed);
      }
    } finally {
      if (generation === searchGeneration) isSearching.value = false;
    }
  }, 250);
};

watch(query, search);
onBeforeUnmount(() => {
  searchGeneration += 1;
  clearTimeout(searchTimeout);
});

const close = () => emit('close');

const submit = () => {
  if (!targetId.value || sourceIds.value.length === 0 || props.submitDisabled || !isChecked.value) {
    return;
  }

  submissionError.value = '';
  isSubmitting.value = true;
  router.post(
    props.submitUrl,
    {
      ...props.extraPayload,
      [props.targetField]: targetId.value,
      [props.sourceField]: sourceIds.value,
    },
    {
      preserveScroll: true,
      onSuccess: (page) => {
        const flash = page.props.flash as { error?: string } | undefined;
        if (supportsSearchFeedback() && flash?.error) {
          submissionError.value = flash.error;
          emit('failed', { merge: flash.error });
        } else {
          emit('merged');
        }
      },
      onError: (errors) => {
        submissionError.value = Object.values(errors)[0] ?? '';
        emit('failed', errors);
      },
      onFinish: () => {
        isSubmitting.value = false;
      },
    },
  );
};
</script>
