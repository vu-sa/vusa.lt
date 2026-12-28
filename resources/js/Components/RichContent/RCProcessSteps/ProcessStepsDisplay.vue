<template>
  <RCSection
    :id="anchorId ? `rc-${anchorId}` : undefined"
    :title="element.options?.title"
    :subtitle="element.options?.subtitle"
    :eyebrow="element.options?.eyebrow"
    :band
    :align="element.options?.align ?? 'start'"
    :heading-level="element.options?.headingLevel"
    :show-separator="element.options?.showSeparator ?? separatorDefault('process-steps')"
    inner="wide"
    :editable
    @update:header="updateOptions"
  >
    <div v-if="steps.length > 0">
      <ol :class="['grid gap-8 @xl/rc-block:gap-10', COLUMN_CLASS[columns]]">
        <li
          v-for="(step, index) in steps"
          :key="index"
          class="relative border-t-2 border-brand pt-5"
        >
          <div v-if="editable && steps.length > 1" class="absolute top-2 right-0 z-10">
            <Button
              type="button"
              variant="ghost"
              size="icon"
              class="size-6 text-muted-foreground hover:bg-status-danger-surface hover:text-status-danger"
              :title="$t('rich-content.remove_step')"
              data-rc-interactive
              data-rc-step-remove
              @click.stop="removeStep(index)"
            >
              <IFluentDelete24Regular class="size-3.5" />
            </Button>
          </div>

          <!-- The numeral is decoration for the ordered list the markup already is, so it is
               `aria-hidden`: a screen reader announcing "zero one, one, Užpildyk anketą" reads
               the same number twice. -->
          <span class="u-display block text-3xl text-brand" aria-hidden="true">
            {{ String(index + 1).padStart(2, '0') }}
          </span>

          <TiptapEditor
            v-if="editable"
            :model-value="step.title ?? ''"
            preset="marks"
            toolbar="bubble"
            html
            class="rc-step-title-editor mt-3 text-lg font-bold text-foreground"
            :placeholder="$t('rich-content.step_title')"
            data-rc-step-title
            data-rc-interactive
            @update:model-value="updateStep(index, { title: ($event as string) ?? '' })"
          />
          <h3 v-else class="rc-step-title mt-3 text-lg font-bold text-foreground">
            <RichContentTiptapHTML v-if="hasTiptapContent(step.title)" :json_content="step.title" />
            <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
            <span v-else-if="hasHtmlText(step.title)" v-html="step.title" />
            <template v-else>
              {{ step.title }}
            </template>
          </h3>

          <TiptapEditor
            v-if="editable"
            :model-value="step.text ?? ''"
            preset="marks"
            toolbar="bubble"
            html
            class="rc-step-text-editor mt-2 leading-relaxed text-pretty text-muted-foreground"
            :placeholder="$t('rich-content.step_text')"
            data-rc-step-text
            data-rc-interactive
            @update:model-value="updateStep(index, { text: ($event as string) ?? '' })"
          />
          <template v-else>
            <div
              v-if="hasTiptapContent(step.text)"
              class="rc-step-text mt-2 leading-relaxed text-pretty text-muted-foreground"
            >
              <RichContentTiptapHTML :json_content="step.text" />
            </div>
            <!-- A <div>, not a <p>: the stored HTML is itself <p>…</p>, which the SSR markup parser would split. -->
            <!-- v-html: sanitized on write (ContentPart::sanitizeJsonContentHtml) -->
            <div
              v-else-if="hasHtmlText(step.text)"
              class="rc-step-text mt-2 leading-relaxed text-pretty text-muted-foreground"
              v-html="step.text"
            />
            <p
              v-else-if="step.text"
              class="rc-step-text mt-2 leading-relaxed text-pretty text-muted-foreground"
            >
              {{ step.text }}
            </p>
          </template>
        </li>
      </ol>

      <div v-if="editable" class="mt-8 flex justify-center">
        <RCAddPlaceholder :label="$t('rich-content.add_step')" data-rc-step-add @click="addStep" />
      </div>
    </div>

    <!-- Zero steps empty state in edit mode -->
    <div
      v-else-if="editable"
      class="flex min-h-[200px] flex-col items-center justify-center rounded-2xl border border-dashed border-border p-8 text-center"
      data-rc-step-empty
    >
      <p class="mb-4 text-sm text-muted-foreground">
        {{ $t('rich-content.no_steps') }}
      </p>
      <Button variant="outline" size="sm" @click="addStep">
        <IFluentAdd12Regular class="mr-1 size-3.5" />
        {{ $t('rich-content.add_step') }}
      </Button>
    </div>
  </RCSection>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent } from 'vue';
import IFluentAdd12Regular from '~icons/fluent/add12-regular';
import IFluentDelete24Regular from '~icons/fluent/delete24-regular';

import { Button } from '@/Components/ui/button';
import type { ProcessSteps } from '@/Types/contentParts';
import { hasHtmlText } from '@/Utils/String';

import type { BandResolution } from '../bandLayout';
import RCSection from '../RCSection.vue';
import { separatorDefault } from '../Types/display';

// Lazy-loaded: only ever mounted while `editable` — a static import would bundle the
// full-screen editor's Tiptap controls into every public page that renders a process-steps block.
const TiptapEditor = defineAsyncComponent(() => import('@/Components/TipTap/TiptapEditor.vue'));
const RichContentTiptapHTML = defineAsyncComponent(() => import('../RichContentTiptapHTML.vue'));
const RCAddPlaceholder = defineAsyncComponent(
  () => import('../Editor/Fullscreen/RCAddPlaceholder.vue'),
);

/**
 * A numbered process — "how you join", "how a request is handled".
 *
 * Each step hangs off a brand rule along its top edge rather than sitting in a card, and the
 * numeral is set in the display face: the sequence is the content, so it is what carries the
 * weight. Renders as a real `<ol>`, which is what it is.
 */
const props = defineProps<{
  element: ProcessSteps;
  anchorId?: number | null;
  band?: BandResolution;
  /** Full-screen editor mode: the optional title/subtitle/eyebrow header becomes
   *  click-to-edit. Undefined/false in every other context. */
  editable?: boolean;
  /** Declared (but unused) purely to intercept `BlockPreviewRenderer`'s generic
   *  `inlineEditable` fallthrough — this block has no per-field claiming, but an
   *  undeclared non-undefined prop would otherwise land on the root as a stray attribute. */
  blockKey?: string;
  /** @see blockKey */
  activeInlineField?: string | null;
}>();

const emit = defineEmits<(e: 'update:element', value: ProcessSteps) => void>();

function hasTiptapContent(node: unknown): boolean {
  if (!node || typeof node !== 'object' || !('content' in node)) {
    return false;
  }
  const { content } = node as { content: unknown };
  return Array.isArray(content) && content.length > 0;
}

function updateOptions(patch: { title?: string; subtitle?: string; eyebrow?: string }): void {
  emit('update:element', { ...props.element, options: { ...props.element.options, ...patch } });
}

const COLUMN_CLASS: Record<number, string> = {
  2: '@xl/rc-block:grid-cols-2',
  3: '@xl/rc-block:grid-cols-2 @min-[52rem]/rc-block:grid-cols-3',
  4: '@xl/rc-block:grid-cols-2 @min-[60rem]/rc-block:grid-cols-4',
};

const steps = computed(() => props.element.json_content ?? []);

// Coerced once here: the value arrives from a Select, so it can be the string "3".
const columns = computed(() => {
  const n = Number(props.element.options?.columns);

  return n === 2 || n === 4 ? n : 3;
});

function updateStep(index: number, patch: Partial<ProcessSteps['json_content'][number]>): void {
  const newSteps = [...steps.value];
  if (newSteps[index]) {
    newSteps[index] = { ...newSteps[index], ...patch };
    emit('update:element', { ...props.element, json_content: newSteps });
  }
}

function removeStep(index: number): void {
  if (steps.value.length <= 1) {
    return;
  }
  const newSteps = steps.value.filter((_, i) => i !== index);
  emit('update:element', { ...props.element, json_content: newSteps });
}

function addStep(): void {
  emit('update:element', {
    ...props.element,
    json_content: [...steps.value, { title: '', text: '' }],
  });
}
</script>

<style scoped>
.rc-step-title-editor :deep(.tiptap-content),
.rc-step-text-editor :deep(.tiptap-content) {
  min-height: 0;
  overflow: visible;
  border: 0;
  background: transparent;
}

.rc-step-title-editor :deep(.ProseMirror),
.rc-step-text-editor :deep(.ProseMirror) {
  min-height: 0;
  padding: 0;
  font: inherit;
  color: inherit;
  line-height: inherit;
}

.rc-step-title-editor :deep(.ProseMirror p),
.rc-step-text-editor :deep(.ProseMirror p) {
  margin: 0;
}

.rc-step-title :deep(p) {
  margin: 0;
  font: inherit;
  color: inherit;
  display: inline;
}

.rc-step-text :deep(p) {
  margin: 0;
  font: inherit;
  color: inherit;
}

.rc-step-title :deep(a),
.rc-step-text :deep(a) {
  color: var(--brand);
  text-decoration: underline;
  font-weight: 500;
}
</style>
