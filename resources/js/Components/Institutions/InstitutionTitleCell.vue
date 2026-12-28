<template>
  <CollectionPrimaryCell
    :match="institution._searchMatch"
    :title-matches="institution._searchTitleMatches"
    :title
    :title-lines="2"
    :href
  >
    <template v-if="inactive" #default>
      <InstitutionName :name="title" archived />
    </template>
    <template v-if="$slots.sub" #sub>
      <slot name="sub" />
    </template>
  </CollectionPrimaryCell>
</template>

<script setup lang="ts">
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import type { InstitutionSearchResult } from '@/Search/core/types';

import InstitutionName from './InstitutionName.vue';

/** An institution's name in a collection; one that stopped working says so with a mark before it. */
defineProps<{
  institution: InstitutionSearchResult;
  title: string;
  href?: string;
  inactive?: boolean;
}>();
</script>
