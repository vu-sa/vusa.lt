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
    <!-- Grouped cards — one RCFeatureCard per group (tenant), events as a footer link list. -->
    <div
      v-if="hasGroups && style === 'cards'"
      class="grid gap-6"
      :class="smartGridCols(groups.length)"
    >
      <RCFeatureCard
        v-for="group in groups"
        :key="group.key"
        :title="group.label"
        :cover-image="coverImageFor(group.items)"
        :cover-alt="group.label"
        :badge="group.items.length > 1 ? group.items.length : null"
      >
        <template #cover-fallback>
          <IFluentTent24Regular class="size-10 text-brand/50" />
        </template>
        <ul class="contents">
          <li v-for="event in group.items" :key="event.id">
            <SmartLink
              :href="safeHref(event.href)"
              class="relative z-20 -mx-2.5 flex items-start gap-3 p-2.5 transition-colors hover:bg-secondary/60"
            >
              <DatePlate v-if="event.date" :date="event.date" size="sm" />
              <div class="min-w-0 flex-1">
                <p
                  class="text-sm font-medium text-foreground transition-colors group-hover:text-brand"
                >
                  {{ dateSpan(event).primary }}
                </p>
                <p
                  v-if="event.location"
                  class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground"
                >
                  <IFluentLocation20Regular class="size-3 shrink-0" />
                  <span class="truncate">{{ event.location }}</span>
                </p>
              </div>
              <IFluentChevronRight12Regular
                class="mt-2 size-3 shrink-0 text-muted-foreground transition-colors group-hover:text-brand"
              />
            </SmartLink>
          </li>
        </ul>
      </RCFeatureCard>
    </div>

    <!-- Ungrouped cards -->
    <div v-else-if="style === 'cards'" class="grid gap-6" :class="smartGridCols(items.length)">
      <RCFeatureCard
        v-for="event in items"
        :key="event.id"
        :title="event.title"
        :cover-image="event.imageUrl"
        :image="event.image_media"
        :cover-alt="event.title"
        :meta="dateSpan(event).primary"
        :href="safeHref(event.href)"
      >
        <template #cover-fallback>
          <IFluentTent24Regular class="size-10 text-brand/50" />
        </template>
        <p v-if="event.location" class="flex items-center gap-1 text-xs text-muted-foreground">
          <IFluentLocation20Regular class="size-3 shrink-0" />
          <span class="truncate">{{ event.location }}</span>
        </p>
      </RCFeatureCard>
    </div>

    <HairlineList
      v-else-if="!isEmpty"
      as="ul"
      :class="
        element.options?.title && element.options?.showSeparator !== false
          ? 'border-t-0'
          : undefined
      "
    >
      <li v-for="event in items" :key="event.id">
        <EventRow
          :title="event.title"
          :date="event.date ?? ''"
          :end-date="event.endDate"
          :all-day="event.isAllDay"
          :location="event.location"
          :href="safeHref(event.href)"
        />
      </li>
    </HairlineList>

    <!-- Empty state: a ruled panel, same language as the rows above it. -->
    <div v-if="isEmpty" class="border border-border bg-secondary/40 py-16 text-center">
      <IFluentTent24Regular class="mx-auto mb-4 size-8 text-muted-foreground" />
      <p class="text-muted-foreground">
        {{ element.options?.emptyMessage || $t('rich-content.event_list_empty') }}
      </p>
    </div>
  </RCSection>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
/**
 * Displays the `event-list` block's server-resolved payload (see `EventListResolver`).
 */
import { computed } from 'vue';

import { DatePlate, HairlineList } from '@/Components/Public/Base';
import EventRow from '@/Components/Public/Calendar/EventRow.vue';
import SmartLink from '@/Components/Public/SmartLink.vue';
import type { EventListResolved, EventListResolvedItem } from '@/Types/contentParts';
import { LocaleEnum } from '@/Types/enums';
import { formatEventDateSpan } from '@/Utils/dateTime';
import { safeHref } from '@/Utils/safeHref';

import type { BandResolution } from '../bandLayout';
import { smartGridCols } from '../gridStacking';
import RCFeatureCard from '../RCFeatureCard.vue';
import RCSection from '../RCSection.vue';

const props = defineProps<{
  element: models.ContentPart;
  html?: boolean;
  anchorId?: number | null;
  resolved?: EventListResolved | null;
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

const style = computed(() => props.element.options?.style ?? 'cards');
// `resolved` is `undefined` in every editor-preview surface until the debounced fetch
// returns (see composables/useLiveBlockPreview.ts / useContentPartPreview.ts), and was
// previously dereferenced with a `!` assertion here — reachable and previously crashed
// with "can't access property 'items', $props.resolved is undefined" on the exact
// preview paths that don't await resolution. Mirror LinkListDisplay.vue's safe-computed
// pattern instead.
const groups = computed(() => props.resolved?.groups ?? []);
const items = computed(() => props.resolved?.items ?? []);
const hasGroups = computed(() => groups.value.length > 0);
const isEmpty = computed(() => (props.resolved?.meta?.total ?? 0) === 0);

const dateSpan = (event: EventListResolvedItem) =>
  formatEventDateSpan(event.date, event.endDate, { allDay: event.isAllDay, locale: locale.value });

function coverImageFor(items: EventListResolvedItem[]): string | null {
  return items.find((item) => item.imageUrl)?.imageUrl ?? null;
}
</script>
