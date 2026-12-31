<template>
  <div :class="['relative h-full', slideHeightClass]">
    <!-- Background photograph, grayscale by default -->
    <MediaImage
      v-if="slide.imageSrc"
      :src="slide.imageSrc"
      :alt="slide.imageAlt"
      :style="slide.objectPosition ? { objectPosition: slide.objectPosition } : undefined"
      :class="[
        'absolute inset-0 size-full object-cover object-center',
        grayscale && 'grayscale',
        SCRIM_IMAGE_OPACITY[effectiveScrim],
      ]"
      :loading="isFirstSlide || preloadImage ? 'eager' : 'lazy'"
      :fetchpriority="isFirstSlide ? 'high' : undefined"
      draggable="false"
    />

    <!-- Empty image placeholder in edit mode -->
    <div
      v-else-if="editable"
      class="absolute inset-0 z-10 flex flex-col items-center justify-center p-6 text-center"
    >
      <div
        class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-white/25 bg-ink/50 p-6 text-white/70 backdrop-blur-sm"
      >
        <IFluentImage24Regular class="size-8 text-white/50" />
        <span class="text-sm font-medium">{{ $t('rich-content.slide_image') }}</span>
        <Button
          type="button"
          variant="outline"
          size="sm"
          class="mt-1 border-white/20 bg-ink/60 text-white backdrop-blur hover:border-white/40 hover:bg-ink hover:text-white active:bg-ink"
          data-rc-interactive
          @click="hotspots?.openPopover(imageHotspotId)"
        >
          <IFluentImage24Regular class="mr-1.5 size-4" />
          {{ $t('rich-content.select_image') }}
        </Button>
      </div>
    </div>

    <!-- Dual scrims: both are edge-anchored (left, bottom), built for start/end-aligned
         copy. A center-aligned slide puts the text in the middle of the photo instead,
         which is exactly where those two leave the least coverage — add a radial vignette
         centered on the text so it isn't the least-darkened spot on the image. -->
    <div :class="['absolute inset-0 bg-gradient-to-r', SCRIM_GRADIENT_X[effectiveScrim]]" />
    <div :class="['absolute inset-0 bg-gradient-to-t', SCRIM_GRADIENT_Y[effectiveScrim]]" />
    <div
      v-if="slideAlign === 'center'"
      :class="['absolute inset-0 bg-radial', SCRIM_GRADIENT_RADIAL[effectiveScrim]]"
    />

    <!-- Slide actions / hotspots when editable. Top-left, not top-right: the block's own
         "more options" trigger (RCBlockToolbarShell) sits at top-6 right-3 z-30 and would
         otherwise sit on top of these. -->
    <div v-if="editable" class="absolute top-4 left-4 z-20 flex items-center gap-3">
      <Button
        v-if="canDeleteSlide"
        variant="ghost"
        size="icon"
        class="size-8 rounded-full border border-white/20 bg-ink/60 text-white backdrop-blur hover:border-white hover:bg-ink"
        data-rc-interactive
        :aria-label="$t('rich-content.remove_slide')"
        :title="$t('rich-content.remove_slide')"
        @click="$emit('delete-slide')"
      >
        <IFluentDelete24Regular class="size-4" />
      </Button>

      <HeroCarouselImageHotspot
        :slide
        :slide-index
        :block-key="blockKey ?? ''"
        @update:slide="$emit('update:slide', $event)"
      />

      <HeroCarouselSlideSettingsHotspot
        :slide
        :slide-index
        :block-key="blockKey ?? ''"
        @update:slide="$emit('update:slide', $event)"
      />
    </div>

    <!-- Overlaid text block -->
    <div :class="slideContainerClass(slideAlign)">
      <div :class="slideCopyClass(slideAlign)">
        <EyebrowLabel v-if="slide.eyebrow || editable" class="text-brand-fill">
          <RCInlineText
            as="span"
            :model-value="slide.eyebrow ?? ''"
            :editable
            :placeholder="$t('rich-content.eyebrow')"
            @update:model-value="patchSlide({ eyebrow: $event })"
          />
        </EyebrowLabel>

        <!-- Title -->
        <h2 v-if="!editable" :class="titleClass">
          <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
          <span v-if="hasTitle" v-html="slide.title" />
          <span v-else>{{ slide.title }}</span>
        </h2>
        <div v-else-if="!isTitleLive" :class="titleClass" role="heading" aria-level="2">
          <button
            type="button"
            class="block w-full cursor-text text-inherit"
            data-rc-interactive
            @click="claimTitle"
          >
            <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
            <span v-if="hasTitle" v-html="slide.title" />
            <span v-else class="text-white/40">{{ $t('rich-content.title') }}</span>
          </button>
        </div>
        <div v-else :class="titleClass" data-rc-interactive @focusout="releaseTitle">
          <TiptapEditor
            :model-value="slide.title"
            preset="marks"
            toolbar="bubble"
            :show-bold="false"
            html
            class="rc-hero-title-editor u-display"
            :placeholder="$t('rich-content.title')"
            @update:model-value="patchSlide({ title: $event })"
          />
        </div>

        <!-- Subtitle -->
        <p
          v-if="slide.subtitle || editable"
          :class="[
            'mt-5 max-w-xl leading-relaxed text-pretty text-white/85',
            slideAlign === 'center' && 'mx-auto',
          ]"
        >
          <RCInlineText
            as="span"
            :model-value="slide.subtitle ?? ''"
            :editable
            :placeholder="$t('rich-content.subtitle')"
            @update:model-value="patchSlide({ subtitle: $event })"
          />
        </p>

        <!-- Description -->
        <div
          v-if="hasDesc || editable"
          :class="['mt-3 max-w-xl', slideAlign === 'center' && 'mx-auto']"
        >
          <div
            v-if="!isDescriptionLive"
            class="rc-prose rc-prose-invert text-sm leading-relaxed text-white/85 @xl/rc-block:text-base"
          >
            <button
              v-if="editable"
              type="button"
              class="block w-full cursor-text text-left text-inherit"
              data-rc-interactive
              @click="claimDescription"
            >
              <RichContentTiptapHTML
                v-if="hasTiptapContent(slide.description)"
                :json_content="slide.description"
              />
              <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
              <span v-else-if="hasHtmlContent(slide.description)" v-html="slide.description" />
              <span v-else class="text-white/40">{{ $t('rich-content.description') }}</span>
            </button>
            <template v-else>
              <!-- v-html: sanitized on render (ContentPart::renderTiptapHtml) -->
              <div
                v-if="descriptionHtml"
                class="rc-prose tracking-normal"
                v-html="descriptionHtml"
              />
              <RichContentTiptapHTML
                v-else-if="hasTiptapContent(slide.description)"
                :json_content="slide.description"
              />
              <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
              <span v-else-if="hasHtmlContent(slide.description)" v-html="slide.description" />
            </template>
          </div>
          <div
            v-else
            class="rc-prose rc-prose-invert text-sm leading-relaxed @xl/rc-block:text-base"
            data-rc-interactive
            @focusout="releaseDescription"
          >
            <TiptapEditor
              :model-value="slide.description"
              preset="full"
              toolbar="bubble"
              class="rc-hero-description-editor"
              :placeholder="$t('rich-content.description')"
              @update:model-value="patchSlide({ description: $event })"
            />
          </div>
        </div>

        <!-- Call to action buttons -->
        <HeroButtons
          v-if="!editable"
          :buttons="slide.buttons"
          on-dark
          :center="slideAlign === 'center'"
          class="mt-7"
        />
        <HeroButtonsEditable
          v-else
          :buttons="slide.buttons"
          :block-key="`${blockKey ?? ''}:slide-${slideIndex}`"
          on-dark
          :center="slideAlign === 'center'"
          class="mt-7"
          @update:buttons="patchSlide({ buttons: $event })"
        />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, inject } from 'vue';
// NOT lazy-loaded, unlike its siblings below: eyebrow/subtitle show it whenever they
// have content, on public pages too (`v-if="slide.eyebrow || editable"`), not only
// while editable. RCInlineText is zero-cost when `editable` is false anyway (see its
// own docblock) — async-loading it here would only delay public rendering.
import IFluentDelete24Regular from '~icons/fluent/delete24-regular';
import IFluentImage24Regular from '~icons/fluent/image24-regular';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import { EyebrowLabel } from '@/Components/Public/Base';
import { Button } from '@/Components/ui/button';
import type { HeroCarousel } from '@/Types/contentParts';
import { hasHtmlText, stripHtmlTags } from '@/Utils/String';

import RCInlineText from '../Editor/Fullscreen/RCInlineText.vue';
import { ACTIVE_HOTSPOT_KEY } from '../Editor/Fullscreen/useActiveHotspot';
import HeroButtons from '../RCHeroSection/HeroButtons.vue';

const RichContentTiptapHTML = defineAsyncComponent(() => import('../RichContentTiptapHTML.vue'));
const TiptapEditor = defineAsyncComponent(() => import('@/Components/TipTap/TiptapEditor.vue'));
// Lazy-loaded: only ever mounted while `editable` — a static import would bundle the
// editable buttons row and the image hotspot's picker/focal-point UI into every public
// page that renders a hero carousel.
const HeroButtonsEditable = defineAsyncComponent(
  () => import('../RCHeroSection/HeroButtonsEditable.vue'),
);
const HeroCarouselImageHotspot = defineAsyncComponent(
  () => import('./HeroCarouselImageHotspot.vue'),
);
const HeroCarouselSlideSettingsHotspot = defineAsyncComponent(
  () => import('./HeroCarouselSlideSettingsHotspot.vue'),
);

type Slide = HeroCarousel['json_content'][number];

const props = defineProps<{
  slide: Slide;
  /** The saved description as HTML; public pages only. */
  descriptionHtml?: string;
  slideIndex: number;
  slideHeightClass: string;
  height: NonNullable<HeroCarousel['options']['height']>;
  /** Carousel-level fallback; `slide.scrim` wins when set (see `effectiveScrim`). */
  scrimStrength: 'light' | 'medium' | 'strong' | 'dark';
  grayscale: boolean;
  isFirstSlide?: boolean;
  preloadImage?: boolean;
  editable?: boolean;
  blockKey?: string;
  canDeleteSlide?: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:slide', value: Slide): void;
  (e: 'delete-slide'): void;
}>();

const SCRIM_IMAGE_OPACITY = {
  light: 'opacity-100',
  medium: 'opacity-75',
  strong: 'opacity-65',
  dark: 'opacity-55',
} as const;

// Left-to-right scrim: carries the text-legibility contrast, so it scales the most
// across strengths. Stops are pulled in (via/to below 50%) so the darkness stays
// concentrated over the left third, where the copy sits, and the right side of the
// photo stays clear rather than fading out gradually across the whole width.
const SCRIM_GRADIENT_X = {
  light: 'from-ink/75 from-0% via-ink/30 via-30% to-transparent to-60%',
  medium: 'from-ink/88 from-0% via-ink/50 via-30% to-ink/12 to-60%',
  strong: 'from-ink/95 from-0% via-ink/68 via-32% to-ink/22 to-62%',
  dark: 'from-ink from-0% via-ink/90 via-38% to-ink/45 to-68%',
} as const;

// Bottom-to-top scrim: darkest at the bottom (where the copy sits), fading out
// toward the top so the photo stays visible above the text.
const SCRIM_GRADIENT_Y = {
  light: 'from-ink/50 via-transparent to-transparent',
  medium: 'from-ink/68 via-transparent to-ink/12',
  strong: 'from-ink/78 via-transparent to-ink/18',
  dark: 'from-ink/92 via-transparent to-ink/28',
} as const;

// Centered on the photo, same as the copy is: the two edge-anchored scrims above both fade
// toward transparent right around the middle of the image, which is exactly where a
// center-aligned slide's text sits. This soft halo darkens that spot directly instead.
const SCRIM_GRADIENT_RADIAL = {
  light: 'from-ink/45 via-ink/15 to-transparent',
  medium: 'from-ink/60 via-ink/28 to-transparent',
  strong: 'from-ink/72 via-ink/38 to-transparent',
  dark: 'from-ink/85 via-ink/48 to-transparent',
} as const;

const hotspots = inject(ACTIVE_HOTSPOT_KEY, undefined);

const slideAlign = computed(() => props.slide.align ?? 'start');
// Per-slide override wins over the carousel-wide default set in the block toolbar.
const effectiveScrim = computed(() => props.slide.scrim ?? props.scrimStrength);

const titleHotspotId = computed(() => `${props.blockKey ?? ''}:slide-${props.slideIndex}:title`);
const descriptionHotspotId = computed(
  () => `${props.blockKey ?? ''}:slide-${props.slideIndex}:description`,
);
const imageHotspotId = computed(() => `${props.blockKey ?? ''}:slide-${props.slideIndex}:image`);

const hasTitle = computed(() => hasHtmlText(props.slide.title));

// Full-bleed display caps overwhelm the photo once a title runs past a couple of lines.
const titleClass = computed(() => {
  const { length } = stripHtmlTags(props.slide.title ?? '').trim();
  const size =
    length > 60
      ? 'text-[1.75rem] @xl/rc-block:text-4xl @min-[52rem]/rc-block:text-5xl'
      : length > 35
        ? 'text-3xl @xl/rc-block:text-5xl @min-[52rem]/rc-block:text-[3.5rem]'
        : 'text-3xl @xl/rc-block:text-5xl @min-[52rem]/rc-block:text-6xl';
  return ['rc-hero-title u-display mt-4 text-pretty text-white', size];
});
const hasDesc = computed(
  () => hasTiptapContent(props.slide.description) || hasHtmlContent(props.slide.description),
);

const isTitleLive = computed(
  () => !!props.editable && !!hotspots?.isTextFieldLive(titleHotspotId.value),
);
const isDescriptionLive = computed(
  () => !!props.editable && !!hotspots?.isTextFieldLive(descriptionHotspotId.value),
);

function slideContainerClass(align: 'start' | 'center'): string {
  const base =
    'relative z-10 mx-auto flex min-h-[inherit] max-w-7xl flex-col px-5 pt-24 @xl/rc-block:px-6 @min-[52rem]/rc-block:px-8';
  const bottomPadding =
    props.height === 'sm' ? 'pb-16 @xl/rc-block:pb-20' : 'pb-20 @xl/rc-block:pb-24';
  const map = {
    start: `justify-end items-start ${bottomPadding} text-left`,
    center: 'items-center justify-center pb-16 text-center',
  } as const;
  return [base, map[align]].join(' ');
}

function slideCopyClass(align: 'start' | 'center'): string {
  const map = {
    start: 'border-l-2 border-brand-fill pl-5 @xl/rc-block:pl-7',
    center: 'mx-auto',
  } as const;
  return ['max-w-2xl', map[align]].join(' ');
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

function patchSlide(patch: Partial<Slide>): void {
  emit('update:slide', { ...props.slide, ...patch });
}

function claimTitle(): void {
  if (props.editable) hotspots?.openTextField(titleHotspotId.value);
}

function releaseTitle(): void {
  hotspots?.close(titleHotspotId.value);
}

function claimDescription(): void {
  if (props.editable) hotspots?.openTextField(descriptionHotspotId.value);
}

function releaseDescription(): void {
  hotspots?.close(descriptionHotspotId.value);
}
</script>

<style scoped>
.rc-hero-title-editor :deep(.tiptap-content) {
  min-height: 0;
  overflow: visible;
  border: 0;
  background: transparent;
}

.rc-hero-title-editor :deep(.ProseMirror) {
  min-height: 0;
  padding: 0;
  font: inherit;
  text-transform: inherit;
  letter-spacing: inherit;
  line-height: inherit;
  color: white;
}

.rc-hero-title-editor :deep(.ProseMirror p) {
  margin: 0;
}

.rc-hero-title > button {
  font: inherit;
  text-align: inherit;
  text-transform: inherit;
  letter-spacing: inherit;
  line-height: inherit;
}

.rc-hero-title :deep(p) {
  margin: 0;
  font: inherit;
  color: inherit;
  text-align: inherit;
  letter-spacing: inherit;
  line-height: inherit;
}

.rc-hero-description-editor :deep(.tiptap-content),
.rc-hero-description-editor :deep(.ProseMirror) {
  min-height: 0;
  padding: 0;
  border: 0;
  background: transparent;
  font: inherit;
  color: rgba(255, 255, 255, 0.85);
  line-height: inherit;
}

.rc-hero-description-editor :deep(.ProseMirror p) {
  margin: 0;
}
</style>
