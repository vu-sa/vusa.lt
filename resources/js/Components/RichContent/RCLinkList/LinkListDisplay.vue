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
    @update:header="updateOptions"
  >
    <div v-if="!isEmpty">
      <!-- Photo style: a grid of RCFeatureCard, one per link. -->
      <div v-if="style === 'photo'" class="grid gap-6" :class="smartGridCols(items.length)">
        <RCFeatureCard
          v-for="item in items"
          :key="item.id ?? item.href"
          :title="item.title"
          :cover-image="item.imageUrl"
          :image="item.image_media"
          :cover-alt="item.title"
          :meta="publishedLabel(item.publishedAt)"
          :href="safeHref(item.href)"
        >
          <template #cover-fallback>
            <IFluentLink24Regular class="size-10 text-brand/50" />
          </template>
        </RCFeatureCard>
      </div>

      <!-- Compact style: a divided list, title left, date right. -->
      <ul v-else class="divide-y divide-border">
        <li v-for="item in items" :key="item.id ?? item.href">
          <SmartLink
            :href="safeHref(item.href)"
            class="group flex items-center justify-between gap-4 px-4 py-3.5 transition-colors hover:bg-foreground/[0.05] pointer-coarse:min-h-11"
            :rel="isExternal(item.href) ? 'noopener noreferrer' : undefined"
          >
            <span
              class="min-w-0 font-medium text-pretty text-foreground transition-colors group-hover:text-brand"
            >
              {{ item.title }}
            </span>
            <span class="flex shrink-0 items-center gap-2">
              <span v-if="item.publishedAt" class="text-xs text-muted-foreground tabular-nums">
                {{ publishedLabel(item.publishedAt) }}
              </span>
              <IFluentChevronRight12Regular
                class="size-3 text-muted-foreground transition-colors group-hover:text-brand"
              />
            </span>
          </SmartLink>
        </li>
      </ul>
    </div>
  </RCSection>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
/**
 * Displays the `link-list` block's server-resolved payload (see `LinkListResolver`).
 * When `meta.total === 0` this renders nothing but the (optional) RCSection header —
 * an empty list never renders empty chrome.
 */
import { computed } from 'vue';

import SmartLink from '@/Components/Public/SmartLink.vue';
import type { LinkList, LinkListResolved } from '@/Types/contentParts';
import { LocaleEnum } from '@/Types/enums';
import { formatDateWith } from '@/Utils/dateTime';
import { safeHref } from '@/Utils/safeHref';

import type { BandResolution } from '../bandLayout';
import { smartGridCols } from '../gridStacking';
import RCFeatureCard from '../RCFeatureCard.vue';
import RCSection from '../RCSection.vue';

const props = defineProps<{
  element: models.ContentPart;
  html?: boolean;
  anchorId?: number | null;
  resolved?: LinkListResolved | null;
  band?: BandResolution;
  /** Full-screen editor mode: the optional title/subtitle/eyebrow header becomes
   *  click-to-edit. Undefined/false in every other context. Nothing else on this type
   *  is author-editable — its list content is entirely server-resolved. */
  editable?: boolean;
  /** Declared (but unused) purely to intercept `BlockPreviewRenderer`'s generic
   *  `inlineEditable` fallthrough — this block has no per-field claiming, but an
   *  undeclared non-undefined prop would otherwise land on the root as a stray attribute. */
  blockKey?: string;
  /** @see blockKey */
  activeInlineField?: string | null;
}>();

const emit = defineEmits<(e: 'update:element', value: models.ContentPart) => void>();

function updateOptions(patch: { title?: string; subtitle?: string; eyebrow?: string }): void {
  emit('update:element', { ...props.element, options: { ...props.element.options, ...patch } });
}

const page = usePage();
const locale = computed(() => (page.props.app.locale ?? LocaleEnum.LT) as LocaleEnum);

const style = computed(() => props.element.options?.style ?? 'photo');
const items = computed(() => {
  if (props.resolved?.items && props.resolved.items.length > 0) {
    return props.resolved.items;
  }
  if (props.element.options?.source === 'manual') {
    const rawLinks = (props.element.json_content as LinkList['json_content'])?.links ?? [];
    return rawLinks.map((link, i) => ({
      id: i,
      title: link.title,
      href: link.url,
      imageUrl: link.imageUrl,
      image_media: null,
      publishedAt: null,
    }));
  }
  return props.resolved?.items ?? [];
});
const isEmpty = computed(() => items.value.length === 0);

function publishedLabel(iso: string | null): string {
  return formatDateWith(
    iso,
    { year: 'numeric', month: 'short', day: 'numeric' },
    {
      locale: locale.value === LocaleEnum.EN ? 'en-GB' : 'lt-LT',
    },
  );
}

function isExternal(href: string): boolean {
  return /^https?:\/\//.test(href);
}
</script>
