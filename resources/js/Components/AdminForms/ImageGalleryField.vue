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
    <div v-else-if="existing.length" class="@container">
      <div class="grid grid-cols-2 gap-3 @md:grid-cols-3 @3xl:grid-cols-4">
        <img
          v-for="image in existing"
          :key="image.id"
          :src="image.url"
          :alt="image.name ?? ''"
          class="aspect-[4/3] w-full rounded-md border border-border object-cover"
        />
      </div>
    </div>
  </FormFieldWrapper>
</template>

<script setup lang="ts">
import ImageUpload from '@/Components/FileUpload/ImageUpload.vue';

import FormFieldWrapper from './FormFieldWrapper.vue';

withDefaults(
  defineProps<{
    id: string;
    label: string;
    hint?: string;
    existing: { id: string | number; url: string; name?: string }[];
    max: number;
    readOnly?: boolean;
    accept?: string;
    compress?: boolean;
  }>(),
  { compress: undefined },
);

const files = defineModel<File[]>('files', { required: true });
const emit = defineEmits<{ 'remove:existing': [image: { id: string | number }] }>();
</script>
