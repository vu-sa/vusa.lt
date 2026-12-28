<template>
  <OverviewPage class="gap-10! lg:gap-12!" :title="$t('learning.pages.path')">
    <LearningSetupChecklist v-if="path.setup.length" :steps="path.setup" />
    <LearningPathView :path :coordinators />
    <LearningReadingList
      v-if="reading.items.length || reading.selfLearned.length"
      :items="reading.items"
      :self-learned="reading.selfLearned"
    />
  </OverviewPage>
</template>

<script setup lang="ts">
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import LearningPathView from '@/Features/Admin/Learning/LearningPathView.vue';
import LearningReadingList from '@/Features/Admin/Learning/LearningReadingList.vue';
import LearningSetupChecklist from '@/Features/Admin/Learning/LearningSetupChecklist.vue';
import type { LearningCoordinator, LearningPathData, LearningReadingData } from '@/Types/learning';

defineProps<{
  path: LearningPathData;
  reading: LearningReadingData;
  coordinators: LearningCoordinator[];
}>();
</script>
