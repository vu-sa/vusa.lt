<template>
  <FormFieldWrapper :id :label :hint>
    <ImageUpload
      v-if="!readOnly"
      v-model:files="files"
      :max
      :existing-urls="existing"
      :accept
      :compress
      cropper
      @remove:existing="emit('remove:existing', $event)"
    />
    <div v-else-if="existing.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
      <img
        v-for="image in existing"
        :key="image.id"
        :src="image.url"
        :alt="image.name ?? ''"
        class="aspect-video w-full rounded-md border border-border object-cover"
      >
    </div>
  </FormFieldWrapper>
</template>

<script setup lang="ts">
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';

import FormFieldWrapper from './FormFieldWrapper.vue';

withDefaults(defineProps<{
  id: string;
  label: string;
  hint?: string;
  existing: { id: string | number; url: string; name?: string }[];
  max: number;
  readOnly?: boolean;
  accept?: string;
  compress?: boolean;
}>(), { compress: undefined });

const files = defineModel<File[]>('files', { required: true });
const emit = defineEmits<{ 'remove:existing': [image: { id: string | number }] }>();
</script>
