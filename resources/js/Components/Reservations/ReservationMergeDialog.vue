<template>
  <MergeRecordsDialog
    open
    type="reservations"
    :records
    :keepable-ids
    :submit-url="route('reservations.mergeReservations')"
    target-field="target_reservation_id"
    source-field="source_reservation_ids"
    :extra-payload="{ description, preview_token: preview?.preview_token }"
    :submit-disabled="!preview"
    @close="$emit('close')"
    @merged="$emit('merged')"
    @target-change="loadPreview"
    @failed="onFailed"
  >
    <template #details>
      <p v-if="loading" role="status">
        {{ $t('reservations.merge.loading') }}
      </p>
      <div v-if="error" class="space-y-2" role="alert">
        <p>{{ error }}</p>
        <Button v-if="!preview" variant="outline" voice="sentence" @click="loadPreview(targetId)">
          {{ $t('reservations.merge.retry') }}
        </Button>
      </div>
      <div v-if="preview" class="space-y-3">
        <p>{{ $t('reservations.merge.description_notice') }}</p>
        <div class="space-y-1">
          <Label for="reservation-merge-description">{{ $t('reservations.merge.description') }}</Label>
          <Textarea id="reservation-merge-description" v-model="description" rows="3" maxlength="16383" />
        </div>
        <div v-if="preview.participants.length" class="space-y-1">
          <p class="font-medium">
            {{ $t('reservations.merge.participants') }}
          </p>
          <p>{{ participantNames }}</p>
          <ul v-if="accessChanges.length" class="space-y-1 text-sm text-muted-foreground">
            <li v-for="record in accessChanges" :key="record.id">
              {{ $t('reservations.merge.access', { reservation: record.name, participants: record.gains.join(', ') }) }}
            </li>
          </ul>
        </div>
      </div>
    </template>
  </MergeRecordsDialog>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onBeforeUnmount, ref } from 'vue';

import MergeRecordsDialog, { type MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import { Button } from '@/Components/ui/button';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';
import { apiRequest } from '@/Composables/apiRequest';

interface Preview {
  description: string | null;
  participants: { name: string; deleted: boolean }[];
  records: { id: string; name: string; gains: string[] }[];
  preview_token: string;
}

const props = defineProps<{ records: MergeRecord[]; keepableIds: string[] }>();
defineEmits<{ close: []; merged: [] }>();

const preview = ref<Preview | null>(null);
const description = ref('');
const targetId = ref<string | number | null>(null);
const loading = ref(false);
const error = ref('');
const accessChanges = computed(() => preview.value?.records.filter(record => record.gains.length) ?? []);
const participantNames = computed(() => preview.value?.participants
  .map(({ name, deleted }) => (deleted ? $t('reservations.merge.deleted_participant', { name }) : name))
  .join(', '));
let request: AbortController | undefined;
onBeforeUnmount(() => request?.abort());

async function loadPreview(id: string | number | null): Promise<void> {
  request?.abort();
  targetId.value = id;
  preview.value = null;
  error.value = '';
  loading.value = id !== null;
  if (id === null) return;

  const controller = new AbortController();
  request = controller;
  try {
    const { data, message } = await apiRequest<Preview>(route('api.v1.admin.reservations.mergePreview'), {
      method: 'POST',
      signal: controller.signal,
      body: {
        target_reservation_id: id,
        source_reservation_ids: props.records.filter(record => record.id !== id).map(record => record.id),
      },
    });
    if (controller.signal.aborted) return;
    if (data) {
      preview.value = data;
      description.value = data.description ?? '';
    }
    else {
      error.value = message ?? $t('reservations.merge.preview_failed');
    }
  }
  catch {
    if (!controller.signal.aborted) error.value = $t('reservations.merge.preview_failed');
  }
  finally {
    if (!controller.signal.aborted) loading.value = false;
  }
}

function onFailed(errors: Record<string, string>): void {
  if (!errors.description) preview.value = null;
  error.value = Object.values(errors)[0] ?? $t('reservations.merge.preview_failed');
}
</script>
