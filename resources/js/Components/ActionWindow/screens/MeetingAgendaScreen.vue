<template>
  <ActionWindowScreen
    :title="$t('action_window.meeting.agenda.title')"
    :subtitle="$t('action_window.meeting.agenda.subtitle')"
  >
    <ActionChoiceList v-if="!editing">
      <ActionChoiceButton
        :title="$t('action_window.meeting.agenda.add')"
        :description="$t('action_window.meeting.agenda.add_description')"
        :icon="ListPlus"
        @click="startEditing"
      />
      <ActionChoiceButton
        :title="$t('action_window.meeting.agenda.bulk')"
        :description="$t('action_window.meeting.agenda.bulk_description')"
        :icon="ClipboardPaste"
        @click="chooseBulk"
      />
      <ActionChoiceButton
        :title="$t('action_window.meeting.agenda.skip')"
        :description="$t('action_window.meeting.agenda.skip_description')"
        :icon="SkipForward"
        @click="skip"
      />
    </ActionChoiceList>

    <AgendaItemsEditor v-else v-model="titles" v-model:private-flags="privateFlags" />

    <template v-if="editing" #footer>
      <div class="flex items-center gap-2">
        <Button variant="ghost" size="lg" class="pointer-coarse:h-11" @click="editing = false">
          <ChevronLeft class="size-4" />
          {{ $t('action_window.common.back') }}
        </Button>
        <ActionWindowPrimaryButton class="flex-1" @click="submit">
          {{ $t('action_window.common.continue') }}
        </ActionWindowPrimaryButton>
      </div>
    </template>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { ChevronLeft, ClipboardPaste, ListPlus, SkipForward } from '@lucide/vue';

import { useActionWindow, useScreenState } from '@/Composables/useActionWindow';
import { Button } from '@/Components/ui/button';
import type { AgendaItemFormData } from '@/Composables/useMeetingCreation';

import ActionChoiceButton from '../ActionChoiceButton.vue';
import ActionChoiceList from '../ActionChoiceList.vue';
import ActionWindowPrimaryButton from '../ActionWindowPrimaryButton.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';
import AgendaItemsEditor from '../AgendaItemsEditor.vue';

const { draft, advance, setAgendaItems, updateMeeting } = useActionWindow();

const titles = useScreenState<string[]>('titles', () => draft.agendaItems.length > 0
  ? draft.agendaItems.map(item => item.title)
  : ['']);

const editing = useScreenState('editing', () => draft.agendaItems.length > 0);
const privateFlags = useScreenState('privateFlags', () => draft.agendaItems.map(item => Boolean(item.is_private)));

const startEditing = () => {
  updateMeeting({ open_bulk_agenda: false });
  editing.value = true;
};

/**
 * Pasting a whole timetable belongs in the meeting page's add sheet, which recognises
 * per-item times. The window only records the intent; the server opens that sheet
 * once the meeting exists.
 */
const chooseBulk = () => {
  setAgendaItems([]);
  updateMeeting({ open_bulk_agenda: true });
  advance('meeting.review');
};

const skip = () => {
  setAgendaItems([]);
  updateMeeting({ open_bulk_agenda: false });
  advance('meeting.review');
};

const submit = () => {
  // Blank lines are how the editor grows, not something the user meant to add.
  const items: AgendaItemFormData[] = titles.value
    .map((title, index) => ({ title: title.trim(), is_private: Boolean(privateFlags.value[index]) }))
    .filter(item => item.title !== '')
    .map((item, index) => ({ ...item, description: '', order: index + 1 }));

  setAgendaItems(items);
  updateMeeting({ open_bulk_agenda: false });
  advance('meeting.review');
};
</script>
