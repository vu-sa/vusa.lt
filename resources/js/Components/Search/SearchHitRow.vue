<template>
  <div
    class="flex w-full min-w-0 items-center gap-3"
    data-slot="search-hit-row"
    :data-collection="hit.collection"
  >
    <div
      v-if="hit.imageUrl && !hit.isRecent"
      class="size-10 shrink-0 overflow-hidden rounded-md border border-border bg-muted"
    >
      <img :src="hit.imageUrl" :alt="hit.title" class="size-full object-cover" />
    </div>
    <div
      v-else-if="hit.isRecent"
      class="flex size-10 shrink-0 items-center justify-center bg-secondary text-muted-foreground"
    >
      <Clock class="size-5" aria-hidden="true" />
    </div>
    <EntityTypeMark
      v-else
      :type="adminSearchCollections[hit.collection].entityType"
      size="lg"
      icon-only
    />

    <div class="min-w-0 flex-1">
      <div class="flex min-w-0 items-center gap-2">
        <span class="min-w-0 flex-1 truncate text-sm font-bold">
          <InflectedDutyName
            v-if="hit.collection === 'duties'"
            :name="hit.title"
            :matches="matches._searchTitleMatches"
          />
          <InstitutionName
            v-else-if="hit.collection === 'institutions' && hit.inactiveInstitution"
            :name="hit.title"
            archived
            native-title
            class="[&_[data-slot=institution-name-text]]:truncate"
          >
            <SearchMatch :match="titleMatch" :title="hit.title" />
          </InstitutionName>
          <SearchMatch v-else :match="titleMatch" :title="hit.title" />
        </span>

        <span
          v-if="hit.aside"
          class="shrink-0 text-xs text-muted-foreground tabular-nums"
          data-slot="search-hit-aside"
          >{{ hit.aside }}</span
        >

        <Badge
          v-if="hit.isRecent"
          variant="outline"
          class="shrink-0"
          :title="$t('Neseniai žiūrėtas')"
        >
          <Clock class="size-3.5" aria-hidden="true" />
          {{ $t('Neseniai') }}
        </Badge>

        <Badge
          v-if="hit.isRelated"
          variant="outline"
          class="shrink-0"
          :title="$t('Iš susijusios institucijos')"
        >
          <LinkIcon class="size-3.5" aria-hidden="true" />
          {{ $t('Susiję') }}
        </Badge>

        <Badge v-if="hit.contextBadge" variant="outline" class="shrink-0">
          {{ hit.contextBadge }}
        </Badge>

        <StatusBadge v-if="showArchiveStatus" :status="archivedStatus" voice="sentence" />

        <StatusBadge v-if="hit.statusBadge" :status="hit.statusBadge" class="shrink-0" />
      </div>
      <!-- One context line: the match explains the row in place of its subtitle, never as an extra line. -->
      <div class="mt-0.5 flex min-w-0 items-center gap-1.5 text-xs text-muted-foreground">
        <span
          v-if="showType && typeLabel"
          class="shrink-0 font-medium text-foreground/80"
          data-slot="search-hit-type"
          >{{ typeLabel }}</span
        >
        <span
          v-if="showType && typeLabel && (contextMatch || hit.subtitle || hit.meta)"
          class="shrink-0 text-muted-foreground/40"
          aria-hidden="true"
          >·</span
        >
        <span v-if="contextMatch || hit.subtitle" class="min-w-0 truncate">
          <InstitutionName
            v-if="hit.archivedInstitutionSubtitle && hit.subtitle"
            :name="hit.subtitle"
            archived
            native-title
            class="[&_[data-slot=institution-name-text]]:truncate"
          >
            <SearchMatch :match="contextMatch" :title="hit.subtitle" />
          </InstitutionName>
          <SearchMatch v-else :match="contextMatch" :title="hit.subtitle" />
        </span>
        <span
          v-if="(contextMatch || hit.subtitle) && hit.meta"
          class="shrink-0 text-muted-foreground/40"
          aria-hidden="true"
          >·</span
        >
        <!-- Long member lists must not push the context outside the row. -->
        <span v-if="hit.meta" class="max-w-[55%] min-w-0 shrink-0 truncate tabular-nums">
          <SearchMatch :match="metaMatch" :title="hit.meta" />
        </span>
      </div>
    </div>

    <ChevronRight
      v-if="trailing === 'chevron'"
      :class="[
        'size-4 shrink-0 transition-opacity',
        selected
          ? 'text-brand opacity-100'
          : 'text-muted-foreground/50 opacity-0 group-hover:opacity-100',
      ]"
    />
  </div>
</template>

<script setup lang="ts">
import { ChevronRight, Link as LinkIcon, Clock } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import { StatusBadge } from '@/Components/Patterns';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import {
  adminSearchCollections,
  type NormalizedSearchHit,
} from '@/Components/Search/adminSearchCollections';
import { Badge } from '@/Components/ui/badge';
import SearchMatch from '@/Components/ui/SearchMatch.vue';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { archivedStatus } from '@/Constants/statusIcons';
import { useSearchHitMatches } from '@/Search/admin/Composables/useSearchHitMatches';

const props = withDefaults(
  defineProps<{
    hit: NormalizedSearchHit;
    selected?: boolean;
    trailing?: 'chevron' | 'none';
    /** Names the record type on the context line, for lists that mix collections. */
    showType?: boolean;
  }>(),
  {
    trailing: 'chevron',
  },
);

const { matches, titleMatch, metaMatch, contextMatch } = useSearchHitMatches(() => props.hit);
const showArchiveStatus = computed(
  () =>
    props.hit.inactiveInstitution &&
    props.hit.collection !== 'institutions' &&
    (!props.hit.archivedInstitutionSubtitle || !props.hit.subtitle),
);
const typeLabel = computed(() => {
  const { entityType, labels } = adminSearchCollections[props.hit.collection];
  const label = labels?.one ?? getEntityTypeDefinition(entityType)?.label;
  return label ? $t(label) : undefined;
});
</script>
