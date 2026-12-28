<template>
  <RecordPage
    section-layout="stacked"
    :title="supportRequest.title"
    entity-type="support_request"
    :entity-label="capitalize($tChoice('entities.supportRequest.model', 1))"
    :status="supportRequestStatuses[statusValue as SupportRequestStatus]"
    :facts
    :sections
    :primary-action
    :next-actions
    :overflow-actions
    @action="handleAction"
  >
    <template #status>
      <RecordStatusMenu
        :label="$t('Būsena')"
        :value="statusValue"
        :options="statusOptions"
        :editable="permissions.can_update_status"
        :pending="statusChanging"
        @change="changeStatus"
      />
    </template>
    <template v-if="permissions.can_assign" #fact-assignee>
      <Select
        :model-value="supportRequest.assignedTo?.id ?? 'unassigned'"
        @update:model-value="assign"
      >
        <SelectTrigger
          class="h-auto min-h-8 w-full py-1 [&>span]:whitespace-normal"
          :aria-label="$t('Priskirta')"
        >
          <SelectValue />
        </SelectTrigger>
        <SelectContent>
          <SelectItem value="unassigned"> {{ $t('Nepriskirta') }} </SelectItem
          ><SelectItem v-for="assignee in assignees ?? []" :key="assignee.id" :value="assignee.id">
            {{ assignee.name }}
          </SelectItem>
        </SelectContent>
      </Select>
    </template>
    <template #description>
      <div class="max-w-3xl space-y-6">
        <div
          v-if="supportRequest.context_url || supportRequest.selected_text"
          class="u-panel p-4 text-sm"
        >
          <a
            v-if="supportRequest.context_url"
            :href="safeHref(supportRequest.context_url)"
            target="_blank"
            rel="noopener noreferrer"
            class="break-all underline underline-offset-4"
            >{{ supportRequest.context_url }}</a
          >
          <blockquote
            v-if="supportRequest.selected_text"
            class="mt-3 border-l-2 border-primary pl-3 italic"
          >
            „{{ supportRequest.selected_text }}“
          </blockquote>
        </div>
        <p class="text-sm leading-relaxed whitespace-pre-wrap">
          {{ supportRequest.description }}
        </p>
      </div>
    </template>
    <template #evidence>
      <RuledGrid
        v-if="supportRequest.media?.length"
        :columns="{ base: 1, sm: 2, lg: 3 }"
        top-rule="cells"
        class="max-w-4xl"
      >
        <a
          v-for="file in supportRequest.media"
          :key="file.id"
          :href="file.original_url"
          target="_blank"
          rel="noopener noreferrer"
          class="u-panel-ground p-3 hover:bg-foreground/[0.05]"
        >
          <img
            :src="file.thumb_url || file.original_url"
            :alt="file.name"
            class="mb-3 h-32 w-full object-cover"
          />
          <p class="truncate text-sm font-medium">{{ file.file_name }}</p>
        </a>
      </RuledGrid>
      <p v-else class="max-w-4xl u-panel p-6 text-sm text-muted-foreground">
        {{ $t('Prisegtų failų nėra.') }}
      </p>
    </template>
    <template #discussion>
      <DiscussionPanel
        commentable-type="supportRequest"
        :commentable-id="supportRequest.id"
        :show-title="false"
        :mentionables-key
      />
    </template>
  </RecordPage>
  <SheetForm
    v-model:open="involvedSheetOpen"
    :title="$t('Redaguoti susijusius žmones')"
    :description="
      $t('Pridėti žmonės matys šį pranešimą, galės jį komentuoti ir gaus atnaujinimus.')
    "
    :processing="savingInvolved"
    @submit="saveInvolvedUsers"
  >
    <InvolvedUsersPicker v-model="selectedInvolvedUsers" />
  </SheetForm>
  <ConfirmDialog
    v-model:open="deleteOpen"
    v-bind="deleteDialog(supportRequest.title, { irreversible: true })"
    @confirm="router.delete(route('supportRequests.destroy', supportRequest.id))"
  />
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Edit, Trash2, UserPlus } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { capitalize, computed, ref } from 'vue';

import { RuledGrid } from '@/Components/Brand';
import DiscussionPanel from '@/Components/Discussions/DiscussionPanel.vue';
import RecordPage, {
  type RecordAction,
  type RecordFact,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import {
  ConfirmDialog,
  RecordStatusMenu,
  SheetForm,
  type RecordNextAction,
} from '@/Components/Patterns';
import InvolvedUsersPicker from '@/Components/SupportRequests/InvolvedUsersPicker.vue';
import {
  supportRequestVisibility,
  supportRequestVisibilityLabel,
} from '@/Components/SupportRequests/visibility';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/Components/ui/select';
import { supportRequestStatuses } from '@/Constants/statusIcons';
import type { SupportRequestStatus } from '@/Types/enums';
import type { SupportRequestItem, SupportRequestUser } from '@/Types/supportRequests';
import { formatDate } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';
import { safeHref } from '@/Utils/safeHref';

const props = defineProps<{
  supportRequest: SupportRequestItem;
  availableStatuses: Array<{ value: string; label: string; badgeVariant: string }>;
  /** Sent only to those who may assign. */
  assignees?: SupportRequestUser[];
  permissions: {
    can_update: boolean;
    can_update_status: boolean;
    can_assign: boolean;
    can_manage_involved: boolean;
    can_delete: boolean;
    can_restore: boolean;
  };
}>();
const deleteOpen = ref(false);
const statusChanging = ref(false);
const statusValue = computed(() =>
  typeof props.supportRequest.status === 'object'
    ? props.supportRequest.status.value
    : props.supportRequest.status,
);
const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');
const visibilityValue = computed(() => {
  const roleNames =
    supportRequestVisibility(props.supportRequest) === 'roles'
      ? (props.supportRequest.roles?.map((role) => role.name) ?? [])
      : [];

  return roleNames.length > 0
    ? `${supportRequestVisibilityLabel(props.supportRequest)}: ${roleNames.join(', ')}`
    : supportRequestVisibilityLabel(props.supportRequest);
});
const involvedUsers = computed(() => props.supportRequest.involved_users ?? []);
const mentionablesKey = computed(() =>
  [props.supportRequest.assigned_to, ...involvedUsers.value.map((user) => user.id)].join(','),
);
const creatorName = computed(
  () => props.supportRequest.creator?.name ?? props.supportRequest.reporter_name ?? $t('Svečias'),
);
const statusOptions = computed(() =>
  props.availableStatuses.map(({ value }) => ({
    value,
    status: supportRequestStatuses[value as SupportRequestStatus],
  })),
);
const nextActions = computed<RecordNextAction[]>(() =>
  props.permissions.can_manage_involved
    ? [{ key: 'involved', label: $t('Susiję žmonės'), icon: UserPlus, run: openInvolvedSheet }]
    : [],
);
const facts = computed<RecordFact[]>(() => [
  {
    key: 'created',
    size: 'short',
    label: $t('Pateikta'),
    value: formatDate(props.supportRequest.created_at),
  },
  {
    key: 'type',
    size: 'short',
    label: $t('Tipas'),
    value:
      typeof props.supportRequest.type?.name === 'string'
        ? props.supportRequest.type.name
        : (props.supportRequest.type?.name?.[locale.value] ?? '—'),
  },
  { key: 'creator', label: $t('Pateikė'), value: creatorName.value },
  {
    key: 'assignee',
    label: $t('Priskirta'),
    value: props.supportRequest.assignedTo?.name ?? $t('Nepriskirta'),
  },
  { key: 'visibility', label: $t('Matomumas'), value: visibilityValue.value },
  ...(involvedUsers.value.length > 0
    ? [
        {
          key: 'involved',
          size: 'long' as const,
          label: $t('Susiję žmonės'),
          value: involvedUsers.value.map((user) => user.name).join(', '),
        },
      ]
    : []),
]);
const sections = computed<RecordPageSection[]>(() => [
  { value: 'description', label: $t('Aprašymas') },
  { value: 'evidence', label: $t('Failai'), count: props.supportRequest.media?.length },
  { value: 'discussion', label: $t('Diskusija') },
]);
const primaryAction = computed<RecordAction | undefined>(() =>
  props.permissions.can_update ? { key: 'edit', label: $t('common.edit'), icon: Edit } : undefined,
);
const overflowActions = computed<RecordAction[]>(() =>
  props.permissions.can_delete
    ? [
        {
          key: 'delete',
          group: 'delete' as const,
          role: 'delete' as const,
          label: $t('common.delete'),
          icon: Trash2,
          destructive: true,
        },
      ]
    : [],
);
function changeStatus(value: string): void {
  if (value !== statusValue.value) {
    statusChanging.value = true;
    router.patch(
      route('supportRequests.status.update', props.supportRequest.id),
      { status: value },
      {
        preserveScroll: true,
        onFinish: () => {
          statusChanging.value = false;
        },
      },
    );
  }
}
function assign(value: string): void {
  router.patch(
    route('supportRequests.assign', props.supportRequest.id),
    { assigned_to: value === 'unassigned' ? null : value },
    { preserveScroll: true },
  );
}
const involvedSheetOpen = ref(false);
const savingInvolved = ref(false);
const selectedInvolvedUsers = ref<SupportRequestUser[]>([]);
function openInvolvedSheet(): void {
  selectedInvolvedUsers.value = [...involvedUsers.value];
  involvedSheetOpen.value = true;
}
function saveInvolvedUsers(): void {
  router.put(
    route('supportRequests.involvedUsers.sync', props.supportRequest.id),
    { involved_users: selectedInvolvedUsers.value.map((user) => user.id) },
    {
      preserveScroll: true,
      onStart: () => {
        savingInvolved.value = true;
      },
      onFinish: () => {
        savingInvolved.value = false;
      },
      onSuccess: () => {
        involvedSheetOpen.value = false;
      },
    },
  );
}
function handleAction(action: string): void {
  if (action === 'edit') {
    router.visit(route('supportRequests.edit', props.supportRequest.id));
  }

  if (action === 'delete') {
    deleteOpen.value = true;
  }
}
</script>
