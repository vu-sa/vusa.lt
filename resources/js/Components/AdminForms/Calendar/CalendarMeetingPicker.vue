<template>
  <FormPanel :title="$t('Susietas posėdis')" :icon="CalendarClock">
    <FormFieldWrapper
      id="meeting_id"
      :label="$t('Posėdis')"
      :error
      :hint="selected ? $t('meetings.announce.timing_locked') : $t('Renginio laikas bus toks pat kaip posėdžio.')"
    >
      <CollectionSelectDialog
        v-model:open="open"
        collection="meetings"
        :base-filter-by="VUSA_MEETINGS"
        allow-empty
        :clear-label="$t('Nesieti su posėdžiu')"
        :initial-hits="selected ? [selected] : []"
        :title="$t('Pasirink posėdį')"
        :description="$t('meetings.announce.external_not_allowed')"
        :confirm-label="$t('Pasirinkti')"
        :search-placeholder="$t('Ieškoti posėdžio...')"
        :empty-message="$t('Posėdžių nerasta')"
        @confirm="selected = $event[0] ?? null"
      >
        <template #trigger>
          <Button id="meeting_id" type="button" variant="field" class="w-full">
            <span class="truncate" :class="{ 'text-muted-foreground': !selected }">
              {{ selected?.title ?? $t('Pasirink posėdį') }}
            </span>
            <ChevronDown class="size-4 opacity-50" aria-hidden="true" />
          </Button>
        </template>
      </CollectionSelectDialog>
    </FormFieldWrapper>

    <p v-if="selected?.subtitle" class="text-sm text-muted-foreground">
      {{ selected.subtitle }}
    </p>
    <p v-if="selected" class="text-sm leading-relaxed text-muted-foreground">
      {{ isDraft ? $t('meetings.announce.form_alert_draft') : $t('meetings.announce.form_alert_published') }}
    </p>
  </FormPanel>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { CalendarClock, ChevronDown } from '@lucide/vue';

import { FormPanel } from '@/Components/Patterns';
import { CollectionSelectDialog } from '@/Components/Pickers';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';

import FormFieldWrapper from '../FormFieldWrapper.vue';

/** Chooses the meeting a new event announces; the server checks the choice again. */
defineProps<{
  isDraft: boolean;
  error?: string;
}>();

const VUSA_MEETINGS = 'governance_scope:=vusa';

const selected = defineModel<NormalizedSearchHit | null>({ required: true });
const open = defineModel<boolean>('open', { default: false });
</script>
