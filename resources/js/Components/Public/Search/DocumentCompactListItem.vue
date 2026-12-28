<template>
  <li class="group">
    <a
      :href="safeHref(documentUrl)"
      target="_blank"
      rel="noopener noreferrer"
      :title="isShortcut ? $t('search.document_link_hint') : undefined"
      :class="[
        '-mx-3 flex items-start gap-3 px-3 py-2.5 transition-colors hover:bg-foreground/[0.05] sm:-mx-4 sm:items-center sm:px-4',
        'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
      ]"
      @click="trackDocumentClick"
    >
      <Icon
        :icon="getDocumentIcon()"
        class="mt-0.5 size-4 shrink-0 text-muted-foreground sm:mt-0"
        aria-hidden="true"
      />
      <div class="min-w-0 flex-1 gap-x-6 sm:flex sm:items-center">
        <h3
          class="line-clamp-2 min-w-0 flex-1 text-sm leading-snug font-bold text-foreground transition-colors group-hover:text-brand sm:line-clamp-1"
          :title="document.title"
        >
          <SearchMatch v-if="titleMatch" :match="titleMatch" /><template v-else>{{
            document.title
          }}</template>
        </h3>
        <DocumentMeta :document class="max-sm:mt-0.5 sm:shrink-0" />
      </div>
      <IFluentWarning20Regular
        v-if="isUnresolvedShortcut"
        class="size-4 shrink-0 text-brand"
        :title="$t('search.document_link_unresolved')"
      />
    </a>
  </li>
</template>

<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentWarning20Regular from '~icons/fluent/warning-20-regular';

import SearchMatch from '@/Components/ui/SearchMatch.vue';
import {
  useDocumentDisplay,
  getDocumentTargetUrl,
  type DocumentDisplayItem,
} from '@/Composables/useDocumentDisplay';
import { matchTitle } from '@/Search/core/matches';
import { safeHref } from '@/Utils/safeHref';

import DocumentMeta from './DocumentMeta.vue';

const props = defineProps<{
  document: DocumentDisplayItem;
}>();

const titleMatch = computed(() =>
  matchTitle(props.document.title, props.document._searchTitleMatches),
);
const { getDocumentIcon, isShortcut, isUnresolvedShortcut, trackDocumentClick } =
  useDocumentDisplay(props.document);
const documentUrl = computed(() => getDocumentTargetUrl(props.document));
</script>
