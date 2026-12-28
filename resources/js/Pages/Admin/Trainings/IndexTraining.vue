<template>
  <OverviewPage :title="$t('shell.sections.mokymai')">
    <template v-if="creating" #actions>
      <Button type="button" data-testid="create-training" @click="sheetOpen = true">
        <Plus class="size-4" aria-hidden="true" />{{ $t('shell.actions.new_training.title') }}
      </Button>
    </template>

    <div class="max-w-3xl space-y-8">
      <SearchField
        v-if="trainings.length > SEARCH_FROM"
        v-model="query"
        :placeholder="$t('trainings.search')"
      />

      <section
        v-for="group in years"
        :key="group.year"
        :aria-labelledby="`trainings-${group.year}`"
        :data-year="group.year"
      >
        <h2
          :id="`trainings-${group.year}`"
          class="text-xl font-semibold text-foreground tabular-nums"
        >
          {{ group.year }}
        </h2>
        <CollectionRowList
          class="mt-3"
          :items="group.trainings"
          frame="panel"
          :item-key="(training: TrainingRow) => training.id"
        >
          <template #default="{ item: training }">
            <Link
              :href="route('trainings.show', training.id)"
              :class="[ROW_LINK_CLASS, 'items-center!']"
              data-slot="training-row"
            >
              <DateBadge :date="training.date" />
              <span class="min-w-0 flex-1">
                <span class="block font-semibold text-foreground">{{ training.title }}</span>
                <span v-if="training.tenant" class="block text-sm text-muted-foreground">{{
                  training.tenant
                }}</span>
              </span>
              <span
                class="flex shrink-0 items-center gap-3 text-sm text-muted-foreground tabular-nums"
              >
                <span v-if="training.filesCount" class="inline-flex items-center gap-1"
                  ><FileText class="size-4" role="img" :aria-label="$t('Failai')" />{{
                    training.filesCount
                  }}</span
                >
                <span v-if="training.linksCount" class="inline-flex items-center gap-1"
                  ><LinkIcon class="size-4" role="img" :aria-label="$t('trainings.links')" />{{
                    training.linksCount
                  }}</span
                >
              </span>
            </Link>
          </template>
        </CollectionRowList>
      </section>

      <EmptyState
        v-if="!years.length"
        heading-tag="h2"
        :icon="GraduationCap"
        :title="entityText(query ? 'not_found' : 'empty', 'training')"
      />
    </div>

    <TrainingSheet v-if="creating" v-model:open="sheetOpen" :scope="creating" />
  </OverviewPage>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { FileText, GraduationCap, Link as LinkIcon, Plus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import { DateBadge, EmptyState } from '@/Components/Patterns';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { useCreateSheetLink } from '@/Composables/useCreateSheetLink';
import TrainingSheet from '@/Features/Admin/Trainings/TrainingSheet.vue';
import { groupTrainingsByYear } from '@/Features/Admin/Trainings/trainingYears';
import type { TrainingRow, TrainingScope } from '@/Types/learning';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  trainings: TrainingRow[];
  /** Null when the reader may not add trainings. */
  creating: TrainingScope | null;
}>();

/** A shorter list is read at a glance. */
const SEARCH_FROM = 8;
const query = ref('');
const sheetOpen = useCreateSheetLink(props.creating !== null);
const years = computed(() => groupTrainingsByYear(props.trainings, query.value));
</script>
