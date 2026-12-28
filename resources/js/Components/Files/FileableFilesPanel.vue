<template>
  <div
    ref="dropZoneRef"
    data-slot="fileable-files-panel"
    :class="[
      'relative',
      isOverDropZone &&
        canUpload &&
        allFiles.length > 0 &&
        'outline-1 outline-offset-4 outline-brand outline-dashed',
    ]"
  >
    <StagingNote v-if="canUpload" topic="sharepoint" class="mb-3" />
    <div v-if="loading" class="space-y-2">
      <Skeleton v-for="n in 3" :key="n" class="h-12 w-full" />
    </div>

    <div v-else-if="allFiles.length === 0" class="space-y-4">
      <FileDropEmptyState
        :title="entityText('empty', 'file')"
        :description="canUpload ? $t('files.record.drop_hint') : undefined"
        :can-upload="Boolean(canUpload)"
        :actions="emptyActions"
        @action="handleEmptyAction"
        @files="(files) => openUpload(null, files)"
      />

      <p class="text-xs text-muted-foreground" data-slot="fileable-files-privacy">
        {{ $t('files.record.privacy_note') }}
        <a
          :href="filesDocsHref"
          target="_blank"
          rel="noopener noreferrer"
          class="underline underline-offset-4 hover:text-foreground"
          >{{ $t('Plačiau') }}</a
        ><template v-if="folderUrl">
          ·
          <a
            :href="safeHref(folderUrl)"
            target="_blank"
            rel="noopener noreferrer"
            class="underline underline-offset-4 hover:text-foreground"
            data-slot="fileable-sharepoint-folder"
            >{{ $t('files.record.open_in_sharepoint') }}</a
          >
        </template>
      </p>
    </div>

    <OverviewSection
      v-else
      variant="home"
      content-ruled
      :title="$t('Failai')"
      :icon="FolderOpen"
      :count="allFiles.length"
    >
      <template v-if="canUpload" #actions>
        <SectionHeaderAction :icon="Upload" :label="$t('Įkelti failus')" @click="openUpload()" />
      </template>

      <div class="space-y-6">
        <ul
          v-if="primaryTypes.length || otherFiles.length"
          :class="ROW_LIST_PANEL_CLASS"
          data-slot="fileable-primary-files"
        >
          <template v-for="type in primaryTypes" :key="type">
            <FileRow
              v-for="file in filesOfType(type)"
              :key="file.id"
              :file
              :can-delete
              @copy="copyLink"
              @delete="fileToDelete = $event"
              @revoke="linkToRevoke = $event"
            />
            <li v-if="filesOfType(type).length === 0" :class="ROW_PADDING_CLASS">
              <FillActionButton
                v-if="canUpload"
                :data-missing-type="type"
                :label="`${$t('Neįkelta')}: ${$t(fileTypeLabel(type)).toLowerCase()}`"
                :icon="Upload"
                @click="openUpload(type)"
              />
              <p v-else class="flex min-h-9 items-center gap-2 text-sm text-muted-foreground">
                <CircleDashed class="size-4 shrink-0" aria-hidden="true" />
                {{ $t('Neįkelta') }}: {{ $t(fileTypeLabel(type)).toLowerCase() }}
              </p>
            </li>
          </template>
          <FileRow
            v-for="file in otherFiles"
            :key="file.id"
            :file
            :can-delete
            @copy="copyLink"
            @delete="fileToDelete = $event"
            @revoke="linkToRevoke = $event"
          />
        </ul>
      </div>

      <p class="mt-1 text-xs text-muted-foreground" data-slot="fileable-files-privacy">
        {{ $t('files.record.privacy_note') }}
        <a
          :href="filesDocsHref"
          target="_blank"
          rel="noopener noreferrer"
          class="underline underline-offset-4 hover:text-foreground"
          >{{ $t('Plačiau') }}</a
        ><template v-if="folderUrl">
          ·
          <a
            :href="safeHref(folderUrl)"
            target="_blank"
            rel="noopener noreferrer"
            class="underline underline-offset-4 hover:text-foreground"
            data-slot="fileable-sharepoint-folder"
            >{{ $t('files.record.open_in_sharepoint') }}</a
          >
        </template>
      </p>
    </OverviewSection>

    <FileableUploadSheet
      v-if="canUpload"
      v-model:open="uploadOpen"
      :fileable
      :primary-types
      :existing-types
      :default-date
      :preset-type
      :initial-files
    />

    <ConfirmDialog
      :open="fileToDelete !== null"
      :title="$t('trash.delete_named', { name: fileToDelete?.name ?? '' })"
      :description="
        $t('Failas bus perkeltas į SharePoint šiukšliadėžę, o jo vieša nuoroda nustos veikti.')
      "
      :confirm-label="$t('common.delete')"
      destructive
      @update:open="
        (open) => {
          if (!open) fileToDelete = null;
        }
      "
      @confirm="deleteFile"
    />

    <ConfirmDialog
      :open="linkToRevoke !== null"
      :title="$t('files.record.revoke_title')"
      :description="$t('files.record.revoke_description')"
      :confirm-label="$t('Atšaukti nuorodą')"
      destructive
      @update:open="
        (open) => {
          if (!open) linkToRevoke = null;
        }
      "
      @confirm="revokeLink"
    />
  </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CircleDashed, FolderOpen, Upload } from '@lucide/vue';
import { useClipboard, useDropZone } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { ROW_LIST_PANEL_CLASS, ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import {
  ConfirmDialog,
  FillActionButton,
  OverviewSection,
  SectionHeaderAction,
} from '@/Components/Patterns';
import StagingNote from '@/Components/StagingNote.vue';
import { Skeleton } from '@/Components/ui/skeleton';
import { apiRequest } from '@/Composables/apiRequest';
import { useDocsHref } from '@/Composables/useDocsHref';
import { useToasts } from '@/Composables/useToasts';
import { type FileableFileType, fileTypeLabel } from '@/Constants/fileTypes';
import { entityText } from '@/Utils/entityText';
import { safeHref } from '@/Utils/safeHref';

import FileRow from './FileableFileRow.vue';
import FileableUploadSheet from './FileableUploadSheet.vue';
import FileDropEmptyState, { type FileDropAction } from './FileDropEmptyState.vue';
import type { FileableFileItem } from './types';

const props = withDefaults(
  defineProps<{
    fileable: { id: string | number; type: string };
    /** Undefined while a deferred prop is still loading. */
    files?: FileableFileItem[];
    canUpload?: boolean;
    canDelete?: boolean;
    /** Always shown, as a slot to fill when missing (a meeting's protocol and report). */
    primaryTypes?: FileableFileType[];
    defaultDate?: string;
    /** The record's folder in SharePoint itself; only set for people who manage the record. */
    folderUrl?: string | null;
  }>(),
  {
    files: undefined,
    folderUrl: null,
    primaryTypes: () => [],
    defaultDate: undefined,
  },
);

const toasts = useToasts();

const uploadOpen = ref(false);
const presetType = ref<FileableFileType | null>(null);
const initialFiles = ref<File[]>([]);
const fileToDelete = ref<FileableFileItem | null>(null);
const linkToRevoke = ref<FileableFileItem | null>(null);
const filesDocsHref = useDocsHref('/visak/failai');
const dropZoneRef = ref<HTMLElement | null>(null);

const loading = computed(() => props.files === undefined);
const allFiles = computed(() => props.files ?? []);
const existingTypes = computed(() =>
  allFiles.value.map((file) => file.file_type).filter((type): type is string => !!type),
);

const hasProtocolSlot = computed(() => props.primaryTypes.includes('Protokolai'));
const emptyActions = computed<FileDropAction[]>(() =>
  hasProtocolSlot.value
    ? [
        { key: 'protocol', label: $t('files.record.upload_protocol'), icon: Upload, primary: true },
        { key: 'other', label: $t('files.record.upload_other'), icon: Upload },
      ]
    : [{ key: 'other', label: $t('Įkelti failus'), icon: Upload, primary: true }],
);

const handleEmptyAction = (key: string) => {
  openUpload(key === 'protocol' ? 'Protokolai' : null);
};

const filesOfType = (type: string) => allFiles.value.filter((file) => file.file_type === type);
const otherFiles = computed(() =>
  allFiles.value.filter((file) => !props.primaryTypes.includes(file.file_type as FileableFileType)),
);

const openUpload = (type: FileableFileType | null = null, files: File[] = []) => {
  presetType.value = type;
  initialFiles.value = files;
  uploadOpen.value = true;
};

const { isOverDropZone } = useDropZone(dropZoneRef, {
  onDrop: (files) => {
    if (props.canUpload && files?.length && !uploadOpen.value && allFiles.value.length > 0) {
      openUpload(null, files);
    }
  },
  multiple: true,
});

const { copy: copyUrl } = useClipboard({ legacy: true });

const copyLink = async (file: FileableFileItem) => {
  try {
    const result = await apiRequest<{ url?: string }>(route('fileableFiles.publicLink', file.id), {
      method: 'POST',
    });
    if (!result.ok) {
      if (result.status === 419) return;
      toasts.error((result.status === 0 ? null : result.message) ?? $t('common.link_copy_failed'));
      return;
    }

    await copyUrl(result.data?.url ?? '');
    toasts.success($t('common.link_copied'));
  } catch {
    toasts.error($t('common.link_copy_failed'));
  }
};

const deleteFile = () => {
  const file = fileToDelete.value;
  fileToDelete.value = null;

  if (file) {
    router.delete(route('fileableFiles.destroy', file.id), { preserveScroll: true });
  }
};

const revokeLink = () => {
  const file = linkToRevoke.value;
  linkToRevoke.value = null;

  if (file) {
    router.delete(route('fileableFiles.revokePublicLink', file.id), { preserveScroll: true });
  }
};
</script>
