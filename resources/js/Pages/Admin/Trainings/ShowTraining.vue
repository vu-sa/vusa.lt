<template>
  <OverviewPage :title="training.title" :lead="meta">
    <template v-if="actions.length" #actions>
      <RecordActionMenu :actions trigger-size="compact" @select="onAction" />
    </template>

    <div class="max-w-3xl space-y-10">
      <WikiProse
        v-if="training.description"
        :html="training.description"
        :pages="linkedPages"
        prose-class="max-w-prose text-foreground"
        data-slot="training-description"
      />

      <FileableFilesPanel
        v-if="training.files.length || editing"
        :fileable="{ id: training.id, type: 'Training' }"
        :files="training.files"
        :can-upload="editing !== null"
        :can-delete="editing !== null"
        :default-date="training.date"
        :folder-url="editing?.training.folderUrl"
      />

      <OverviewSection
        v-if="links.length"
        variant="home"
        content-ruled
        :title="$t('trainings.links')"
        :icon="LinkIcon"
        :count="links.length"
        data-slot="training-links"
      >
        <ul :class="ROW_LIST_PANEL_CLASS">
          <li v-for="link in links" :key="link.href">
            <a
              :href="link.href"
              target="_blank"
              rel="noopener noreferrer"
              :class="[ROW_LINK_CLASS, 'items-center! hover:bg-foreground/[0.05]']"
            >
              <span class="min-w-0 flex-1">
                <span class="block font-semibold text-foreground">{{ link.label }}</span>
                <span class="block truncate text-xs text-muted-foreground">{{ link.host }}</span>
              </span>
              <ArrowUpRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
            </a>
          </li>
        </ul>
      </OverviewSection>

      <EmptyState
        v-if="isEmpty"
        heading-tag="h2"
        :icon="GraduationCap"
        :title="entityText('empty', 'file')"
      />
    </div>

    <template v-if="editing">
      <TrainingSheet v-model:open="editOpen" :training="editing.training" :scope="editing" />
      <ActivityLogSheet
        :key="training.id"
        v-model:open="historyOpen"
        subject-type="training"
        :subject-id="training.id"
        hide-trigger
      />
    </template>
    <ConfirmDialog
      v-if="canDelete"
      v-model:open="deleteOpen"
      v-bind="deleteDialog(training.title, { entity: 'training', irreversible: true })"
      @confirm="destroy"
    />
  </OverviewPage>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
  ArrowUpRight,
  GraduationCap,
  History,
  Link as LinkIcon,
  Pencil,
  Trash2,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, ref, watch } from 'vue';

import ActivityLogSheet from '@/Components/ActivityLog/ActivityLogSheet.vue';
import { ROW_LINK_CLASS, ROW_LIST_PANEL_CLASS } from '@/Components/Collection/rowList';
import { FileableFilesPanel } from '@/Components/Files';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import {
  ConfirmDialog,
  EmptyState,
  OverviewSection,
  RecordActionMenu,
} from '@/Components/Patterns';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { enterTraining } from '@/Composables/useRecordTrail';
import WikiProse from '@/Features/Admin/Knowledge/WikiProse.vue';
import TrainingSheet from '@/Features/Admin/Trainings/TrainingSheet.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type {
  TrainingEditData,
  TrainingPage,
  TrainingScope,
  WikiPageSummary,
} from '@/Types/learning';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';
import { safeHref } from '@/Utils/safeHref';

const props = defineProps<{
  training: TrainingPage;
  linkedPages: Record<string, WikiPageSummary>;
  /** Null when the reader may not edit it. */
  editing: ({ training: TrainingEditData } & TrainingScope) | null;
  canDelete: boolean;
}>();

const { formatDate } = useDateFormatter();
const editOpen = ref(false);
const historyOpen = ref(false);
const deleteOpen = ref(false);

const meta = computed(() =>
  [formatDate(props.training.date), props.training.tenant].filter(Boolean).join(' · '),
);
const links = computed(() =>
  props.training.links.flatMap((link) => {
    const href = safeHref(link.url);
    return href
      ? [{ label: link.label, href, host: href.replace(/^https?:\/\/(www\.)?/, '').split('/')[0] }]
      : [];
  }),
);
const isEmpty = computed(
  () =>
    !props.editing &&
    !props.training.files.length &&
    !links.value.length &&
    !props.training.description,
);
const actions = computed<AdminRecordAction[]>(() => [
  ...(props.editing
    ? [
        { key: 'edit', label: $t('common.edit'), icon: Pencil },
        { key: 'history', group: 'view' as const, label: $t('activity.title'), icon: History },
      ]
    : []),
  ...(props.canDelete
    ? [{ key: 'delete', label: $t('common.delete'), icon: Trash2, destructive: true }]
    : []),
]);

function onAction(key: string): void {
  if (key === 'edit') editOpen.value = true;
  if (key === 'history') historyOpen.value = true;
  if (key === 'delete') deleteOpen.value = true;
}

function destroy(): void {
  deleteOpen.value = false;
  router.delete(route('trainings.destroy', props.training.id));
}

const enterTrail = () => enterTraining({ id: props.training.id, title: props.training.title });
onMounted(enterTrail);
watch(() => props.training.id, enterTrail);
</script>
