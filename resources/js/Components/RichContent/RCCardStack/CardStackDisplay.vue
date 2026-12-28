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
    <div class="relative mx-auto max-w-lg">
      <!-- Stack of Cards -->
      <div ref="stackRef" class="perspective-1000 relative h-80">
        <RCAddPlaceholder
          v-if="editable && element.json_content.length > 0"
          :label="$t('rich-content.add_card')"
          class="top-1/2 right-0 translate-x-full -translate-y-1/2"
          @click="addCard"
        />
        <div
          v-if="editable && element.json_content.length === 0"
          class="flex h-full flex-col items-center justify-center rounded-xl border border-dashed border-border p-8 text-center"
        >
          <p class="mb-4 text-sm text-muted-foreground">
            {{ $t('rich-content.no_cards') }}
          </p>
          <Button variant="outline" size="sm" @click="addCard">
            <IFluentAdd12Regular class="mr-1 size-3.5" />
            {{ $t('rich-content.add_card') }}
          </Button>
        </div>
        <div
          v-for="(card, index) in element.json_content"
          :key="index"
          role="button"
          tabindex="0"
          class="group/card absolute inset-0 transform-gpu cursor-pointer transition-all duration-700 ease-in-out"
          :data-rc-interactive="editable ? '' : undefined"
          :style="getCardStyle(index)"
          @click="onCardClick(index)"
          @keydown.enter="onCardClick(index)"
        >
          <!-- Fully opaque (`bg-card`, not a tint) — a translucent fill lets the cards
               stacked underneath show through
               the front card wherever they peek out past its edges. -->
          <div
            class="relative flex h-full flex-col rounded-xl border border-border bg-card p-6 transition-colors duration-300 hover:border-brand @min-[44rem]/rc-block:p-8"
          >
            <button
              v-if="editable && index === currentCardIndex && element.json_content.length > 1"
              type="button"
              :class="[
                'absolute top-3 right-3 z-10 flex size-7 shrink-0 items-center justify-center rounded-md text-muted-foreground',
                'opacity-0 transition-opacity group-hover/card:opacity-100',
                'hover:bg-status-danger-surface hover:text-status-danger',
              ]"
              data-rc-interactive
              data-rc-card-stack-remove-item
              :aria-label="$t('rich-content.remove_card')"
              :title="$t('rich-content.remove_card')"
              @click.stop="removeCard(index)"
            >
              <IFluentDelete24Regular class="size-3.5" />
            </button>
            <div
              v-if="card.icon"
              class="mb-4 flex size-12 shrink-0 items-center justify-center border border-border @min-[44rem]/rc-block:mb-6"
            >
              <RCIcon :name="card.icon" class="size-6 text-brand" />
            </div>
            <!-- No icon: the text group fills the remaining height and centers within
                 it instead of sitting bunched at the top of a tall, mostly-empty card. -->
            <div :class="['flex flex-col', !card.icon && 'flex-1 justify-center']">
              <h3
                class="mb-3 text-xl font-bold text-foreground @xl/rc-block:text-xl @min-[44rem]/rc-block:mb-4"
              >
                <RCInlineText
                  v-if="editable"
                  as="span"
                  :model-value="card.title"
                  :editable
                  :placeholder="$t('rich-content.title')"
                  @click.stop
                  @update:model-value="updateCard(index, { ...card, title: $event })"
                />
                <template v-else>
                  {{ card.title }}
                </template>
              </h3>
              <p class="text-[14.5px] leading-relaxed text-muted-foreground @xl/rc-block:text-base">
                <RCInlineText
                  v-if="editable"
                  as="span"
                  :model-value="card.description"
                  :editable
                  :placeholder="$t('rich-content.description')"
                  @click.stop
                  @update:model-value="updateCard(index, { ...card, description: $event })"
                />
                <template v-else>
                  {{ card.description }}
                </template>
              </p>
            </div>
          </div>
        </div>
      </div>

      <Popover
        v-if="editable"
        :open="!!hotspots?.isPopoverOpen(cardHotspotId)"
        @update:open="onCardPopoverOpenChange"
      >
        <PopoverAnchor :reference="stackRef ?? undefined" />
        <PopoverContent
          v-if="hotspots?.isPopoverOpen(cardHotspotId) && currentCard"
          class="w-64"
          @close-auto-focus.prevent
        >
          <div class="flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
              <Button
                type="button"
                variant="outline"
                size="icon-sm"
                :disabled="element.json_content.length <= 1"
                :aria-label="$t('rich-content.previous_card')"
                @click="switchCard(-1)"
              >
                <IFluentChevronLeft24Regular class="size-4" />
              </Button>
              <span class="text-sm text-muted-foreground"
                >{{ currentCardIndex + 1 }} / {{ element.json_content.length }}</span
              >
              <Button
                type="button"
                variant="outline"
                size="icon-sm"
                :disabled="element.json_content.length <= 1"
                :aria-label="$t('rich-content.next_card')"
                @click="switchCard(1)"
              >
                <IFluentChevronRight24Regular class="size-4" />
              </Button>
            </div>
            <Field>
              <FieldLabel>{{ $t('rich-content.icon') }}</FieldLabel>
              <RCIconSelect
                allow-none
                :model-value="currentCard.icon"
                @update:model-value="updateCard(currentCardIndex, { ...currentCard, icon: $event })"
              />
            </Field>
          </div>
        </PopoverContent>
      </Popover>

      <!-- Navigation Indicators -->
      <div class="mt-8 flex justify-center space-x-2">
        <button
          v-for="(card, index) in element.json_content"
          :key="index"
          class="h-1 w-4 transition-all duration-300"
          :class="
            index === currentCardIndex ? 'w-8 bg-brand-fill' : 'bg-border hover:bg-muted-foreground'
          "
          @click="handleIndicatorClick(index)"
        />
      </div>

      <!-- Control Hint -->
      <div v-if="element.options?.hintText" class="mt-4 text-center">
        <p class="text-sm text-muted-foreground">
          {{ element.options.hintText }}
        </p>
      </div>
    </div>
  </RCSection>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, inject, onScopeDispose, ref, watch } from 'vue';
import IFluentAdd12Regular from '~icons/fluent/add12-regular';
import IFluentChevronLeft24Regular from '~icons/fluent/chevron-left-24-regular';
import IFluentChevronRight24Regular from '~icons/fluent/chevron-right-24-regular';
import IFluentDelete24Regular from '~icons/fluent/delete24-regular';

import { Button } from '@/Components/ui/button';
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useMotionAwareAutoplay } from '@/Composables/useMotionAwareAutoplay';
import type { CardStack } from '@/Types/contentParts';

import type { BandResolution } from '../bandLayout';
import { asBoolean } from '../booleanish';
import { ACTIVE_HOTSPOT_KEY } from '../Editor/Fullscreen/useActiveHotspot';
import RCIcon from '../RCIcon.vue';
import RCSection from '../RCSection.vue';

// Lazy-loaded: only ever mounted while `editable` — a static import would bundle the
// full-screen editor's inline-text/add-placeholder/icon-popover controls into every
// public page that renders a card stack, which never reaches these branches at all.
const RCInlineText = defineAsyncComponent(() => import('../Editor/Fullscreen/RCInlineText.vue'));
const RCAddPlaceholder = defineAsyncComponent(
  () => import('../Editor/Fullscreen/RCAddPlaceholder.vue'),
);
const RCIconSelect = defineAsyncComponent(() => import('../RCIconSelect.vue'));
const Field = defineAsyncComponent(() => import('@/Components/ui/field').then((m) => m.Field));
const FieldLabel = defineAsyncComponent(() =>
  import('@/Components/ui/field').then((m) => m.FieldLabel),
);
const Popover = defineAsyncComponent(() =>
  import('@/Components/ui/popover').then((m) => m.Popover),
);
const PopoverAnchor = defineAsyncComponent(() =>
  import('@/Components/ui/popover').then((m) => m.PopoverAnchor),
);
const PopoverContent = defineAsyncComponent(() =>
  import('@/Components/ui/popover').then((m) => m.PopoverContent),
);

const props = defineProps<{
  element: CardStack;
  anchorId?: number | null;
  band?: BandResolution;
  /** Full-screen editor mode: the optional title/subtitle/eyebrow header becomes
   *  click-to-edit, and every card's title/description becomes click-to-edit plain
   *  text (RCInlineText — neither field is a Tiptap doc). Clicking anywhere else on
   *  the card (like pressing Hero's image hotspot button) brings it to the front and
   *  opens a popover with its icon picker and prev/next controls to switch cards
   *  without hunting for a peeking background card to click. Undefined/false in
   *  every other context (public rendering, forms-mode preview, the block picker). */
  editable?: boolean;
  /** Declared (but unused) purely to intercept `BlockPreviewRenderer`'s generic
   *  `inlineEditable` fallthrough — RCInlineText fields here need no hotspot claim
   *  (unlike a mounted TiptapEditor, several can be live at once); the icon popover
   *  uses the injected hotspot state directly (like Hero's image popover), not this
   *  prop's `activeInlineField` contract. */
  blockKey?: string;
  /** @see blockKey */
  activeInlineField?: string | null;
}>();

const emit = defineEmits<(e: 'update:element', value: CardStack) => void>();

// CardStackDisplay renders both publicly and inside the full-screen editor, so —
// unlike a leaf hotspot that only ever mounts when editable — this injection must
// tolerate having no provider (public rendering) rather than throwing.
const hotspots = inject(ACTIVE_HOTSPOT_KEY, undefined);
const stackRef = ref<HTMLElement | null>(null);
const cardHotspotId = computed(() => `${props.blockKey ?? ''}:card`);

function updateOptions(patch: { title?: string; subtitle?: string; eyebrow?: string }): void {
  emit('update:element', { ...props.element, options: { ...props.element.options, ...patch } });
}

type CardStackItem = CardStack['json_content'][number];

function updateCard(index: number, value: CardStackItem): void {
  const next = [...props.element.json_content];
  next[index] = value;
  emit('update:element', { ...props.element, json_content: next });
}

function removeCard(index: number): void {
  emit('update:element', {
    ...props.element,
    json_content: props.element.json_content.filter((_, cardIndex) => cardIndex !== index),
  });
  if (currentCardIndex.value >= index && currentCardIndex.value > 0) currentCardIndex.value -= 1;
}

function addCard(): void {
  const newCard: CardStackItem = { icon: '', title: '', description: '' };
  emit('update:element', {
    ...props.element,
    json_content: [...props.element.json_content, newCard],
  });
  currentCardIndex.value = props.element.json_content.length;
}

// Card stack state
const currentCardIndex = ref(0);
const isRotating = ref(false);
const { isReducedMotion } = useAccessibilityPreferences();
let rotationTimeout: ReturnType<typeof setTimeout> | undefined;

function finishRotation(): void {
  clearTimeout(rotationTimeout);
  isRotating.value = false;
}

function lockRotation(): void {
  finishRotation();
  if (isReducedMotion.value) return;
  isRotating.value = true;
  rotationTimeout = setTimeout(finishRotation, 700);
}

watch(isReducedMotion, (reduced) => {
  if (reduced) finishRotation();
});
onScopeDispose(finishRotation);

const currentCard = computed(() => props.element.json_content[currentCardIndex.value]);

// Function to get card styles for stack effect
const getCardStyle = (index: number) => {
  const totalCards = props.element.json_content.length;
  if (totalCards === 0)
    return { zIndex: 0, transform: '', opacity: 0, transformOrigin: 'center center' };
  const relativeIndex = (index - currentCardIndex.value + totalCards) % totalCards;

  // Stack configuration
  const baseZIndex = 10;
  const rotateStep = 4; // degrees
  const translateStep = 8; // pixels
  const scaleStep = 0.05;
  const opacityStep = 0.15;

  const zIndex = baseZIndex - relativeIndex;
  const rotate = relativeIndex * rotateStep;
  const translateY = relativeIndex * translateStep;
  const scale = 1 - relativeIndex * scaleStep;
  const opacity = 1 - relativeIndex * opacityStep;

  return {
    zIndex,
    transform: `
      translateY(${translateY}px)
      scale(${scale})
      rotateZ(${rotate}deg)
    `,
    opacity: Math.max(0.3, opacity),
    transformOrigin: 'center center',
  };
};

// Function to rotate cards (move current to back)
const rotateCards = () => {
  if (isRotating.value || props.element.json_content.length === 0) return;

  lockRotation();
  currentCardIndex.value = (currentCardIndex.value + 1) % props.element.json_content.length;
};

// Function to set specific card as current
const setCurrentCard = (index: number) => {
  if (isRotating.value || index === currentCardIndex.value) return;

  lockRotation();
  currentCardIndex.value = index;
};

const autoplay = useMotionAwareAutoplay(
  rotateCards,
  () =>
    !props.editable &&
    asBoolean(props.element.options?.autoplay) &&
    props.element.json_content.length > 1,
  () => props.element.options?.autoplayDelay || 5000,
);

const handleUserInteraction = (callback: () => void) => {
  callback();
  autoplay.restart();
};

// Override click handlers to include autoplay management
const handleCardClick = () => {
  handleUserInteraction(rotateCards);
};

const handleIndicatorClick = (index: number) => {
  handleUserInteraction(() => setCurrentCard(index));
};

// Editable mode: clicking a card (like pressing Hero's image hotspot button) brings
// it to the front and opens its icon popover, instead of rotating the stack.
function onCardClick(index: number): void {
  if (!props.editable) {
    handleCardClick();
    return;
  }
  setCurrentCard(index);
  hotspots?.openPopover(cardHotspotId.value);
}

function onCardPopoverOpenChange(open: boolean): void {
  if (open) hotspots?.openPopover(cardHotspotId.value);
  else hotspots?.close(cardHotspotId.value);
}

// Prev/next controls inside the popover — lets an author browse every card without
// hunting for a background card's thin peeking edge to click.
function switchCard(direction: 1 | -1): void {
  const total = props.element.json_content.length;
  if (total < 2) return;
  setCurrentCard((currentCardIndex.value + direction + total) % total);
}
</script>

<style scoped>
.perspective-1000 {
  perspective: 1000px;
}

.transform-gpu {
  transform-style: preserve-3d;
}
</style>
