<template>
  <div>
    <Button variant="ghost" size="sm" data-slot="tree-picture-button" @click="take">
      <Camera class="size-4" aria-hidden="true" />
      {{ $t('season.picture.take') }}
    </Button>

    <Dialog v-model:open="open">
      <DialogContent
        class="max-h-[94svh] overflow-y-auto sm:max-w-md"
        data-slot="tree-picture-dialog"
      >
        <DialogHeader>
          <DialogTitle>{{ $t('season.picture.title') }}</DialogTitle>
          <DialogDescription>{{ $t('season.picture.description') }}</DialogDescription>
        </DialogHeader>

        <div
          class="flex aspect-[5/6] max-h-[55svh] items-center justify-center border border-border bg-muted"
        >
          <p v-if="error" class="p-4 text-center text-sm text-status-danger" role="alert">
            {{ error }}
          </p>
          <img
            v-else-if="preview"
            :src="preview"
            :alt="$t('season.picture.preview')"
            class="h-full w-full object-contain"
          />
          <Spinner v-else />
        </div>

        <DialogFooter>
          <Button variant="outline" @click="open = false">
            {{ $t('common.cancel') }}
          </Button>
          <Button :disabled="!picture || saving" data-slot="tree-picture-save" @click="save">
            <Spinner v-if="saving" />
            {{ $t('common.save') }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { Camera } from '@lucide/vue';
import { useObjectUrl } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, shallowRef } from 'vue';

import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Spinner } from '@/Components/ui/spinner';
import { apiRequest } from '@/Composables/useApi';
import { useToasts } from '@/Composables/useToasts';

import { takeTreePicture } from './treePicture';

const props = defineProps<{
  year: number;
  /** The page whose tree is pictured. */
  page: HTMLElement | null;
}>();

const toasts = useToasts();
const open = ref(false);
const saving = ref(false);
const error = ref<string | null>(null);
const picture = shallowRef<Blob>();
const preview = useObjectUrl(picture);

const take = async () => {
  if (!props.page) {
    return;
  }
  picture.value = undefined;
  error.value = null;
  open.value = true;
  try {
    picture.value = await takeTreePicture(props.page);
  } catch {
    error.value = $t('season.tree.error');
  }
};

const save = async () => {
  if (!picture.value) {
    return;
  }
  const body = new FormData();
  body.append('picture', picture.value, 'tree.jpg');
  saving.value = true;
  const result = await apiRequest(
    route('api.v1.admin.seasonTree.picture.save', { year: props.year }),
    { method: 'POST', body, showErrorToast: true },
  );
  saving.value = false;

  if (result.ok) {
    open.value = false;
    toasts.success($t('season.picture.saved'));
  }
};
</script>
