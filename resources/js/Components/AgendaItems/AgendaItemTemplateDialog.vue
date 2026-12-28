<template>
  <component :is="isMobile ? Drawer : Dialog" :open @update:open="emit('update:open', $event)">
    <component
      :is="isMobile ? DrawerContent : DialogContent"
      :class="
        isMobile
          ? 'border-t border-border p-0 pb-[env(safe-area-inset-bottom)]'
          : 'flex max-h-[85vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-[560px]'
      "
    >
      <VisuallyHidden>
        <component :is="isMobile ? DrawerTitle : DialogTitle">
          {{ $t('agenda_templates.ui.change') }}
        </component>
      </VisuallyHidden>
      <ActionWindowScreen :title="$t('agenda_templates.ui.change')">
        <AgendaTemplateChoices :schemas :selected @choose="choose" />
      </ActionWindowScreen>
    </component>
  </component>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { VisuallyHidden } from 'reka-ui';

import ActionWindowScreen from '@/Components/ActionWindow/ActionWindowScreen.vue';
import { Dialog, DialogContent, DialogTitle } from '@/Components/ui/dialog';
import { Drawer, DrawerContent, DrawerTitle } from '@/Components/ui/drawer';
import { useIsMobile } from '@/Composables/useIsMobile';

import AgendaTemplateChoices from './AgendaTemplateChoices.vue';
import type { AgendaTemplateSchema } from './agendaTemplates';

const props = defineProps<{
  open: boolean;
  schemas: AgendaTemplateSchema[];
  selected: string | null;
}>();

const emit = defineEmits<{
  'update:open': [value: boolean];
  /** Only a different answer; picking the current one just closes. */
  change: [template: string | null];
}>();

const isMobile = useIsMobile();

const choose = (template: string | null) => {
  emit('update:open', false);
  if (template !== props.selected) emit('change', template);
};
</script>
