<template>
  <OverviewSection
    :title="sectionTitle"
    :icon="Landmark"
    :variant="editorial ? 'editorial' : 'home'"
    content-ruled
    :empty="institutions.length === 0"
    :empty-text="emptyText ?? $t('visos institucijos posėdžius fiksuoja laiku')"
    :href
    :href-label
  >
    <InstitutionAttentionList :frame="editorial ? 'rules' : 'box'" :institutions="visibleInstitutions" @record="emit('record', $event)" />

    <div v-if="askable" class="-ml-3 flex flex-wrap items-center gap-x-1 gap-y-1" data-slot="institutions-needing-attention-actions">
      <SpotlightPopover
        :title="$t('visak.activity_request.spotlight_title')"
        :description="$t('visak.activity_request.spotlight_body')"
        :is-dismissed="askSpotlight.isDismissed.value"
        @dismiss="askSpotlight.dismiss()"
      >
        <Button
          variant="ghost"
          size="sm"
          class="pointer-coarse:h-11"
          data-slot="institutions-needing-attention-ask"
          @click="ask"
        >
          <MailQuestion aria-hidden="true" />
          {{ $t('visak.activity_request.ask') }}
        </Button>
      </SpotlightPopover>
    </div>
  </OverviewSection>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { Landmark, MailQuestion } from '@lucide/vue';
import { computed } from 'vue';

import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { Button } from '@/Components/ui/button';

import type { InstitutionActivityInsight } from './types';
import InstitutionAttentionList from './InstitutionAttentionList.vue';

const props = defineProps<{
  editorial?: boolean;
  institutions: InstitutionActivityInsight[];
  title?: string;
  /** Maximum rows shown on the page. Unset shows all. */
  limit?: number;
  /** Direct link in the section header (e.g. to a filtered Institutions index) instead of a modal. */
  href?: string;
  hrefLabel?: string;
  emptyText?: string;
  /** Offers to email the representatives of every listed institution "Ar vyko posėdis?". */
  askable?: boolean;
}>();

const emit = defineEmits<{
  record: [institution: InstitutionActivityInsight];
  ask: [institutions: InstitutionActivityInsight[]];
}>();

const askSpotlight = useFeatureSpotlight('activity-requests-v1');

function ask(): void {
  askSpotlight.dismiss();
  emit('ask', props.institutions);
}

const sectionTitle = computed(() => props.title ?? $t('Tavo institucijos'));

const visibleInstitutions = computed(() =>
  props.limit === undefined ? props.institutions : props.institutions.slice(0, props.limit));

</script>
