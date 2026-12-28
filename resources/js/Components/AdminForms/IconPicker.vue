<template>
  <div class="relative">
    <Popover v-model:open="open">
      <PopoverTrigger as-child>
        <Button :id type="button" variant="field" class="w-full" data-testid="icon-picker-trigger">
          <span :class="['flex min-w-0 items-center gap-2.5', icon && 'mr-10']">
            <Icon
              v-if="icon"
              :icon="`fluent:${icon}`"
              class="size-5 shrink-0"
              data-testid="icon-picker-current"
            />
            <span :class="['truncate', !icon && 'text-muted-foreground']">
              {{ icon ? iconLabel(icon) : $t('Pasirinkti ikoną') }}
            </span>
          </span>
          <ChevronDown class="size-4 opacity-50" aria-hidden="true" />
        </Button>
      </PopoverTrigger>

      <PopoverContent
        align="start"
        :collision-padding="12"
        class="w-88 max-w-[calc(100vw-2rem)] space-y-3 p-3"
      >
        <Input
          v-model="query"
          type="search"
          :placeholder="$t('Ieškoti ikonos')"
          :aria-label="$t('Ieškoti ikonos')"
          @keydown.enter.prevent="pickFirst"
        />
        <SegmentedToggle
          v-model="style"
          voice="sentence"
          :options="styleOptions"
          :label="$t('Ikonos stilius')"
        />

        <div
          class="h-64 overflow-y-auto overscroll-contain"
          data-testid="icon-picker-grid"
          @scroll.passive="showMore"
        >
          <div v-if="loading" class="flex h-full items-center justify-center">
            <Spinner class="size-5 text-muted-foreground" />
          </div>
          <p
            v-else-if="shown.length === 0"
            class="flex h-full items-center justify-center text-sm text-muted-foreground"
          >
            {{ $t('common.nothing_found') }}
          </p>
          <div v-else class="grid grid-cols-6 gap-1">
            <button
              v-for="entry in shown"
              :key="entry.base"
              type="button"
              :class="[
                'flex aspect-square min-h-11 items-center justify-center rounded-md border text-foreground transition-colors',
                'hover:bg-foreground/[0.07] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
                entry.base === currentBase
                  ? 'border-brand bg-brand/5 text-brand'
                  : 'border-transparent',
              ]"
              :title="entry.label"
              :aria-label="entry.label"
              :aria-pressed="entry.base === currentBase"
              @click="pick(entry)"
            >
              <Icon :icon="`fluent:${nameOf(entry)}`" class="size-6" />
            </button>
          </div>
        </div>
      </PopoverContent>
    </Popover>

    <Button
      v-if="icon"
      type="button"
      variant="ghost"
      size="icon"
      class="absolute top-1/2 right-9 z-1 size-8 -translate-y-1/2 pointer-coarse:size-9"
      :aria-label="$t('Pašalinti ikoną')"
      data-testid="icon-picker-clear"
      @click="emit('update:icon', null)"
    >
      <X class="size-4" />
    </Button>
  </div>
</template>

<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { ChevronDown, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, shallowRef, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { Input } from '@/Components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import Spinner from '@/Components/ui/spinner/Spinner.vue';
import {
  iconLabel,
  loadIcons,
  parseIconName,
  searchIcons,
  type IconEntry,
  type IconStyle,
} from '@/Utils/fluentIconCatalogue';

const props = defineProps<{
  icon: string | null;
  id?: string;
}>();

const emit = defineEmits<(e: 'update:icon', value: string | null) => void>();

/** Each icon is its own request, so the grid stops where nobody scrolls. */
const PAGE = 96;

const open = ref(false);
const loading = ref(false);
const query = ref('');
const style = ref<IconStyle>('regular');
const entries = shallowRef<IconEntry[]>([]);

const styleOptions = computed(() => [
  { value: 'regular' as const, label: $t('Kontūras') },
  { value: 'filled' as const, label: $t('Su užpildu') },
]);

const currentBase = computed(() => (props.icon ? parseIconName(props.icon)?.base : undefined));
const found = computed(() => searchIcons(entries.value, query.value));
const limit = ref(PAGE);
const shown = computed(() => found.value.slice(0, limit.value));

watch([query, open], () => {
  limit.value = PAGE;
});

/** Thousands of icons, drawn a page at a time as the grid is scrolled. */
function showMore(event: Event): void {
  const grid = event.target as HTMLElement;
  if (
    limit.value < found.value.length &&
    grid.scrollTop + grid.clientHeight > grid.scrollHeight - 200
  ) {
    limit.value += PAGE;
  }
}

const nameOf = (entry: IconEntry) =>
  entry.names[style.value] ?? entry.names.regular ?? entry.names.filled!;

watch(open, async (isOpen) => {
  if (!isOpen) {
    return;
  }

  query.value = '';
  style.value = (props.icon && parseIconName(props.icon)?.style) || 'regular';

  if (entries.value.length === 0) {
    loading.value = true;
    entries.value = await loadIcons();
    loading.value = false;
  }
});

function pick(entry: IconEntry): void {
  emit('update:icon', nameOf(entry));
  open.value = false;
}

function pickFirst(): void {
  if (query.value.trim() && shown.value[0]) {
    pick(shown.value[0]);
  }
}
</script>
