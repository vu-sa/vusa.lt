<template>
  <PreviewPane
    entity-type="agenda_item"
    :eyebrow="$t('Darbotvarkės klausimas')"
    :title="item.title || $t('Be pavadinimo')"
    :href="showHref"
    :subtitle="item.meeting_title"
  >
    <template #badges>
      <StatusBadge v-if="decisionStatus" :status="decisionStatus" />
      <Badge v-if="item.brought_by_students" variant="outline">
        {{ $t('Pateikė studentai') }}
      </Badge>
    </template>

    <template #actions>
      <slot name="actions">
        <Button as-child variant="outline" voice="sentence" size="sm">
          <PreviewLink action :href="showHref">
            {{ $t('Atidaryti klausimą') }}
          </PreviewLink>
        </Button>
      </slot>
      <Button v-if="item.meeting_id" as-child variant="outline" size="sm" voice="sentence">
        <PreviewLink action :href="route('meetings.show', item.meeting_id)">
          {{ entityText('open', 'meeting') }}
        </PreviewLink>
      </Button>
    </template>

    <PreviewFacts>
      <PreviewFact :label="$t('Tipas')">
        <AgendaItemTypeMark :type="item.type" />
      </PreviewFact>
      <PreviewFact v-if="institutionName" :label="$t('Institucija')">
        <PreviewLink
          v-if="item.institution_ids?.length"
          :href="route('institutions.show', item.institution_ids[0])"
          class="hover:text-brand"
        >
          {{ institutionName }}
        </PreviewLink>
        <template v-else>
          {{ institutionName }}
        </template>
      </PreviewFact>
      <PreviewFact
        v-if="item.tenant_shortnames?.length"
        :label="$t('forms.fields.tenant')"
        :value="item.tenant_shortnames[0]"
      />
      <PreviewFact :label="$t('Data')" :value="meetingDate" tabular />
      <PreviewFact v-if="studentVote" :label="$t('Kaip balsavo studentai')">
        <StatusBadge :status="studentVote" />
      </PreviewFact>
      <PreviewFact v-if="studentBenefit" :label="$t('Nauda studentams')">
        <StatusBadge :status="studentBenefit" />
      </PreviewFact>
    </PreviewFacts>

    <PreviewSection v-if="item.description" :title="$t('meetings.item.description')">
      <p class="text-sm whitespace-pre-line text-muted-foreground">
        {{ item.description }}
      </p>
    </PreviewSection>
  </PreviewPane>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import {
  PreviewFact,
  PreviewFacts,
  PreviewPane,
  PreviewSection,
  StatusBadge,
} from '@/Components/Patterns';
import PreviewLink from '@/Components/Patterns/PreviewLink.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { getSearchTranslation } from '@/Composables/useTranslatedTitle';
import { statusFor, studentBenefitStatuses, voteStatuses } from '@/Constants/statusIcons';
import type { AgendaItemSearchResult } from '@/Search/core/types';
import { formatDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

import AgendaItemTypeMark from './AgendaItemTypeMark.vue';

const props = defineProps<{
  item: AgendaItemSearchResult;
}>();

const showHref = computed(() => route('agendaItems.show', props.item.id));
const institutionName = computed(() => getSearchTranslation(props.item, 'institution_name'));
const decisionStatus = computed(() => statusFor(voteStatuses, props.item.decision));
const studentVote = computed(() => statusFor(voteStatuses, props.item.student_vote));
const studentBenefit = computed(() =>
  statusFor(studentBenefitStatuses, props.item.student_benefit),
);
// Search documents store Unix seconds.
const meetingDate = computed(() =>
  props.item.meeting_start_time ? formatDate(props.item.meeting_start_time * 1000) : null,
);
</script>
