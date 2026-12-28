<template>
  <MemberTermsSummary
    :duties="terms"
    :current-count
    :total-count
    :loading="isFetching"
    :empty-text="entityText('none', 'user')"
    @open="load"
  >
    <template v-if="$slots.default" #default><slot /></template>
  </MemberTermsSummary>
</template>

<script setup lang="ts">
import { computed, shallowRef } from 'vue';

import MemberTermsSummary from '@/Components/Users/MemberTermsSummary.vue';
import { useApi } from '@/Composables/useApi';
import { entityText } from '@/Utils/entityText';

interface DutyMemberTerm {
  id: string;
  name: string;
  profile_photo_path: string | null;
  profile_photo_focal_point: string | null;
  start_date: string | null;
  end_date: string | null;
}

const props = defineProps<{
  dutyId: string;
  currentCount: number;
  totalCount: number;
}>();

const { data, isFetching, execute } = useApi<DutyMemberTerm[]>(
  route('api.v1.admin.duties.memberTerms', props.dutyId),
  {
    immediate: false,
    showErrorToast: false,
  },
);
const loaded = shallowRef(false);

function load(): void {
  if (!loaded.value) {
    loaded.value = true;
    void execute();
  }
}

const terms = computed(() =>
  (data.value ?? []).map((term) => ({
    label: term.name,
    user: {
      id: term.id,
      name: term.name,
      profile_photo_path: term.profile_photo_path,
      profile_photo_focal_point: term.profile_photo_focal_point,
    },
    pivot: { start_date: term.start_date, end_date: term.end_date },
  })),
);
</script>
