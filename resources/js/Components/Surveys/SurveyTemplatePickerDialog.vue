<template>
  <Dialog :open @update:open="emit('update:open', $event)">
    <DialogContent class="flex max-h-[85vh] max-w-xl flex-col" data-slot="survey-template-picker-dialog">
      <DialogHeader>
        <DialogTitle>{{ $t('surveys.editor.bank_dialog_title') }}</DialogTitle>
        <DialogDescription>
          {{ $t('surveys.editor.bank_dialog_description') }}
        </DialogDescription>
      </DialogHeader>

      <div class="relative">
        <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <Input
          v-model="search"
          variant="surface"
          class="pl-9"
          :placeholder="$t('surveys.editor.bank_search_placeholder')"
          data-testid="bank-picker-search"
        />
      </div>

      <div class="min-h-0 flex-1 overflow-y-auto border-y border-border">
        <p v-if="filteredTemplates.length === 0" class="py-8 text-center text-sm text-muted-foreground">
          {{ $t('surveys.editor.bank_empty') }}
        </p>

        <ul v-else class="divide-y divide-border">
          <li v-for="template in filteredTemplates" :key="template.id">
            <button
              type="button"
              :class="[
                'flex min-h-11 w-full items-start justify-between gap-3 px-3 py-3 text-left transition-colors hover:bg-accent',
                'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
              ]"
              :data-testid="`bank-template-${template.id}`"
              @click="pick(template)"
            >
              <div class="min-w-0 flex-1">
                <p class="text-sm font-medium text-foreground">
                  {{ template.question[locale] || template.question.lt || template.title }}
                </p>
                <p class="mt-0.5 text-xs text-muted-foreground">
                  {{ typeLabel(template.type) }}
                  <template v-if="template.group_name[locale] || template.group_name.lt">
                    · {{ template.group_name[locale] || template.group_name.lt }}
                  </template>
                </p>
              </div>
              <Plus class="mt-0.5 size-4 shrink-0 text-brand" aria-hidden="true" />
            </button>
          </li>
        </ul>
      </div>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { Plus, Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';

import type { QuestionTypeOption, SurveyLocale, TemplateEdit } from './types';

const props = defineProps<{
  open: boolean;
  templates: TemplateEdit[];
  questionTypes: QuestionTypeOption[];
  locale: SurveyLocale;
}>();

const emit = defineEmits<{
  'update:open': [open: boolean];
  'select': [template: TemplateEdit];
}>();

const search = ref('');

watch(() => props.open, (isOpen) => {
  if (isOpen) {
    search.value = '';
  }
});

const typeMap = computed(() =>
  Object.fromEntries(props.questionTypes.map(type => [type.value, type.label])),
);

const typeLabel = (type: string): string => typeMap.value[type] ?? type;

const filteredTemplates = computed(() => {
  const needle = search.value.trim().toLowerCase();
  if (!needle) {
    return props.templates;
  }

  return props.templates.filter(template =>
    template.title.toLowerCase().includes(needle)
    || template.question.lt.toLowerCase().includes(needle)
    || template.question.en.toLowerCase().includes(needle)
    || template.group_name.lt.toLowerCase().includes(needle),
  );
});

function pick(template: TemplateEdit): void {
  emit('select', template);
  emit('update:open', false);
}
</script>
