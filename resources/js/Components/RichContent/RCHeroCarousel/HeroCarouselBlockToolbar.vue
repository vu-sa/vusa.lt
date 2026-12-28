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
        :remove-label="$t('rich-content.remove_slide')"
        :action-title="$t('rich-content.select_image')"
        :create-item="createSlide"
        :get-title="(slide, index) => slide.title || `${$t('rich-content.slide')} ${index + 1}`"
        :get-subtitle="(slide) => slide.eyebrow"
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

      <!-- Carousel / Slide Options -->
      <div class="grid grid-cols-2 gap-2">
        <Field>
          <FieldLabel>{{ $t('rich-content.carousel_height') }}</FieldLabel>
          <Select
            :model-value="carouselOptions.height ?? 'md'"
            @update:model-value="setOption('height', $event)"
          >
            <SelectTrigger>
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="sm">
                {{ $t('rich-content.small') }}
              </SelectItem>
              <SelectItem value="md">
                {{ $t('rich-content.medium') }}
              </SelectItem>
              <SelectItem value="lg">
                {{ $t('rich-content.large') }}
              </SelectItem>
            </SelectContent>
          </Select>
        </Field>

        <Field>
          <FieldLabel>{{ $t('rich-content.scrim_strength') }}</FieldLabel>
          <Select
            :model-value="carouselOptions.scrim ?? 'medium'"
            @update:model-value="setOption('scrim', $event)"
          >
            <SelectTrigger>
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="light">
                {{ $t('rich-content.scrim_light') }}
              </SelectItem>
              <SelectItem value="medium">
                {{ $t('rich-content.scrim_medium') }}
              </SelectItem>
              <SelectItem value="strong">
                {{ $t('rich-content.scrim_strong') }}
              </SelectItem>
              <SelectItem value="dark">
                {{ $t('rich-content.scrim_dark') }}
              </SelectItem>
            </SelectContent>
          </Select>
        </Field>
      </div>

      <!-- Multi-slide controls toggle -->
      <template v-if="slides.length > 1">
        <div class="flex items-center justify-between pt-1">
          <span class="text-xs text-muted-foreground">{{ $t('rich-content.show_arrows') }}</span>
          <Switch
            :model-value="asBoolean(carouselOptions.showArrows ?? true)"
            @update:model-value="setOption('showArrows', $event)"
          />
        </div>
        <div class="flex items-center justify-between">
          <span class="text-xs text-muted-foreground">{{
            $t('rich-content.show_indicators')
          }}</span>
          <Switch
            :model-value="asBoolean(carouselOptions.showIndicators ?? true)"
            @update:model-value="setOption('showIndicators', $event)"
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
      </template>

      <div class="flex items-center justify-between pt-1">
        <span class="text-xs text-muted-foreground">{{ $t('rich-content.grayscale_photo') }}</span>
        <Switch
          :model-value="asBoolean(carouselOptions.grayscale ?? true)"
          @update:model-value="setOption('grayscale', $event)"
        />
      </div>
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
import { Field, FieldLabel } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/Components/ui/select';
import { Switch } from '@/Components/ui/switch';
import type { HeroCarousel } from '@/Types/contentParts';

import { asBoolean } from '../booleanish';
import RCBlockItemList from '../Editor/Fullscreen/RCBlockItemList.vue';
import RCBlockToolbarShell from '../Editor/Fullscreen/RCBlockToolbarShell.vue';
import { patchItem } from '../Editor/imageList';
import type { ContentPart } from '../Types';

type Slide = HeroCarousel['json_content'][number];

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

const slides = computed<Slide[]>(() =>
  Array.isArray(props.content.json_content) ? props.content.json_content : [],
);
const carouselOptions = computed<HeroCarousel['options']>(
  () => (props.content.options ?? {}) as HeroCarousel['options'],
);
const activeSlideIndexForImage = ref<number | null>(null);

function setOption(key: keyof HeroCarousel['options'], value: unknown): void {
  emit('update:content', {
    ...props.content,
    options: {
      ...carouselOptions.value,
      [key]: value,
    },
  });
}

function updateSlides(newSlides: Slide[]): void {
  emit('update:content', {
    ...props.content,
    json_content: newSlides,
  });
}

function createSlide(): Slide {
  const newSlide: Slide = {
    eyebrow: '',
    title: '',
    subtitle: '',
    description: '',
    imageSrc: '',
    imageAlt: '',
    align: 'start',
    buttons: [],
  };
  return newSlide;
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
