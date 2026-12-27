<template>
  <!-- In season only: the decorations can be switched off here as well as in the account menu. -->
  <OverviewSection v-if="season" :title="$t('season.settings_title')" data-section="season">
    <div :class="PANEL_CLASS">
      <FormToggleRow
        v-model="decorations"
        :label="$t('season.decorations')"
        :hint="$t('season.decorations_description')"
      />
    </div>
  </OverviewSection>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FormToggleRow from '@/Components/Patterns/FormToggleRow.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import { useSeason } from './useSeason';

const { season } = useSeason();
const { seasonalDecorations, setSeasonalDecorations } = useUIPreferences();

const decorations = computed({
  get: () => seasonalDecorations.value,
  set: setSeasonalDecorations,
});
</script>
