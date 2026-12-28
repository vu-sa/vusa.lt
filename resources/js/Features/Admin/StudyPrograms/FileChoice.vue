<template>
  <div class="space-y-2">
    <input
      :id
      ref="input"
      type="file"
      class="sr-only"
      tabindex="-1"
      :accept
      :multiple
      :aria-label="buttonLabel"
      @change="choose"
    />
    <ul v-if="files.length > 0" class="max-w-2xl divide-y divide-border border-y border-border">
      <li
        v-for="(file, index) in files"
        :key="`${file.name}-${index}`"
        class="flex min-h-11 items-center gap-3 py-1.5"
      >
        <FileText class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ file.name }}</span>
        <Button
          type="button"
          variant="ghost"
          size="icon-sm"
          class="u-touch"
          :aria-label="$t('Pašalinti :name', { name: file.name })"
          @click="
            emit(
              'change',
              files.filter((_, at) => at !== index),
            )
          "
        >
          <X class="size-4" />
        </Button>
      </li>
    </ul>
    <Button
      v-if="multiple || files.length === 0"
      type="button"
      variant="outline"
      class="u-touch"
      :aria-describedby="error ? `${id}-error` : undefined"
      @click="input?.click()"
    >
      <Upload class="size-4" aria-hidden="true" />
      {{ buttonLabel }}
    </Button>
    <p v-if="error" :id="`${id}-error`" role="alert" class="text-sm text-destructive">
      {{ error }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { FileText, Upload, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { useTemplateRef } from 'vue';

import { Button } from '@/Components/ui/button';

const props = defineProps<{
  id: string;
  accept: string;
  buttonLabel: string;
  files: File[];
  multiple?: boolean;
  error?: string | null;
}>();

const emit = defineEmits<{ change: [files: File[]] }>();
const input = useTemplateRef<HTMLInputElement>('input');

function choose(event: Event): void {
  const target = event.target as HTMLInputElement;
  const chosen = [...(target.files ?? [])];
  // Cleared so choosing the same file again still fires a change.
  target.value = '';
  if (chosen.length > 0) emit('change', props.multiple ? [...props.files, ...chosen] : chosen);
}
</script>
