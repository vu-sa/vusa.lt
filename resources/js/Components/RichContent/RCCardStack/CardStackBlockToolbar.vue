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
      <!-- Card management -->
      <RCBlockItemList
        :items="cards"
        :heading="$t('rich-content.cards')"
        :add-label="$t('rich-content.add_card')"
        add-button-attr="data-rc-toolbar-add-card"
        :remove-label="$t('rich-content.remove_card')"
        :action-title="$t('rich-content.icon')"
        :create-item="createCard"
        :get-title="(card, index) => card.title || `${$t('rich-content.cards')} ${index + 1}`"
        :get-subtitle="(card) => card.description"
        @update:items="updateCards"
        @select="activeCardIndexForIcon = $event"
      >
        <template #thumbnail="{ item }">
          <RCIcon v-if="item.icon" :name="item.icon" class="size-4 text-brand" />
          <IFluentStack24Regular v-else class="size-4 text-muted-foreground" />
        </template>
        <template #action-icon>
          <IFluentStar24Regular class="size-3.5" />
        </template>
      </RCBlockItemList>

      <!-- Card Stack Options -->
      <div class="space-y-2 border-t border-border pt-1">
        <div class="flex items-center justify-between">
          <span class="text-xs text-muted-foreground">{{
            $t('rich-content.enable_autoplay')
          }}</span>
          <Switch
            :model-value="asBoolean(stackOptions.autoplay)"
            @update:model-value="setOption('autoplay', $event)"
          />
        </div>
        <div v-if="asBoolean(stackOptions.autoplay)" class="flex items-center justify-between">
          <span class="text-xs text-muted-foreground">{{ $t('rich-content.autoplay_delay') }}</span>
          <Input
            :model-value="stackOptions.autoplayDelay ?? 5000"
            type="number"
            min="2000"
            max="30000"
            step="1000"
            class="h-7 w-20 text-xs"
            @update:model-value="setOption('autoplayDelay', Number($event))"
          />
        </div>
        <Field>
          <FieldLabel class="text-xs">
            {{ $t('rich-content.hint_text') }}
          </FieldLabel>
          <Input
            :model-value="stackOptions.hintText ?? ''"
            type="text"
            class="h-7 text-xs"
            :placeholder="$t('rich-content.example_hint_text')"
            @update:model-value="setOption('hintText', $event)"
          />
        </Field>
      </div>

      <!-- Width picker -->
      <div
        v-if="allowedWidths.length > 1"
        class="flex items-center justify-between border-t border-border pt-3"
      >
        <FieldLabel>{{ $t('rich-content.width') }}</FieldLabel>
        <RCWidthPicker :model-value="currentWidth" :allowed-widths @update:model-value="setWidth" />
      </div>

      <!-- Section Options -->
      <RCSectionToolbarOptions v-model="sectionOptions" :presentation-disabled />
    </div>

    <!-- Icon selection dialog -->
    <Dialog
      :open="activeCardIndexForIcon !== null"
      @update:open="
        (open) => {
          if (!open) activeCardIndexForIcon = null;
        }
      "
    >
      <DialogContent class="max-w-sm">
        <DialogHeader>
          <DialogTitle>{{ $t('rich-content.icon') }}</DialogTitle>
        </DialogHeader>
        <div v-if="activeCardIndexForIcon !== null && cards[activeCardIndexForIcon]" class="py-2">
          <RCIconSelect
            :model-value="cards[activeCardIndexForIcon].icon"
            allow-none
            @update:model-value="updateCardIcon"
          />
        </div>
      </DialogContent>
    </Dialog>
  </RCBlockToolbarShell>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';
import IFluentStack24Regular from '~icons/fluent/stack24-regular';
import IFluentStar24Regular from '~icons/fluent/star24-regular';

import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { Field, FieldLabel } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
import { Switch } from '@/Components/ui/switch';
import type { CardStack, SectionOptions } from '@/Types/contentParts';

import { asBoolean } from '../booleanish';
import { withWidth } from '../Editor/blockWidth';
import RCBlockItemList from '../Editor/Fullscreen/RCBlockItemList.vue';
import RCBlockToolbarShell from '../Editor/Fullscreen/RCBlockToolbarShell.vue';
import { patchItem } from '../Editor/imageList';
import RCSectionToolbarOptions from '../Editor/RCSectionToolbarOptions.vue';
import RCWidthPicker from '../Editor/RCWidthPicker.vue';
import RCIcon from '../RCIcon.vue';
import RCIconSelect from '../RCIconSelect.vue';
import { getContentType, type BlockWidth, type ContentPart } from '../Types';

type CardItem = CardStack['json_content'][number];

const props = defineProps<{
  content: ContentPart;
  blockKey: string;
  reference?: Element | null;
  canMoveUp: boolean;
  canMoveDown: boolean;
  canDelete: boolean;
  presentationDisabled?: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:content', value: ContentPart): void;
  (e: 'move-up'): void;
  (e: 'move-down'): void;
  (e: 'delete'): void;
  (e: 'open-form'): void;
}>();

const cards = computed<CardItem[]>(() =>
  Array.isArray(props.content.json_content) ? props.content.json_content : [],
);
const stackOptions = computed<CardStack['options']>(
  () => (props.content.options ?? {}) as CardStack['options'],
);
const activeCardIndexForIcon = ref<number | null>(null);

const contentType = computed(() => getContentType('card-stack'));
const allowedWidths = computed<BlockWidth[]>(
  () => contentType.value.allowedWidths ?? [contentType.value.defaultWidth],
);
const currentWidth = computed<BlockWidth>(
  () => (stackOptions.value?.width as BlockWidth | undefined) ?? contentType.value.defaultWidth,
);

const sectionOptions = computed<SectionOptions>({
  get: () => (props.content.options ?? {}) as SectionOptions,
  set: (val) => emit('update:content', { ...props.content, options: val }),
});

function setOption(key: keyof CardStack['options'], value: unknown): void {
  emit('update:content', {
    ...props.content,
    options: {
      ...stackOptions.value,
      [key]: value,
    },
  });
}

function setWidth(width: BlockWidth): void {
  emit('update:content', withWidth(props.content, width));
}

function updateCards(newCards: CardItem[]): void {
  emit('update:content', {
    ...props.content,
    json_content: newCards,
  });
}

function createCard(): CardItem {
  return {
    icon: '',
    title: '',
    description: '',
  };
}

function updateCardIcon(icon: string): void {
  if (activeCardIndexForIcon.value === null) return;
  updateCards(patchItem(cards.value, activeCardIndexForIcon.value, { icon }));
  activeCardIndexForIcon.value = null;
}
</script>
