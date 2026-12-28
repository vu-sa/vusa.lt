<template>
  <RCBlockToolbarShell
    :dialog-open="activeSlideIndexForImage !== null"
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
      <!-- Slide management -->
      <RCBlockItemList
        :items="slides"
        :heading="$t('rich-content.slides')"
        :add-label="$t('rich-content.add_slide')"
        add-button-attr="data-rc-toolbar-add-slide"
        :remove-label="$t('rich-content.remove_slide')"
        :action-title="$t('rich-content.select_image')"
        :create-item="createSlide"
        :get-title="(slide, index) => slide.title || `${$t('rich-content.slide')} ${index + 1}`"
        :get-subtitle="(slide) => slide.badge"
        @update:items="updateSlides"
        @select="activeSlideIndexForImage = $event"
      >
        <template #thumbnail="{ item }">
          <img
            v-if="item.imageSrc"
            :src="item.imageSrc"
            :alt="item.imageAlt || ''"
            class="size-full object-cover"
          />
          <IFluentImage24Regular v-else class="size-4 text-muted-foreground" />
        </template>
        <template #action-icon>
          <IFluentImage24Regular class="size-3.5" />
        </template>
      </RCBlockItemList>

      <!-- Carousel Options -->
      <div class="space-y-2 border-t border-border pt-1">
        <div class="flex items-center justify-between">
          <span class="text-xs text-muted-foreground">{{
            $t('rich-content.show_navigation')
          }}</span>
          <Switch
            :model-value="asBoolean(carouselOptions.showNavigation ?? true)"
            @update:model-value="setOption('showNavigation', $event)"
          />
        </div>
        <div class="flex items-center justify-between">
          <span class="text-xs text-muted-foreground">{{
            $t('rich-content.show_thumbnails')
          }}</span>
          <Switch
            :model-value="asBoolean(carouselOptions.showThumbnails ?? true)"
            @update:model-value="setOption('showThumbnails', $event)"
          />
        </div>
        <div class="flex items-center justify-between">
          <span class="text-xs text-muted-foreground">{{
            $t('rich-content.enable_autoplay')
          }}</span>
          <Switch
            :model-value="asBoolean(carouselOptions.autoplay)"
            @update:model-value="setOption('autoplay', $event)"
          />
        </div>
        <div v-if="asBoolean(carouselOptions.autoplay)" class="flex items-center justify-between">
          <span class="text-xs text-muted-foreground">{{ $t('rich-content.autoplay_delay') }}</span>
          <Input
            :model-value="carouselOptions.autoplayDelay ?? 8000"
            type="number"
            min="2000"
            max="30000"
            step="1000"
            class="h-7 w-20 text-xs"
            @update:model-value="setOption('autoplayDelay', Number($event))"
          />
        </div>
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

    <template #dialogs>
      <ImageSelector
        :show-modal="activeSlideIndexForImage !== null"
        selection-type="image"
        @update:show-modal="
          (open) => {
            if (!open) activeSlideIndexForImage = null;
          }
        "
        @submit="onSlideImageSubmit"
      />
    </template>
  </RCBlockToolbarShell>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';
import IFluentImage24Regular from '~icons/fluent/image24-regular';

import ImageSelector from '@/Components/TipTap/ImageSelector.vue';
import { FieldLabel } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
import { Switch } from '@/Components/ui/switch';
import type { CarouselSlideDeck, SectionOptions } from '@/Types/contentParts';

import { asBoolean } from '../booleanish';
import { withWidth } from '../Editor/blockWidth';
import RCBlockItemList from '../Editor/Fullscreen/RCBlockItemList.vue';
import RCBlockToolbarShell from '../Editor/Fullscreen/RCBlockToolbarShell.vue';
import { patchItem } from '../Editor/imageList';
import RCSectionToolbarOptions from '../Editor/RCSectionToolbarOptions.vue';
import RCWidthPicker from '../Editor/RCWidthPicker.vue';
import { getContentType, type BlockWidth, type ContentPart } from '../Types';

type Slide = CarouselSlideDeck['json_content'][number];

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

const slides = computed<Slide[]>(() =>
  Array.isArray(props.content.json_content) ? props.content.json_content : [],
);
const carouselOptions = computed<CarouselSlideDeck['options']>(
  () => (props.content.options ?? {}) as CarouselSlideDeck['options'],
);
const activeSlideIndexForImage = ref<number | null>(null);

const contentType = computed(() => getContentType('carousel-slide-deck'));
const allowedWidths = computed<BlockWidth[]>(
  () => contentType.value.allowedWidths ?? [contentType.value.defaultWidth],
);
const currentWidth = computed<BlockWidth>(
  () => (carouselOptions.value?.width as BlockWidth | undefined) ?? contentType.value.defaultWidth,
);

const sectionOptions = computed<SectionOptions>({
  get: () => (props.content.options ?? {}) as SectionOptions,
  set: (val) => emit('update:content', { ...props.content, options: val }),
});

function setOption(key: keyof CarouselSlideDeck['options'], value: unknown): void {
  emit('update:content', {
    ...props.content,
    options: {
      ...carouselOptions.value,
      [key]: value,
    },
  });
}

function setWidth(width: BlockWidth): void {
  emit('update:content', withWidth(props.content, width));
}

function updateSlides(newSlides: Slide[]): void {
  emit('update:content', {
    ...props.content,
    json_content: newSlides,
  });
}

function createSlide(): Slide {
  return {
    icon: 'info',
    badge: '',
    title: '',
    description: '',
    imageSrc: '',
    imageAlt: '',
    imageLeft: false,
    decorations: [],
  };
}

function onSlideImageSubmit(img: { src: string; alt: string }): void {
  if (activeSlideIndexForImage.value === null) return;
  updateSlides(
    patchItem(slides.value, activeSlideIndexForImage.value, {
      imageSrc: img.src,
      imageAlt: img.alt,
    }),
  );
  activeSlideIndexForImage.value = null;
}
</script>
