<template>
  <ConfirmDialog
    v-model:open="open"
    :title="$t('archive.title', { name })"
    :description="$t('archive.consequence')"
    :confirm-label="$t('archive.archive')"
    :confirm-disabled="blocked || loading || pending"
    @confirm="archive"
  >
    <p v-if="history" class="text-sm" data-testid="archive-history">
      {{ $t('archive.has_history', { history }) }}
    </p>
    <Skeleton v-if="loading" class="h-10" />
    <div v-else-if="error" role="alert" class="space-y-2 text-sm">
      <p class="text-destructive">
        {{ error }}
      </p>
      <Link
        v-if="entity === 'resources'"
        :href="route('resources.show', recordId)"
        class="underline underline-offset-4"
      >
        {{ $t('archive.show_reservations') }}
      </Link>
    </div>
    <div v-else-if="blocked" role="alert" class="space-y-2 text-sm">
      <p>{{ $t('archive.blocked') }}</p>
      <ul class="list-disc pl-4">
        <li v-for="(blocker, index) in summary?.blockers" :key="index">
          <Link
            v-if="blocker.kind === 'meeting'"
            :href="route('meetings.show', blocker.id)"
            class="underline underline-offset-4"
          >
            {{ blocker.title }}
          </Link>
          <template v-else>
            {{ blocker.duty }}
          </template>
          · {{ formatDate(blocker.startDate) }}
        </li>
      </ul>
    </div>
    <div v-else-if="summary" class="space-y-1 text-sm text-muted-foreground">
      <p v-if="summary.endingCount > 0" data-testid="archive-ending-terms">
        {{
          $t('archive.terms_end', {
            count: String(summary.endingCount),
            date: formatDate(summary.effectiveEndDate),
          })
        }}
      </p>
      <p>{{ $t('archive.tasks_end') }}</p>
      <p v-if="summary.hasSuccessor === false" data-testid="archive-successor-hint">
        {{ $t('institutions.succession.archive_hint') }}
      </p>
    </div>
    <p v-else-if="OFFERED_ENTITIES.includes(entity)" class="text-sm text-muted-foreground">
      {{ $t('archive.not_offered') }}
    </p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { ConfirmDialog } from '@/Components/Patterns';
import { Skeleton } from '@/Components/ui/skeleton';
import { useApi } from '@/Composables/useApi';
import { useDateFormatter } from '@/Composables/useDateFormatter';

import type { ArchivableEntity, ArchiveSummary } from './types';

/** Asks before archiving, naming what ends with it and what still stands in the way. */
const props = defineProps<{
  entity: ArchivableEntity;
  recordId: string | number;
  name: string;
  /** What the record holds, when deleting it was asked for and refused. */
  history?: string;
}>();
const emit = defineEmits<{ archived: [] }>();
const open = defineModel<boolean>('open', { required: true });

/** Chosen inside other records, so archiving also takes them off the lists to choose from. */
const OFFERED_ENTITIES: ArchivableEntity[] = ['studyPrograms', 'dutyTypes', 'institutionTypes'];

const { formatDate } = useDateFormatter();
const summary = ref<ArchiveSummary | null>(null);
const loading = ref(false);
const pending = ref(false);
const error = ref<string | null>(null);
const blocked = computed(() => Boolean(summary.value?.blockers.length));

watch(
  open,
  async (isOpen) => {
    if (!isOpen || error.value) return;
    summary.value = null;
    if (props.entity !== 'institutions') return;

    loading.value = true;
    try {
      const api = useApi<{ archive: ArchiveSummary }>(
        route('api.v1.admin.institutions.status', props.recordId),
        { immediate: false },
      );
      await api.execute();
      summary.value = api.data.value?.archive ?? null;
    } finally {
      loading.value = false;
    }
  },
  { immediate: true },
);

watch(open, (isOpen) => {
  if (!isOpen && !pending.value) error.value = null;
});

function archive(): void {
  pending.value = true;
  error.value = null;
  router.patch(
    route(`${props.entity}.archive`, props.recordId),
    {},
    {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => emit('archived'),
      // The confirmation closes itself, so a refusal opens it again with the reason.
      onError: (errors) => {
        error.value = Object.values(errors)[0] ?? null;
        open.value = true;
      },
      onFinish: () => {
        pending.value = false;
      },
    },
  );
}
</script>
