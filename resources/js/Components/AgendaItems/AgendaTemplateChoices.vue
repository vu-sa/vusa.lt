<template>
  <div v-if="compact" class="flex flex-wrap gap-2" data-slot="agenda-template-choices">
    <Button
      v-for="choice in choices"
      :key="choice.key ?? 'plain'"
      type="button"
      :variant="choice.key ? 'outline' : 'ghost'"
      voice="sentence"
      size="sm"
      class="h-auto min-h-8 max-w-full gap-1.5 whitespace-normal text-left pointer-coarse:min-h-11"
      :data-testid="`agenda-template-${choice.key ?? 'plain'}`"
      @click="emit('choose', choice.key)"
    >
      <Plus class="size-4 shrink-0" />
      {{ choice.label }}
    </Button>
  </div>
  <ActionChoiceList v-else data-slot="agenda-template-choices">
    <ActionChoiceButton
      v-for="choice in choices"
      :key="choice.key ?? 'plain'"
      :title="choice.label"
      :description="choice.description"
      :icon="choice.icon"
      :indicator="selected === undefined ? 'chevron' : 'check'"
      :selected="selected !== undefined && selected === choice.key"
      :data-testid="`agenda-template-${choice.key ?? 'plain'}`"
      @click="emit('choose', choice.key)"
    />
  </ActionChoiceList>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import { ClipboardList, Plus, Text } from '@lucide/vue';

import ActionChoiceButton from '@/Components/ActionWindow/ActionChoiceButton.vue';
import ActionChoiceList from '@/Components/ActionWindow/ActionChoiceList.vue';
import { Button } from '@/Components/ui/button';

import type { AgendaTemplateSchema } from './agendaTemplates';

/** The templates a body offers, plus the ordinary item (`null`). */
const props = defineProps<{
  schemas: AgendaTemplateSchema[];
  /** The current answer; leave out where a choice adds something instead of changing it. */
  selected?: string | null;
  /** Small add buttons under a list that already has rows. */
  compact?: boolean;
}>();

const emit = defineEmits<{
  choose: [template: string | null];
}>();

const choices = computed(() => [
  ...props.schemas.map(schema => ({
    key: schema.key,
    label: schema.label,
    description: schema.always_private ? $t('agenda_templates.ui.private_short') : undefined,
    icon: ClipboardList,
  })),
  { key: null, label: $t('agenda_templates.ui.plain'), description: undefined, icon: Text },
]);
</script>
