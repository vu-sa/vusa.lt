<template>
  <span class="inline-flex max-w-full min-w-0 flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
    <InflectedDutyName :name="duty.name" :holder :use-original-duty-name class="font-medium" />
    <InstitutionName
      v-if="duty.institution?.name"
      :name="duty.institution.name"
      :archived="duty.institution.is_active === false || duty.institution.is_active === 0"
      class="text-xs break-words text-muted-foreground"
      native-title
    />
    <Badge v-if="duty.institution?.tenant?.shortname" variant="secondary" class="shrink-0">
      {{ duty.institution.tenant.shortname }}
    </Badge>
  </span>
</template>

<script setup lang="ts">

import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { Badge } from '@/Components/ui/badge';
import type { DutyNameHolder } from '@/Utils/String';

import InflectedDutyName from './InflectedDutyName.vue';

/** Disambiguate a duty with its institution and tenant. */
export interface DutyLabelDuty {
  name: string;
  institution?: {
    name: string;
    is_active?: boolean | number | null;
    tenant?: { shortname?: string | null } | null;
  } | null;
}

export type DutyLabelHolder = DutyNameHolder;

defineProps<{
  duty: DutyLabelDuty;
  /**
   * The person this duty is assigned to. When provided, the duty name is inflected
   * to match them instead of showing the animated gender-flip.
   */
  holder?: DutyLabelHolder | null;
  /** Per-assignment override: keep the stored duty name uninflected. */
  useOriginalDutyName?: boolean;
}>();

</script>
