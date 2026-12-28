<template>
  <ActionWindowScreen
    :title="$t('action_window.institution.title')"
    :subtitle="
      draft.calendarEvent
        ? $t('action_window.institution.subtitle_internal')
        : $t('action_window.institution.subtitle')
    "
  >
    <div v-if="showSearch" class="pb-3">
      <SearchField v-model="query" :placeholder="$t('action_window.institution.search')" />
    </div>

    <div v-if="isLoading" class="flex flex-col gap-2">
      <Skeleton v-for="n in 3" :key="n" class="h-16 w-full" />
    </div>

    <EmptyState
      v-else-if="visible.length === 0 && !canSearchAll"
      plain
      :title="emptyTitle"
      :description="emptyDescription"
    >
      <template #icon>
        <Landmark class="size-10 text-muted-foreground" />
      </template>
    </EmptyState>

    <ActionChoiceList v-else>
      <ActionChoiceButton
        v-for="institution in visible"
        :key="institution.id"
        :title="institution.name"
        :icon="statusStyle(institution).icon"
        :tone="statusStyle(institution).tone"
        indicator="check"
        :selected="draft.institution?.id === institution.id"
        @click="pick(institution)"
      >
        <template #title>
          <InstitutionName
            :name="institution.name"
            :archived="institution.is_active === false"
            native-title
          />
        </template>
        <template #description>
          {{ contextLine(institution) }}
        </template>
      </ActionChoiceButton>

      <!-- Coordinators file meetings for bodies they hold no duty in, and those never
           appear in the list above. Offered only when they may actually create one. -->
      <ActionChoiceButton
        v-if="canSearchAll"
        :title="$t('action_window.institution.other')"
        :description="$t('action_window.institution.other_description')"
        :icon="SearchIcon"
        @click="openSearch"
      />
    </ActionChoiceList>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { Landmark, Search as SearchIcon } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted } from 'vue';

import {
  describeInstitutionActivity,
  describeUntrackedInstitutionActivity,
} from '@/Components/Institutions/institutionActivity';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { EmptyState } from '@/Components/Patterns';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Skeleton } from '@/Components/ui/skeleton';
import { useActionWindow, useScreenState } from '@/Composables/useActionWindow';
import {
  useActionWindowData,
  type ActionWindowInstitution,
} from '@/Composables/useActionWindowData';

import ActionChoiceButton from '../ActionChoiceButton.vue';
import ActionChoiceList from '../ActionChoiceList.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';
import { institutionStatusStyle } from '../institutionStatusStyle';
import { useWindowDates } from '../useWindowDates';

/** Above this many institutions, scanning beats scrolling. */
const SEARCH_THRESHOLD = 8;

const { current, draft, advance, goTo, setInstitution } = useActionWindow();
const {
  institutions: ownInstitutions,
  institutionSearch,
  isLoading,
  error,
  load,
} = useActionWindowData();
const dates = useWindowDates();

const query = useScreenState('query', () => '');

// A meeting created from a calendar event is announced by it, and only VU SA's own bodies are.
const institutions = computed(() =>
  draft.calendarEvent
    ? ownInstitutions.value.filter((institution) => institution.is_internal)
    : ownInstitutions.value,
);

onMounted(load);

const showSearch = computed(() => institutions.value.length > SEARCH_THRESHOLD);

// Check-ins are always about a body the caller serves in, so the wider search belongs
// to the meeting flow alone.
const canSearchAll = computed(
  () => current.value.id === 'meeting.institution' && institutionSearch.value.enabled,
);

const visible = computed(() => {
  const needle = query.value.trim().toLowerCase();
  if (!needle) {
    return institutions.value;
  }
  return institutions.value.filter((institution) =>
    institution.name.toLowerCase().includes(needle),
  );
});

const emptyTitle = computed(() =>
  error.value ? $t('action_window.common.error') : $t('action_window.institution.empty'),
);
const emptyDescription = computed(() =>
  error.value || institutions.value.length === 0 ? '' : $t('action_window.institution.search'),
);

const statusStyle = (institution: ActionWindowInstitution) =>
  institution.tracks_periodicity === false
    ? institutionStatusStyle(undefined)
    : institutionStatusStyle(institution.activity_status.status);

const contextLine = (institution: ActionWindowInstitution): string =>
  institution.tracks_periodicity === false
    ? describeUntrackedInstitutionActivity(institution.activity_status, dates)
    : describeInstitutionActivity(institution.activity_status, dates);

/**
 * Carries the return frame, so changing the institution from the review still lands
 * back on the review rather than walking the rest of the flow again.
 */
const openSearch = () => {
  goTo('meeting.institution.search', { returnTo: current.value.params?.returnTo });
};

/**
 * Pushed, not replaced: picking the wrong body is an easy mis-tap, and keeping the
 * frame is also what tells the progress dots this run has an institution step.
 */
const pick = (institution: ActionWindowInstitution) => {
  setInstitution({
    id: institution.id,
    name: institution.name,
    isInternal: institution.is_internal,
  });
  advance(current.value.id === 'checkin.institution' ? 'checkin.until' : 'meeting.type');
};
</script>
