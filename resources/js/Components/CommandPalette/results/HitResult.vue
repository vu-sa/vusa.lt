<template>
  <PaletteRow :value="hit.id" @select="visit(hit.href)">
    <SearchHitRow :hit trailing="none" show-type />
    <template v-if="hit.viewHref || hit.editHref" #trailing>
      <button
        v-if="hit.viewHref"
        type="button"
        :class="buttonClasses"
        :title="$t('common.view')"
        :aria-label="$t('common.view')"
        @click.stop="visit(hit.viewHref)"
      >
        <Eye class="size-4" />
      </button>
      <button
        v-if="hit.editHref"
        type="button"
        :class="buttonClasses"
        :title="$t('common.edit')"
        :aria-label="$t('common.edit')"
        @click.stop="visit(hit.editHref)"
      >
        <Pencil class="size-4" />
      </button>
    </template>
  </PaletteRow>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { Eye, Pencil } from '@lucide/vue';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import SearchHitRow from '@/Components/Search/SearchHitRow.vue';

import PaletteRow from './PaletteRow.vue';

defineProps<{ hit: NormalizedSearchHit }>();

const emit = defineEmits<{ visit: [href: string] }>();

const visit = (href?: string) => {
  if (href) emit('visit', href);
};

const buttonClasses = [
  'flex size-9 items-center justify-center text-muted-foreground transition-colors',
  'hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring',
  'pointer-coarse:size-11 md:opacity-0 md:group-hover:opacity-100 md:group-focus-within:opacity-100',
];
</script>
