<template>
  <InstitutionName
    v-if="field === 'title' && hit.collection === 'institutions' && hit.inactiveInstitution"
    :name="hit.title"
    archived
    native-title
  >
    <SearchMatch :match="titleMatch" :title="hit.title" />
  </InstitutionName>
  <SearchMatch v-else-if="field === 'title'" :match="titleMatch" :title="hit.title" />
  <template v-else>
    <InstitutionName
      v-if="hit.archivedInstitutionSubtitle && hit.subtitle"
      :name="hit.subtitle"
      archived
      native-title
    >
      <SearchMatch :match="contextMatch" :title="hit.subtitle" />
    </InstitutionName>
    <SearchMatch v-else :match="contextMatch" :title="hit.subtitle" />
    <template v-if="hit.meta">
      <span v-if="contextMatch || hit.subtitle" aria-hidden="true"> · </span>
      <SearchMatch :match="metaMatch" :title="hit.meta" />
    </template>
    <StatusBadge
      v-if="
        hit.inactiveInstitution &&
        hit.collection !== 'institutions' &&
        (!hit.archivedInstitutionSubtitle || !hit.subtitle)
      "
      :status="archivedStatus"
      voice="sentence"
    />
    <StatusBadge v-if="hit.statusBadge" :status="hit.statusBadge" />
  </template>
</template>

<script setup lang="ts">
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { StatusBadge } from '@/Components/Patterns';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import SearchMatch from '@/Components/ui/SearchMatch.vue';
import { archivedStatus } from '@/Constants/statusIcons';
import { useSearchHitMatches } from '@/Search/admin/Composables/useSearchHitMatches';

const props = defineProps<{
  hit: NormalizedSearchHit;
  field: 'title' | 'description';
}>();

const { titleMatch, metaMatch, contextMatch } = useSearchHitMatches(() => props.hit);
</script>
