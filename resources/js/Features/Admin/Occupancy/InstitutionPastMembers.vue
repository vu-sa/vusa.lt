<template>
  <OverviewSection
    v-if="duties.length"
    variant="home"
    content-ruled
    :title="$t('Buvę nariai')"
    :icon="History"
    :count="memberCount"
    data-testid="institution-past-members"
  >
    <template #actions>
      <SectionHeaderAction
        tone="muted"
        :icon="expanded ? ChevronUp : ChevronDown"
        :label="
          expanded ? $t('dutiables.timeline.collapse_all') : $t('dutiables.timeline.expand_all')
        "
        :aria-expanded="expanded"
        @click="expanded = !expanded"
      />
    </template>

    <div v-if="expanded" class="space-y-6">
      <section v-for="duty in duties" :key="duty.id" class="space-y-2">
        <h3 class="text-sm font-semibold">
          <Link :href="route('duties.show', duty.id)" class="break-words hover:underline">
            {{ duty.name }}
          </Link>
        </h3>
        <CollectionRowList
          :items="duty.terms"
          frame="panel"
          :item-key="(term: PastMemberTerm) => term.pivot.id"
          :row-hover="() => false"
          :row-muted="() => true"
        >
          <template #default="{ item: term }">
            <MemberTermRow
              :user="term"
              :can-manage="false"
              :duty-name="term.duty_name"
              hide-contacts
            />
          </template>
        </CollectionRowList>
      </section>
    </div>
  </OverviewSection>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronUp, History } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { OverviewSection, SectionHeaderAction } from '@/Components/Patterns';
import type { InstitutionPastDuty, PastMemberTerm } from '@/Types/InstitutionPage';

import MemberTermRow from './MemberTermRow.vue';

/** Everyone whose term here is over, by duty. */
const props = defineProps<{
  duties: InstitutionPastDuty[];
  /** Open from the start, for an institution nobody serves in any more. */
  open?: boolean;
}>();

const expanded = ref(props.open);
const memberCount = computed(
  () => new Set(props.duties.flatMap((duty) => duty.terms.map((term) => term.id))).size,
);
</script>
