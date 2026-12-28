<template>
  <div v-if="rows.length || editable" class="@container/rc-block">
    <!-- Same heading and hairline list as an event's agenda (PublicAgendaList). -->
    <div class="mb-4 border-l-2 border-brand pl-3">
      <RCInlineText
        v-if="editable"
        :as="titleTag"
        class="u-display text-lg font-bold tracking-tight text-foreground @md/rc-block:text-xl"
        :model-value="element.options?.title ?? ''"
        :editable
        :placeholder="$t('Tvarkaraštis')"
        @click.stop
        @update:model-value="updateTitle"
      />
      <component
        :is="titleTag"
        v-else
        class="u-display text-lg font-bold tracking-tight text-foreground @md/rc-block:text-xl"
      >
        {{ heading }}
      </component>
    </div>

    <p
      v-if="!rows.length"
      class="border-y border-border py-6 text-center text-sm text-muted-foreground"
    >
      {{ $t('rich-content.no_timetable_rows') }}
    </p>
    <ol v-else class="divide-y divide-border border-y border-border">
      <li
        v-for="(row, index) in rows"
        :key="index"
        :class="[
          'group/row grid grid-cols-1 gap-x-6 gap-y-1 py-4 @md/rc-block:items-baseline',
          editable
            ? '@md/rc-block:grid-cols-[8.5rem_1fr_auto]'
            : '@md/rc-block:grid-cols-[5rem_1fr]',
        ]"
      >
        <div v-if="editable" class="flex items-center gap-1 tabular-nums" data-rc-interactive>
          <TimePicker
            variant="ghost"
            size="xs"
            class="w-15 font-bold"
            clearable
            :aria-label="$t('rich-content.start_time')"
            :model-value="parseTimeValue(row.startTime)"
            @update:model-value="(time) => updateRowTime(index, 'startTime', formatTimeValue(time))"
          />
          <span class="text-muted-foreground" aria-hidden="true">–</span>
          <TimePicker
            variant="ghost"
            size="xs"
            class="w-15 text-muted-foreground"
            clearable
            :aria-label="$t('rich-content.end_time')"
            :model-value="parseTimeValue(row.endTime)"
            @update:model-value="(time) => updateRowTime(index, 'endTime', formatTimeValue(time))"
          />
        </div>
        <!-- In a narrow column the times share a line above the title; otherwise the end sits under the start. -->
        <p
          v-else
          class="flex items-baseline gap-1.5 tabular-nums @md/rc-block:flex-col @md/rc-block:gap-0"
        >
          <time class="text-lg leading-snug font-bold text-foreground">{{
            trimSeconds(row.startTime)
          }}</time>
          <time v-if="row.endTime" class="text-sm text-muted-foreground before:content-['–']">{{
            trimSeconds(row.endTime)
          }}</time>
        </p>

        <RCInlineText
          v-if="editable"
          as="p"
          class="min-w-0 text-lg leading-snug font-medium text-pretty text-foreground"
          :model-value="row.title"
          :editable
          :placeholder="$t('rich-content.title')"
          @click.stop
          @update:model-value="updateRowTitle(index, $event)"
        />
        <p v-else class="min-w-0 text-lg leading-snug font-medium text-pretty text-foreground">
          {{ row.title }}
        </p>

        <div
          v-if="editable"
          class="flex shrink-0 items-center transition-opacity group-focus-within/row:opacity-100 group-hover/row:opacity-100 pointer-fine:opacity-0"
          data-rc-interactive
        >
          <Button
            type="button"
            variant="ghost"
            size="icon-sm"
            :disabled="index === 0"
            :title="$t('common.move_up')"
            :aria-label="$t('common.move_up')"
            @click.stop="moveRow(index, -1)"
          >
            <IFluentArrowUp12Regular />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon-sm"
            :disabled="index === rows.length - 1"
            :title="$t('common.move_down')"
            :aria-label="$t('common.move_down')"
            @click.stop="moveRow(index, 1)"
          >
            <IFluentArrowDown12Regular />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon-sm"
            class="hover:text-destructive"
            :title="$t('common.delete')"
            :aria-label="$t('common.delete')"
            @click.stop="removeRow(index)"
          >
            <IFluentDelete12Regular />
          </Button>
        </div>
      </li>
    </ol>

    <Button
      v-if="editable"
      type="button"
      variant="ghost"
      size="sm"
      class="mt-2"
      data-rc-interactive
      @click="addRow"
    >
      <IFluentAdd12Regular />
      {{ $t('common.add_row') }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent } from 'vue';
import IFluentAdd12Regular from '~icons/fluent/add-12-regular';
import IFluentArrowDown12Regular from '~icons/fluent/arrow-down-12-regular';
import IFluentArrowUp12Regular from '~icons/fluent/arrow-up-12-regular';
import IFluentDelete12Regular from '~icons/fluent/delete-12-regular';

import { Button } from '@/Components/ui/button';
import { formatTimeValue, parseTimeValue } from '@/Components/ui/time-picker/timeValue';
import { useBlockTitleTag } from '@/Composables/usePageHeading';
import type { Timetable } from '@/Types/contentParts';

// Lazy-loaded: only ever mounted while `editable` — a static import would bundle the
// full-screen editor's inline-text control into every public page that renders a
// timetable, which never reaches this branch at all.
const RCInlineText = defineAsyncComponent(() => import('../Editor/Fullscreen/RCInlineText.vue'));
const TimePicker = defineAsyncComponent(() => import('@/Components/ui/time-picker/TimePicker.vue'));

const props = defineProps<{
  element: Timetable;
  editable?: boolean;
  blockKey?: string;
}>();

const emit = defineEmits<(e: 'update:element', value: Timetable) => void>();

const titleTag = useBlockTitleTag();

/** MySQL TIME arrives as `HH:MM:SS`; the timetable shows `HH:MM`. */
const trimSeconds = (value?: string | null): string => (value ? value.slice(0, 5) : '');

const rawContent = computed<Timetable['json_content']>(() => {
  const content = props.element.json_content as Timetable['json_content'] | undefined;
  return content ?? [];
});

const rows = computed<Timetable['json_content']>(() => {
  if (props.editable) {
    return rawContent.value;
  }
  return [...rawContent.value]
    .filter((row) => Boolean(row?.startTime))
    .sort((a, b) => String(a.startTime).localeCompare(String(b.startTime)));
});

const heading = computed(
  () => (props.element.options?.title as string | undefined) ?? $t('Tvarkaraštis'),
);

function updateTitle(title: string): void {
  emit('update:element', {
    ...props.element,
    options: {
      ...props.element.options,
      title,
    },
  });
}

function addRow(): void {
  emit('update:element', {
    ...props.element,
    json_content: [...rawContent.value, { startTime: '09:00', endTime: '10:00', title: '' }],
  });
}

function updateRowTitle(index: number, title: string): void {
  const next = [...rawContent.value];
  if (next[index]) {
    next[index] = { ...next[index], title };
    emit('update:element', { ...props.element, json_content: next });
  }
}

function updateRowTime(index: number, field: 'startTime' | 'endTime', value: string): void {
  const next = [...rawContent.value];
  if (next[index]) {
    next[index] = { ...next[index], [field]: value };
    emit('update:element', { ...props.element, json_content: next });
  }
}

function removeRow(index: number): void {
  const next = [...rawContent.value];
  next.splice(index, 1);
  emit('update:element', { ...props.element, json_content: next });
}

function moveRow(fromIndex: number, delta: number): void {
  const toIndex = fromIndex + delta;
  if (toIndex < 0 || toIndex >= rawContent.value.length) return;
  const next = [...rawContent.value];
  const item = next.splice(fromIndex, 1)[0];
  if (item) {
    next.splice(toIndex, 0, item);
    emit('update:element', { ...props.element, json_content: next });
  }
}
</script>
