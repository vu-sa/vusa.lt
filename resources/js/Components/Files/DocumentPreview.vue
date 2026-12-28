<template>
  <PreviewPane
    entity-type="document"
    :eyebrow="$t('Dokumentas')"
    :title="document.title || $t('Be pavadinimo')"
    :href="showHref"
    :subtitle="document.content_type"
  >
    <template v-if="!document.is_active" #badges>
      <StatusBadge :status="INACTIVE" />
    </template>

    <template #actions>
      <slot name="actions">
        <Button as-child variant="outline" voice="sentence" size="sm">
          <PreviewLink action :href="showHref">
            {{ entityText('open', 'document') }}
          </PreviewLink>
        </Button>
        <Button v-if="document.anonymous_url" as-child variant="outline" size="sm" voice="sentence">
          <a :href="safeHref(document.anonymous_url)" target="_blank" rel="noopener noreferrer">
            <ExternalLink aria-hidden="true" />
            {{ entityText('open', 'file') }}
          </a>
        </Button>
      </slot>
    </template>

    <PreviewFacts>
      <PreviewFact v-if="institutionName" :label="$t('Institucija')" :value="institutionName" />
      <PreviewFact :label="$t('forms.fields.tenant')" :value="document.tenant_shortname" />
      <PreviewFact v-if="document.language" :label="$t('Kalba')" :value="document.language" />
      <PreviewFact :label="$t('Data')" :value="documentDate" tabular />
    </PreviewFacts>

    <PreviewSection v-if="document.summary" :title="$t('Santrauka')">
      <p class="text-sm whitespace-pre-line text-muted-foreground">
        {{ document.summary }}
      </p>
    </PreviewSection>
  </PreviewPane>
</template>

<script setup lang="ts">
import { CircleSlash, ExternalLink } from '@lucide/vue';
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
import { Button } from '@/Components/ui/button';
import { getSearchTranslation } from '@/Composables/useTranslatedTitle';
import type { StatusPresentation } from '@/Constants/statusIcons';
import type { DocumentSearchResult } from '@/Search/core/types';
import { formatDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { safeHref } from '@/Utils/safeHref';

// An active document is the healthy default and gets no badge.
const INACTIVE: StatusPresentation = { label: 'Neaktyvus', role: 'neutral', icon: CircleSlash };

const props = defineProps<{
  document: DocumentSearchResult;
}>();

const showHref = computed(() => route('documents.show', props.document.id));
const institutionName = computed(() => getSearchTranslation(props.document, 'institution_name'));
// Search documents store Unix seconds.
const documentDate = computed(() =>
  props.document.document_date ? formatDate(props.document.document_date * 1000) : null,
);
</script>
