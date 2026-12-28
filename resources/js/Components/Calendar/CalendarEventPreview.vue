<template>
  <PreviewPane
    entity-type="calendar"
    :eyebrow="$t('Renginys')"
    :title="event.title"
    :href="trashed ? undefined : editHref"
    :subtitle="event.eventType"
  >
    <template #status>
      <slot name="status">
        <StatusBadge
          v-if="event.isDraft !== undefined"
          :status="event.isDraft ? contentStatuses.draft : contentStatuses.published"
        />
      </slot>
    </template>

    <template #actions>
      <slot name="actions">
        <Button as-child variant="outline" voice="sentence" size="sm">
          <PreviewLink action :href="editHref">
            {{ entityText('edit', 'calendar') }}
          </PreviewLink>
        </Button>
      </slot>
    </template>

    <PreviewFacts>
      <PreviewFact :label="$t('Pradžia')" :value="event.startsAt" tabular />
      <PreviewFact v-if="event.endsAt" :label="$t('Pabaiga')" :value="event.endsAt" tabular />
      <PreviewFact v-if="event.location" :label="$t('Vieta')" :value="event.location" />
      <PreviewFact :label="$t('forms.fields.tenant')" :value="event.tenantShortname" />
    </PreviewFacts>
  </PreviewPane>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { PreviewFact, PreviewFacts, PreviewPane, StatusBadge } from '@/Components/Patterns';
import PreviewLink from '@/Components/Patterns/PreviewLink.vue';
import { Button } from '@/Components/ui/button';
import { contentStatuses } from '@/Constants/statusIcons';
import { entityText } from '@/Utils/entityText';

import type { CalendarEventPreviewModel } from './calendarEventPreview';

const props = defineProps<{
  event: CalendarEventPreviewModel;
  /** A trashed event has no editor to open. */
  trashed?: boolean;
}>();

const editHref = computed(() => route('calendar.edit', props.event.id));
</script>
