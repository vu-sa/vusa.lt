<template>
  <span
    v-if="!editable || !current"
    :class="[
      'flex items-center gap-1.5 text-[13px] leading-snug font-semibold',
      statusRoleParts[shown.role].text,
    ]"
    :data-status-role="shown.role"
    data-slot="record-status"
  >
    <component :is="shown.icon" class="size-3.5 shrink-0" aria-hidden="true" />
    {{ $t(shown.label) }}
  </span>
  <!-- aria-disabled, not disabled: the closing menu returns focus to its trigger while the change saves. -->
  <DropdownMenu v-else>
    <DropdownMenuTrigger as-child>
      <button
        type="button"
        :class="[
          'relative inline-flex items-center gap-1.5 rounded-md border bg-background/80 px-2 py-1 text-[13px] leading-none font-semibold transition-colors before:absolute before:inset-x-0 before:-inset-y-3 hover:bg-background',
          'focus-visible:outline-2 focus-visible:outline-ring aria-disabled:opacity-60',
          statusRoleParts[current.role].border,
          statusRoleParts[current.role].text,
        ]"
        :aria-disabled="pending || undefined"
        :aria-busy="pending || undefined"
        :aria-label="`${label}: ${$t(current.label)}`"
        data-slot="record-status-menu"
        :data-status-role="current.role"
      >
        <component :is="current.icon" class="size-3.5 shrink-0" aria-hidden="true" />
        {{ $t(current.label) }}
        <ChevronDown class="size-3.5 shrink-0" aria-hidden="true" />
      </button>
    </DropdownMenuTrigger>
    <DropdownMenuContent align="start">
      <DropdownMenuItem
        v-for="option in options"
        :key="option.value"
        :data-status-option="option.value"
        :aria-current="option.value === value || undefined"
        @select="pick(option.value)"
      >
        <component
          :is="option.status.icon"
          :class="['size-4', statusRoleParts[option.status.role].text]"
          aria-hidden="true"
        />
        {{ $t(option.status.label) }}
        <Check v-if="option.value === value" class="ml-auto size-4" aria-hidden="true" />
      </DropdownMenuItem>
    </DropdownMenuContent>
  </DropdownMenu>
</template>

<script setup lang="ts">
import { Check, ChevronDown, CircleDashed } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { statusRoleParts, type StatusPresentation } from '@/Constants/statusIcons';

interface RecordStatusOption {
  value: string;
  status: StatusPresentation;
}

const props = defineProps<{
  /** Names the control for screen readers, e.g. "Būsena". */
  label: string;
  value: string;
  options: RecordStatusOption[];
  /** A reader who may not change the status gets the plain badge. */
  editable?: boolean;
  pending?: boolean;
}>();

const emit = defineEmits<{ change: [value: string] }>();

const current = computed(
  () => props.options.find((option) => option.value === props.value)?.status,
);
const shown = computed<StatusPresentation>(
  () => current.value ?? { label: props.value, role: 'neutral', icon: CircleDashed },
);

function pick(value: string): void {
  if (!props.pending && value !== props.value) emit('change', value);
}
</script>
