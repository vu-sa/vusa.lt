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
    <template #record-media="{ record }">
      <ResourceThumbStack
        :photos="record.photos ?? []"
        :class="['min-w-10 shrink-0', mediaWidth]"
      />
    </template>
    <template #details>
      <p v-if="loading" role="status" class="text-sm text-muted-foreground">
        {{ $t('reservations.merge.loading') }}
      </p>
      <div v-if="error" class="space-y-2 text-sm" role="alert">
        <p>{{ error }}</p>
        <Button v-if="!preview" variant="outline" voice="sentence" @click="loadPreview(targetId)">
          {{ $t('reservations.merge.retry') }}
        </Button>
      </div>
      <div v-if="preview" class="space-y-4 text-sm">
        <div class="space-y-2">
          <Label for="reservation-merge-description">{{
            $t('reservations.merge.description')
          }}</Label>
          <Textarea
            id="reservation-merge-description"
            v-model="description"
            rows="3"
            maxlength="16383"
          />
        </div>
        <div v-if="preview.participants.length" class="space-y-2">
          <p class="font-medium">
            {{ $t('reservations.merge.participants') }}
          </p>
          <ul class="flex flex-wrap gap-x-4 gap-y-2" data-slot="merge-participants">
            <li
              v-for="participant in preview.participants"
              :key="participant.id"
              class="flex min-w-0 items-center gap-2"
            >
              <UserAvatar :user="participant" size="xs" />
              <span class="min-w-0 break-words">
                {{
                  participant.deleted
                    ? $t('reservations.merge.deleted_participant', { name: participant.name })
                    : participant.name
                }}
              </span>
            </li>
          </ul>
          <ul v-if="accessChanges.length" class="space-y-1 text-xs text-muted-foreground">
            <li v-for="record in accessChanges" :key="record.id">
              {{
                $t('reservations.merge.access', {
                  reservation: record.name,
                  participants: record.gains.join(', '),
                })
              }}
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

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import MergeRecordsDialog, { type MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import { Button } from '@/Components/ui/button';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';
import { apiRequest } from '@/Composables/apiRequest';

import ResourceThumbStack from './ResourceThumbStack.vue';

interface Preview {
  description: string | null;
  participants: { id: string; name: string; profile_photo_path: string | null; deleted: boolean }[];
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
/** As wide as the longest stack, so the names line up without a gap after single photos. */
const mediaWidth = computed(
  () =>
    ['', '', 'sm:min-w-16', 'sm:min-w-22'][
      Math.min(3, Math.max(...props.records.map((record) => record.photos?.length ?? 0)))
    ],
);
const accessChanges = computed(
  () => preview.value?.records.filter((record) => record.gains.length) ?? [],
);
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
    const { data, message } = await apiRequest<Preview>(
      route('api.v1.admin.reservations.mergePreview'),
      {
        method: 'POST',
        signal: controller.signal,
        body: {
          target_reservation_id: id,
          source_reservation_ids: props.records
            .filter((record) => record.id !== id)
            .map((record) => record.id),
        },
      },
    );
    if (controller.signal.aborted) return;
    if (data) {
      preview.value = data;
      description.value = data.description ?? '';
    } else {
      error.value = message ?? $t('reservations.merge.preview_failed');
    }
  } catch {
    if (!controller.signal.aborted) error.value = $t('reservations.merge.preview_failed');
  } finally {
    if (!controller.signal.aborted) loading.value = false;
  }
}

function onFailed(errors: Record<string, string>): void {
  if (!errors.description) preview.value = null;
  error.value = Object.values(errors)[0] ?? $t('reservations.merge.preview_failed');
}
</script>
