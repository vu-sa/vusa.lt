<template>
  <RCBlockToolbarShell
    :content
    :block-key
    :reference
    :can-move-up
    :can-move-down
    :can-delete
    @update:content="$emit('update:content', $event)"
    @move-up="$emit('move-up')"
    @move-down="$emit('move-down')"
    @delete="$emit('delete')"
    @open-form="$emit('open-form')"
  >
    <div class="flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2">
        <FieldLabel>{{ $t('rich-content.width') }}</FieldLabel>
        <RCWidthPicker
          :model-value="currentWidth"
          :allowed-widths
          @update:model-value="$emit('update:content', withWidth(content, $event))"
        />
      </div>
      <FormBlockFields
        :form-id="content.options?.formId"
        :show-title="content.options?.showTitle === true"
        @update:form-id="setOption('formId', $event ?? null)"
        @update:show-title="setOption('showTitle', $event)"
      />
    </div>
  </RCBlockToolbarShell>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { FieldLabel } from '@/Components/ui/field';

import { withWidth } from '../Editor/blockWidth';
import RCBlockToolbarShell from '../Editor/Fullscreen/RCBlockToolbarShell.vue';
import RCWidthPicker from '../Editor/RCWidthPicker.vue';
import { getContentType, type BlockWidth, type ContentPart } from '../Types';
import FormBlockFields from './FormBlockFields.vue';

const props = defineProps<{
  content: ContentPart;
  blockKey: string;
  reference?: Element | null;
  canMoveUp: boolean;
  canMoveDown: boolean;
  canDelete: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:content', value: ContentPart): void;
  (e: 'move-up'): void;
  (e: 'move-down'): void;
  (e: 'delete'): void;
  (e: 'open-form'): void;
}>();

const contentType = getContentType('form');
const allowedWidths = contentType.allowedWidths ?? [contentType.defaultWidth];
const currentWidth = computed(
  () => (props.content.options?.width as BlockWidth | undefined) ?? contentType.defaultWidth,
);

function setOption(key: 'formId' | 'showTitle', value: string | boolean | null) {
  emit('update:content', {
    ...props.content,
    options: { ...(props.content.options ?? {}), [key]: value },
  });
}
</script>
