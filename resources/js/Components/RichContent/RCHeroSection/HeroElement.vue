<template>
  <!-- Width (prose/content/wide/full) is decided by the parser wrapper via options.width. -->

  <!-- split (default): two-column text + image, the original hero layout. -->
  <section
    v-if="variant === 'split'"
    :id="anchorElementId"
    class="@container/rc-block"
    :class="band?.classes"
  >
    <div class="relative z-10 mx-auto max-w-6xl px-4">
      <div
        class="grid items-center gap-6 @xl/rc-block:gap-8 @min-[44rem]/rc-block:gap-10 @min-[52rem]/rc-block:gap-12 2xl:@4xl/rc-block:grid-cols-2 2xl:@4xl/rc-block:gap-16 @7xl/rc-block:gap-14"
      >
        <div
          :class="[
            'space-y-4 @xl/rc-block:space-y-5 @min-[44rem]/rc-block:space-y-6 2xl:@4xl/rc-block:space-y-8 2xl:@4xl/rc-block:pr-8',
            element.options?.textLeft ? 'order-first' : 'order-last 2xl:@4xl/rc-block:order-first',
          ]"
        >
          <div
            class="space-y-3 @xl/rc-block:space-y-4 @min-[44rem]/rc-block:space-y-5 2xl:@4xl/rc-block:space-y-6"
          >
            <slot name="eyebrow" :eyebrow="element.json_content.eyebrow">
              <EyebrowLabel v-if="element.json_content.eyebrow">
                <span>{{ element.json_content.eyebrow }}</span>
              </EyebrowLabel>
            </slot>
            <slot name="title" :title="element.json_content.title">
              <div
                role="heading"
                :aria-level="headingLevel"
                :class="[titleClass, titleAlignmentClass]"
              >
                <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
                <span v-html="element.json_content.title" />
              </div>
            </slot>
            <slot name="description" :description="element.json_content.description">
              <div v-if="hasHtmlText(element.json_content.description)" :class="descriptionClass">
                <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
                <span v-html="element.json_content.description" />
              </div>
            </slot>
          </div>

          <slot name="buttons" :buttons="element.json_content.buttons">
            <HeroButtons :buttons="element.json_content.buttons" />
          </slot>
        </div>

        <div
          :class="[
            'relative',
            element.options?.textLeft ? 'order-last' : 'order-first 2xl:@4xl/rc-block:order-last',
          ]"
        >
          <slot name="image">
            <ImageWithDecorations
              :src="element.json_content.imageSrc"
              :alt="element.json_content.imageAlt"
              height-class="aspect-[16/10] h-auto"
              :decorations="element.options?.imageDecorations"
              :overlay-content="element.json_content.overlayContent"
              :overlay-corner="element.json_content.overlayCorner"
              :overlay-overhang="element.json_content.overlayOverhang"
              :overlay-padding="element.json_content.overlayPadding"
              :object-position="element.json_content.objectPosition"
              loading="eager"
            />
          </slot>
        </div>
      </div>
    </div>
  </section>

  <!-- centered: no image, centred title/description/buttons — the CTA/slogan shape. -->
  <section
    v-else-if="variant === 'centered'"
    :id="anchorElementId"
    class="@container/rc-block"
    :class="band?.classes ?? []"
  >
    <div class="relative z-10 mx-auto max-w-3xl px-4 text-center">
      <slot name="eyebrow" :eyebrow="element.json_content.eyebrow">
        <EyebrowLabel v-if="element.json_content.eyebrow">
          <span>{{ element.json_content.eyebrow }}</span>
        </EyebrowLabel>
      </slot>
      <slot name="title" :title="element.json_content.title">
        <div role="heading" :aria-level="headingLevel" :class="[titleClass, titleAlignmentClass]">
          <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
          <span v-html="element.json_content.title" />
        </div>
      </slot>
      <slot name="description" :description="element.json_content.description">
        <div v-if="hasHtmlText(element.json_content.description)" :class="descriptionClass">
          <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
          <span v-html="element.json_content.description" />
        </div>
      </slot>
      <slot name="buttons" :buttons="element.json_content.buttons">
        <HeroButtons :buttons="element.json_content.buttons" :class="buttonsClass" />
      </slot>
    </div>
  </section>

  <!-- banner ("juosta"): compact full-width strip — a single row, title + one button.
       Swaps in the compact padding (py-8, not the standard py-16) — a single-row strip
       flattened to the same rhythm as every other band would look wrong. -->
  <section
    v-else-if="variant === 'banner'"
    :id="anchorElementId"
    class="@container/rc-block"
    :class="bannerClasses"
  >
    <div
      class="relative z-10 mx-auto flex max-w-6xl flex-col items-center gap-4 px-4 text-center @xl/rc-block:flex-row @xl/rc-block:justify-between @xl/rc-block:text-left"
    >
      <slot name="title" :title="element.json_content.title">
        <div role="heading" aria-level="2" :class="[titleClass, titleAlignmentClass]">
          <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
          <span v-html="element.json_content.title" />
        </div>
      </slot>
      <slot name="buttons" :buttons="element.json_content.buttons">
        <HeroButtons :buttons="element.json_content.buttons?.slice(0, 1)" />
      </slot>
    </div>
  </section>

  <!-- panel: a ruled panel and a square thumbnail, kept short so page
       content below stays reachable without scrolling. -->
  <section v-else :id="anchorElementId" class="@container/rc-block relative scroll-mt-32">
    <div class="relative border border-border bg-secondary/40 p-5 @xl/rc-block:p-6">
      <div class="relative flex flex-col gap-5 @xl/rc-block:flex-row @xl/rc-block:items-center">
        <slot name="image">
          <MediaImage
            v-if="element.json_content.imageSrc"
            :src="element.json_content.imageSrc"
            :alt="element.json_content.imageAlt"
            :style="
              element.json_content.objectPosition
                ? { objectPosition: element.json_content.objectPosition }
                : undefined
            "
            sizes="160px"
            class="hidden aspect-square w-32 shrink-0 border border-border object-cover @xl/rc-block:block @min-[52rem]/rc-block:w-40"
            loading="lazy"
          />
        </slot>

        <div class="min-w-0">
          <slot name="eyebrow" :eyebrow="element.json_content.eyebrow">
            <EyebrowLabel v-if="element.json_content.eyebrow">
              <span>{{ element.json_content.eyebrow }}</span>
            </EyebrowLabel>
          </slot>
          <slot name="title" :title="element.json_content.title">
            <div
              role="heading"
              :aria-level="headingLevel"
              :class="[titleClass, titleAlignmentClass]"
            >
              <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
              <span v-html="element.json_content.title" />
            </div>
          </slot>
          <slot name="description" :description="element.json_content.description">
            <div v-if="hasHtmlText(element.json_content.description)" :class="descriptionClass">
              <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
              <span v-html="element.json_content.description" />
            </div>
          </slot>

          <slot name="buttons" :buttons="element.json_content.buttons">
            <HeroButtons :buttons="element.json_content.buttons" :class="buttonsClass" />
          </slot>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
/**
 * Pure public display for the `hero` block — owns structure, classes, variants and
 * presentation calculations only. Every author-editable spot (eyebrow/title/description/
 * buttons/image) is a scoped slot with the public rendering as its default content, so
 * the full-screen editor's `HeroEditableElement.vue` can wrap this component and replace
 * only those leaves, instead of forking the whole template. Never imports anything from
 * `Editor/Fullscreen` or TipTap: public visitors never download the editing machinery.
 */
import { computed } from 'vue';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import { EyebrowLabel } from '@/Components/Public/Base';
import ImageWithDecorations from '@/Components/RichContent/ImageWithDecorations.vue';
import { useBlockHeadingLevel } from '@/Composables/usePageHeading';
import type { Hero } from '@/Types/contentParts';
import { hasHtmlText } from '@/Utils/String';

import { withCompactPadding, type BandResolution } from '../bandLayout';
import HeroButtons from './HeroButtons.vue';
import {
  heroButtonsClass,
  heroDescriptionClass,
  heroTitleAlignmentClass,
  heroTitleClass,
} from './heroLayout';

// `inlineEditable: true` makes BlockPreviewRenderer start passing real values for props
// this component doesn't declare (it has no server-resolved data, so never needs the
// others). Without this, an undeclared non-undefined fallthrough attribute would land on
// whichever <section> variant is currently active.
defineOptions({ inheritAttrs: false });

const props = defineProps<{
  element: Hero;
  anchorId?: number | null;
  /** Undefined for `panel` — its `bandRole` resolves to `'flow'` (see Types/index.ts),
   *  so it never receives a chrome resolution and keeps its own fixed gradient-panel look. */
  band?: BandResolution;
}>();

const headingLevel = useBlockHeadingLevel();

const variant = computed(() => props.element.options?.variant ?? 'split');
const anchorElementId = computed(() => (props.anchorId ? `rc-${props.anchorId}` : undefined));

const bannerClasses = computed(() => (props.band ? withCompactPadding(props.band).classes : []));
const titleClass = computed(() => heroTitleClass(variant.value));
const titleAlignmentClass = computed(() => heroTitleAlignmentClass(variant.value));
const descriptionClass = computed(() => heroDescriptionClass(variant.value));
const buttonsClass = computed(() => heroButtonsClass(variant.value));
</script>

<style scoped>
.rc-hero-title > button {
  font: inherit;
  text-align: inherit;
  text-transform: inherit;
  letter-spacing: inherit;
  line-height: inherit;
}

.rc-hero-title :deep(:is(p, h2)) {
  margin: 0;
  font: inherit;
  color: inherit;
  text-align: inherit;
  text-transform: uppercase;
  letter-spacing: inherit;
  line-height: inherit;
}
</style>
