<template>
  <FormPanel :title="$t('Susietas posėdis')" :icon="CalendarClock">
    <FormFieldWrapper
      id="meeting_id"
      :label="$t('Posėdis')"
      :error
      :hint="selected ? undefined : $t('Renginio laikas bus toks pat kaip posėdžio.')"
    >
      <CollectionSelectDialog
        v-model:open="open"
        collection="meetings"
        :base-filter-by="VUSA_MEETINGS"
        allow-empty
        :clear-label="$t('Nesieti su posėdžiu')"
        :initial-hits="selected ? [selected] : []"
        :title="entityText('choose', 'meeting')"
        :description="$t('meetings.announce.external_not_allowed')"
        :confirm-label="$t('common.select')"
        :search-placeholder="$t('Ieškoti posėdžio...')"
        :empty-message="entityText('not_found', 'meeting')"
        @confirm="selected = $event[0] ?? null"
      >
        <template #trigger>
          <Button id="meeting_id" type="button" variant="field" class="w-full">
            <span
              class="truncate"
              :title="title ?? undefined"
              :class="{ 'text-muted-foreground': !selected }"
            >
              {{ selected ? title : entityText('choose', 'meeting') }}
            </span>
            <ChevronsUpDown class="size-4 opacity-50" aria-hidden="true" />
          </Button>
        </template>
      </CollectionSelectDialog>
    </FormFieldWrapper>

    <FormCallout v-if="selected">
      {{
        isDraft
          ? $t('meetings.announce.form_alert_draft')
          : $t('meetings.announce.form_alert_published')
      }}
    </FormCallout>
  </FormPanel>
</template>

<script setup lang="ts">
import { CalendarClock, ChevronsUpDown } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { meetingRecordTitle } from '@/Components/Meetings/meetingRecordTitle';
import { titleWithoutGeneratedDate } from '@/Components/Meetings/meetingTitle';
import { FormCallout, FormPanel } from '@/Components/Patterns';
import { CollectionSelectDialog } from '@/Components/Pickers';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import { entityText } from '@/Utils/entityText';

import FormFieldWrapper from '../FormFieldWrapper.vue';

/** Chooses the meeting a new event announces; the server checks the choice again. */
defineProps<{
  isDraft: boolean;
  error?: string;
}>();

const VUSA_MEETINGS = 'governance_scope:=vusa';

const selected = defineModel<NormalizedSearchHit | null>({ required: true });
const open = defineModel<boolean>('open', { default: false });

/** The meeting page's headline, from the fields the search index holds. */
const title = computed(() => {
  if (!selected.value) {
    return null;
  }

  const {
    start_time_formatted,
    type,
    title: stored,
    institution_names: names = [],
    institution_name_en,
  } = selected.value.raw as {
    start_time_formatted: string;
    type?: string;
    title: string;
    institution_names?: string[];
    institution_name_en?: string;
  };
  const isEnglish = getActiveLanguage() === 'en';
  const noun = titleWithoutGeneratedDate(stored)?.toLocaleLowerCase('lt');

  return meetingRecordTitle({
    start_time: start_time_formatted,
    type,
    // The index keeps only the Lithuanian title.
    noun: isEnglish || !noun ? $t('posėdis') : noun,
    institution: names.length === 1 ? (isEnglish && institution_name_en) || names[0] : null,
  });
});
</script>
