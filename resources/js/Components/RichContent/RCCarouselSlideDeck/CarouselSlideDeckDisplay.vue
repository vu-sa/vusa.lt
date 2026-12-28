<template>
  <RCSection
    :id="anchorId ? `rc-${anchorId}` : undefined"
    :title="element.options?.title"
    :subtitle="element.options?.subtitle"
    :eyebrow="element.options?.eyebrow"
    :band
    :align="element.options?.align ?? 'center'"
    :heading-level="element.options?.headingLevel"
    :show-separator="element.options?.showSeparator"
    inner="wide"
    :editable
    v-on="autoplay.events"
    @update:header="updateOptions"
  >
    <div v-if="slides.length > 0" class="w-full">
      <Carousel
        ref="carouselRef"
        class="mx-auto w-full max-w-5xl"
        :opts="{
          align: 'start',
          loop: true,
        }"
        @init-api="(val) => (carouselApi = val)"
      >
        <CarouselContent>
          <CarouselItem v-for="(slide, index) in slides" :key="index">
            <div class="p-4">
              <div
                class="relative grid items-center gap-8 rounded-2xl border border-border bg-card p-8 @min-[44rem]/rc-block:gap-12 @min-[44rem]/rc-block:p-12 @min-[52rem]/rc-block:grid-cols-2"
              >
                <!-- Delete slide button when editable -->
                <div
                  v-if="editable && slides.length > 1"
                  class="absolute top-4 right-4 z-10 flex items-center gap-2"
                >
                  <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="size-7 text-muted-foreground hover:bg-status-danger-surface hover:text-status-danger"
                    :title="$t('rich-content.remove_slide')"
                    data-rc-interactive
                    data-rc-carousel-remove-slide
                    @click.stop="removeSlide(index)"
                  >
                    <IFluentDelete24Regular class="size-3.5" />
                  </Button>
                </div>

                <div
                  :class="[
                    'space-y-4 @min-[44rem]/rc-block:space-y-6',
                    slide.imageLeft
                      ? 'order-1 @min-[52rem]/rc-block:order-2'
                      : 'order-2 @min-[52rem]/rc-block:order-1',
                  ]"
                >
                  <!-- Badge -->
                  <div
                    class="inline-flex items-center gap-2 border border-border px-3 py-1 text-sm text-muted-foreground"
                  >
                    <button
                      v-if="editable"
                      type="button"
                      class="flex items-center justify-center transition-opacity hover:opacity-80"
                      :title="$t('rich-content.icon')"
                      data-rc-interactive
                      @click.stop="activeSlideIndexForIcon = index"
                    >
                      <RCIcon :name="slide.icon" class="h-4 w-4 text-brand" />
                    </button>
                    <RCIcon v-else :name="slide.icon" class="h-4 w-4" />

                    <RCInlineText
                      v-if="editable"
                      as="span"
                      :model-value="slide.badge ?? ''"
                      :editable
                      :placeholder="$t('rich-content.badge')"
                      @click.stop
                      @update:model-value="updateSlide(index, { ...slide, badge: $event })"
                    />
                    <template v-else>
                      {{ slide.badge }}
                    </template>
                  </div>

                  <!-- Title -->
                  <h3
                    class="text-xl leading-tight font-bold text-foreground @xl/rc-block:text-2xl @min-[44rem]/rc-block:text-3xl"
                  >
                    <RCInlineText
                      v-if="editable"
                      as="span"
                      :model-value="slide.title ?? ''"
                      :editable
                      :placeholder="$t('rich-content.title')"
                      @click.stop
                      @update:model-value="updateSlide(index, { ...slide, title: $event })"
                    />
                    <template v-else>
                      {{ slide.title }}
                    </template>
                  </h3>

                  <!-- Description -->
                  <div
                    class="rc-prose text-sm leading-relaxed text-muted-foreground @xl/rc-block:text-base @min-[44rem]/rc-block:text-lg"
                  >
                    <div v-if="!isDescriptionLive(index)">
                      <button
                        v-if="editable"
                        type="button"
                        class="block w-full cursor-text text-left text-inherit"
                        data-rc-interactive
                        @click.stop="claimDescription(index)"
                      >
                        <RichContentTiptapHTML
                          v-if="hasTiptapContent(slide.description)"
                          :json_content="slide.description"
                        />
                        <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
                        <span
                          v-else-if="hasHtmlContent(slide.description)"
                          v-html="slide.description"
                        />
                        <span v-else class="text-muted-foreground/50">{{
                          $t('rich-content.description')
                        }}</span>
                      </button>
                      <template v-else>
                        <RichContentTiptapHTML
                          v-if="hasTiptapContent(slide.description)"
                          :json_content="slide.description"
                        />
                        <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
                        <span
                          v-else-if="hasHtmlContent(slide.description)"
                          v-html="slide.description"
                        />
                      </template>
                    </div>
                    <div v-else data-rc-interactive @focusout="releaseDescription(index)">
                      <TiptapEditor
                        :model-value="slide.description"
                        preset="marks"
                        toolbar="bubble"
                        class="rc-slide-description-editor"
                        :placeholder="$t('rich-content.description')"
                        @update:model-value="updateSlide(index, { ...slide, description: $event })"
                      />
                    </div>
                  </div>
                </div>

                <div
                  :class="[
                    'relative',
                    slide.imageLeft
                      ? 'order-2 @min-[52rem]/rc-block:order-1'
                      : 'order-1 @min-[52rem]/rc-block:order-2',
                  ]"
                >
                  <ImageWithDecorations
                    v-if="slide.imageSrc"
                    :src="slide.imageSrc"
                    :alt="slide.imageAlt"
                    height-class="h-64 @min-[44rem]/rc-block:h-80"
                    :decorations="slide.decorations"
                    :object-position="slide.objectPosition"
                    loading="lazy"
                  />
                  <!-- Empty image placeholder in edit mode -->
                  <div
                    v-else-if="editable"
                    class="flex h-64 flex-col items-center justify-center rounded-xl border border-dashed border-border bg-muted/30 p-6 text-center @min-[44rem]/rc-block:h-80"
                  >
                    <IFluentImage24Regular class="mb-2 size-8 text-muted-foreground/60" />
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      data-rc-interactive
                      @click.stop="activeSlideIndexForImage = index"
                    >
                      <IFluentImage24Regular class="mr-1.5 size-4" />
                      {{ $t('rich-content.select_image') }}
                    </Button>
                  </div>

                  <!-- Change / remove image overlay when image exists in edit mode -->
                  <div
                    v-if="editable && slide.imageSrc"
                    class="absolute right-3 bottom-3 z-10 flex items-center gap-1.5"
                  >
                    <Button
                      type="button"
                      variant="secondary"
                      size="icon-sm"
                      class="bg-background/80 shadow-sm backdrop-blur hover:bg-background"
                      :title="$t('rich-content.select_image')"
                      data-rc-interactive
                      @click.stop="activeSlideIndexForImage = index"
                    >
                      <IFluentImage24Regular class="size-3.5" />
                    </Button>
                    <Button
                      type="button"
                      variant="destructive"
                      size="icon-sm"
                      class="bg-background/80 text-destructive shadow-sm backdrop-blur hover:bg-status-danger-surface hover:text-status-danger"
                      :title="$t('rich-content.delete_image')"
                      data-rc-interactive
                      @click.stop="updateSlide(index, { ...slide, imageSrc: '' })"
                    >
                      <IFluentDelete24Regular class="size-3.5" />
                    </Button>
                  </div>
                </div>
              </div>
            </div>
          </CarouselItem>
        </CarouselContent>

        <!-- Navigation buttons -->
        <CarouselPrevious
          v-if="asBoolean(element.options?.showNavigation)"
          class="left-0 hidden border-border bg-background text-foreground hover:border-brand hover:text-brand @xl/rc-block:flex @min-[70rem]/rc-block:-left-12"
          @click="autoplay.restart"
        />
        <CarouselNext
          v-if="asBoolean(element.options?.showNavigation)"
          class="right-0 hidden border-border bg-background text-foreground hover:border-brand hover:text-brand @xl/rc-block:flex @min-[70rem]/rc-block:-right-12"
          @click="autoplay.restart"
        />

        <!-- Photo Preview Navigation -->
        <div
          v-if="asBoolean(element.options?.showThumbnails)"
          class="mt-2 flex flex-wrap justify-center gap-3 @min-[70rem]/rc-block:mt-8"
        >
          <button
            v-for="(slide, index) in slides"
            :key="index"
            class="group relative transition-all duration-200"
            :class="{ '': currentSlide === index }"
            @click="
              () => {
                carouselApi?.scrollTo(index, isReducedMotion);
                autoplay.restart();
              }
            "
          >
            <MediaImage
              v-if="slide.imageSrc"
              :src="slide.imageSrc"
              :alt="slide.imageAlt || ''"
              sizes="64px"
              class="h-10 w-14 rounded-lg object-cover transition-all duration-200 @xl/rc-block:h-12 @xl/rc-block:w-16"
              :class="{
                'scale-105 opacity-100 blur-[1px]': currentSlide === index,
                'scale-100 opacity-70 hover:scale-105 hover:opacity-90': currentSlide !== index,
              }"
              loading="lazy"
            />
            <div
              v-else
              class="flex h-10 w-14 items-center justify-center rounded-lg border border-border bg-muted/60 transition-all duration-200 @xl/rc-block:h-12 @xl/rc-block:w-16"
              :class="{
                'scale-105 opacity-100': currentSlide === index,
                'scale-100 opacity-70 hover:scale-105 hover:opacity-90': currentSlide !== index,
              }"
            >
              <IFluentImage24Regular class="size-4 text-muted-foreground" />
            </div>

            <!-- Icon overlay for active slide -->
            <div
              v-if="currentSlide === index"
              class="absolute inset-0 flex items-center justify-center rounded-lg bg-ink/30"
            >
              <RCIcon
                :name="slide.icon"
                class="h-3 w-3 text-white drop-shadow-sm @xl/rc-block:h-4 @xl/rc-block:w-4"
              />
            </div>
            <!-- Category label -->
            <div
              class="absolute -bottom-6 left-1/2 -translate-x-1/2 transform text-xs font-medium whitespace-nowrap text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100"
            >
              {{ slide.badge }}
            </div>
          </button>
        </div>
      </Carousel>

      <div v-if="editable" class="mt-6 flex justify-center">
        <RCAddPlaceholder :label="$t('rich-content.add_slide')" @click="addSlide" />
      </div>
    </div>

    <!-- Zero slides empty state in edit mode -->
    <div
      v-else-if="editable"
      class="flex min-h-[250px] flex-col items-center justify-center rounded-2xl border border-dashed border-border p-8 text-center"
    >
      <p class="mb-4 text-sm text-muted-foreground">
        {{ $t('rich-content.no_slides') }}
      </p>
      <Button variant="outline" size="sm" @click="addSlide">
        <IFluentAdd12Regular class="mr-1 size-3.5" />
        {{ $t('rich-content.add_slide') }}
      </Button>
    </div>

    <!-- Image selector modal -->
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

    <!-- Icon selection dialog -->
    <Dialog
      :open="activeSlideIndexForIcon !== null"
      @update:open="
        (open) => {
          if (!open) activeSlideIndexForIcon = null;
        }
      "
    >
      <DialogContent class="max-w-sm">
        <DialogHeader>
          <DialogTitle>{{ $t('rich-content.icon') }}</DialogTitle>
        </DialogHeader>
        <div
          v-if="activeSlideIndexForIcon !== null && slides[activeSlideIndexForIcon]"
          class="py-2"
        >
          <RCIconSelect
            :model-value="slides[activeSlideIndexForIcon].icon"
            allow-none
            @update:model-value="updateSlideIcon"
          />
        </div>
      </DialogContent>
    </Dialog>
  </RCSection>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, inject, ref, watch } from 'vue';
import IFluentAdd12Regular from '~icons/fluent/add12-regular';
import IFluentDelete24Regular from '~icons/fluent/delete24-regular';
import IFluentImage24Regular from '~icons/fluent/image24-regular';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import ImageWithDecorations from '@/Components/RichContent/ImageWithDecorations.vue';
import ImageSelector from '@/Components/TipTap/ImageSelector.vue';
import { Button } from '@/Components/ui/button';
import {
  Carousel,
  CarouselContent,
  CarouselItem,
  CarouselNext,
  CarouselPrevious,
} from '@/Components/ui/carousel';
import type { UnwrapRefCarouselApi } from '@/Components/ui/carousel/interface';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useMotionAwareAutoplay } from '@/Composables/useMotionAwareAutoplay';
import type { CarouselSlideDeck } from '@/Types/contentParts';
import { hasHtmlText } from '@/Utils/String';

import type { BandResolution } from '../bandLayout';
import { asBoolean } from '../booleanish';
import { ACTIVE_HOTSPOT_KEY } from '../Editor/Fullscreen/useActiveHotspot';
import RCIcon from '../RCIcon.vue';
import RCIconSelect from '../RCIconSelect.vue';
import RCSection from '../RCSection.vue';
import RichContentTiptapHTML from '../RichContentTiptapHTML.vue';

const TiptapEditor = defineAsyncComponent(() => import('@/Components/TipTap/TiptapEditor.vue'));
// Lazy-loaded: only ever mounted while `editable` — a static import would bundle the
// full-screen editor's inline-text/add-placeholder controls into every public page
// that renders a carousel, which never reaches these branches at all.
const RCInlineText = defineAsyncComponent(() => import('../Editor/Fullscreen/RCInlineText.vue'));
const RCAddPlaceholder = defineAsyncComponent(
  () => import('../Editor/Fullscreen/RCAddPlaceholder.vue'),
);

type Slide = CarouselSlideDeck['json_content'][number];

const props = defineProps<{
  element: CarouselSlideDeck;
  html?: boolean;
  anchorId?: number | null;
  band?: BandResolution;
  editable?: boolean;
  blockKey?: string;
  activeInlineField?: string | null;
}>();

const emit = defineEmits<(e: 'update:element', value: CarouselSlideDeck) => void>();

const hotspots = inject(ACTIVE_HOTSPOT_KEY, undefined);

const slides = computed<Slide[]>(() =>
  Array.isArray(props.element.json_content) ? props.element.json_content : [],
);

const activeSlideIndexForImage = ref<number | null>(null);
const activeSlideIndexForIcon = ref<number | null>(null);

function updateOptions(patch: { title?: string; subtitle?: string; eyebrow?: string }): void {
  emit('update:element', { ...props.element, options: { ...props.element.options, ...patch } });
}

function updateSlide(index: number, updatedSlide: Slide): void {
  const newSlides = [...slides.value];
  newSlides[index] = updatedSlide;
  emit('update:element', {
    ...props.element,
    json_content: newSlides,
  });
}

function removeSlide(index: number): void {
  if (slides.value.length <= 1) return;
  const newSlides = slides.value.filter((_, i) => i !== index);
  emit('update:element', {
    ...props.element,
    json_content: newSlides,
  });
  if (currentSlide.value >= newSlides.length) {
    currentSlide.value = Math.max(0, newSlides.length - 1);
  }
}

function addSlide(): void {
  const newSlide: Slide = {
    icon: 'info',
    badge: '',
    title: '',
    description: '',
    imageSrc: '',
    imageAlt: '',
    imageLeft: false,
    decorations: [],
  };
  emit('update:element', {
    ...props.element,
    json_content: [...slides.value, newSlide],
  });
}

function onSlideImageSubmit(img: { src: string; alt: string }): void {
  if (activeSlideIndexForImage.value === null) return;
  const slide = slides.value[activeSlideIndexForImage.value];
  if (!slide) return;
  updateSlide(activeSlideIndexForImage.value, {
    ...slide,
    imageSrc: img.src,
    imageAlt: img.alt,
  });
  activeSlideIndexForImage.value = null;
}

function updateSlideIcon(icon: string): void {
  if (activeSlideIndexForIcon.value === null) return;
  const slide = slides.value[activeSlideIndexForIcon.value];
  if (!slide) return;
  updateSlide(activeSlideIndexForIcon.value, {
    ...slide,
    icon,
  });
  activeSlideIndexForIcon.value = null;
}

function descHotspotId(index: number): string {
  return `${props.blockKey ?? ''}:slide-${index}:desc`;
}

function isDescriptionLive(index: number): boolean {
  return !!props.editable && !!hotspots?.isTextFieldLive(descHotspotId(index));
}

function claimDescription(index: number): void {
  if (props.editable) hotspots?.openTextField(descHotspotId(index));
}

function releaseDescription(index: number): void {
  hotspots?.close(descHotspotId(index));
}

function hasTiptapContent(description: unknown): boolean {
  if (!description || typeof description !== 'object' || !('content' in description)) {
    return false;
  }
  const { content } = description as { content: unknown };
  return Array.isArray(content) && content.length > 0;
}

function hasHtmlContent(description: unknown): boolean {
  return typeof description === 'string' && hasHtmlText(description);
}

// Carousel functionality
const carouselRef = ref();
const carouselApi = ref<UnwrapRefCarouselApi>();
const currentSlide = ref(0);
const { isReducedMotion } = useAccessibilityPreferences();
const autoplay = useMotionAwareAutoplay(
  () => carouselApi.value?.scrollNext(),
  () =>
    !props.editable &&
    asBoolean(props.element.options?.autoplay) &&
    slides.value.length > 1 &&
    !!carouselApi.value,
  () => props.element.options?.autoplayDelay || 8000,
);

watch(carouselApi, (api, _previous, onCleanup) => {
  if (!api) return;
  const select = () => {
    currentSlide.value = api.selectedScrollSnap();
  };
  select();
  api.on('select', select);
  api.on('pointerDown', autoplay.pause);
  api.on('pointerUp', autoplay.resume);
  onCleanup(() => {
    api.off('select', select);
    api.off('pointerDown', autoplay.pause);
    api.off('pointerUp', autoplay.resume);
  });
});
</script>

<style scoped>
.rc-slide-description-editor :deep(.tiptap-content),
.rc-slide-description-editor :deep(.ProseMirror) {
  min-height: 0;
  padding: 0;
  border: 0;
  background: transparent;
  font: inherit;
  line-height: inherit;
}

.rc-slide-description-editor :deep(.ProseMirror p) {
  margin: 0;
}
</style>
