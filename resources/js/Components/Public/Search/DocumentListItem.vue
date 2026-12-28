<template>
  <!-- The title is a stretched link; the actions sit beside it, since a button inside a link is invalid. -->
  <li class="group relative flex items-start gap-3 py-4 sm:gap-4 sm:py-5">
    <Icon
      :icon="getDocumentIcon()"
      class="mt-0.5 size-5 shrink-0 text-muted-foreground"
      aria-hidden="true"
    />

    <div class="min-w-0 flex-1">
      <h3
        class="text-base leading-snug font-bold text-pretty break-words text-foreground transition-colors group-hover:text-brand sm:text-lg"
      >
        <a
          :href="safeHref(documentUrl)"
          target="_blank"
          rel="noopener noreferrer"
          :class="[
            'outline-none after:absolute after:-inset-x-3 after:inset-y-0 after:transition-colors group-hover:after:bg-foreground/[0.05] sm:after:-inset-x-4',
            'focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-ring',
          ]"
          @click="trackDocumentClick"
        >
          <SearchMatch v-if="titleMatch" :match="titleMatch" /><template v-else>{{
            document.title
          }}</template>
        </a>
      </h3>

      <DocumentMeta :document class="mt-1" />

      <div v-if="isUnresolvedShortcut" class="mt-2 flex items-start gap-1.5 text-xs text-brand">
        <IFluentWarning20Regular class="mt-0.5 size-3.5 shrink-0" />
        <span>{{ $t('search.document_link_unresolved') }}</span>
      </div>

      <!-- Summary: a search excerpt takes its place rather than adding a line -->
      <p
        v-if="document.summary || foundInText"
        class="mt-2 line-clamp-2 text-sm leading-relaxed text-muted-foreground"
      >
        <span v-if="foundInText" class="font-medium text-foreground"
          >{{ $t('search.document_found_in_text') }}:
        </span>
        <SearchMatch :match="summaryMatch" :title="document.summary" />
      </p>
    </div>

    <TooltipProvider>
      <div class="relative z-10 -my-1.5 flex shrink-0 items-center" data-slot="document-actions">
        <Tooltip v-if="calendarEventUrl">
          <TooltipTrigger as-child>
            <Link :href="calendarEventUrl" :class="actionClass">
              <span class="sr-only">{{ $t('Peržiūrėti posėdį') }}</span>
              <IFluentCalendarLtr20Regular class="size-4" />
            </Link>
          </TooltipTrigger>
          <TooltipContent side="bottom">
            {{ $t('Peržiūrėti posėdį') }}
          </TooltipContent>
        </Tooltip>

        <Tooltip v-if="downloadUrl">
          <TooltipTrigger as-child>
            <a
              :href="safeHref(downloadUrl)"
              target="_blank"
              rel="noopener noreferrer"
              :class="actionClass"
              @click="trackDocumentClick"
            >
              <span class="sr-only">{{ $t('common.download') }}</span>
              <IFluentArrowDownload20Regular class="size-4" />
            </a>
          </TooltipTrigger>
          <TooltipContent side="bottom">
            {{ $t('common.download') }}
          </TooltipContent>
        </Tooltip>

        <Tooltip v-if="document.link_url || document.share_url">
          <TooltipTrigger as-child>
            <button
              type="button"
              :aria-label="$t('common.copy_link')"
              :class="[actionClass, 'max-sm:hidden']"
              @click="copyShareUrl"
            >
              <IFluentLink20Regular class="size-4" />
            </button>
          </TooltipTrigger>
          <TooltipContent side="bottom">
            {{ $t('common.copy_link') }}
          </TooltipContent>
        </Tooltip>
      </div>
    </TooltipProvider>
  </li>
</template>

<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentArrowDownload20Regular from '~icons/fluent/arrow-download-20-regular';
import IFluentCalendarLtr20Regular from '~icons/fluent/calendar-ltr-20-regular';
import IFluentLink20Regular from '~icons/fluent/link-20-regular';
import IFluentWarning20Regular from '~icons/fluent/warning-20-regular';

import SearchMatch from '@/Components/ui/SearchMatch.vue';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import {
  useDocumentDisplay,
  getDocumentTargetUrl,
  type DocumentDisplayItem,
} from '@/Composables/useDocumentDisplay';
import { useToasts } from '@/Composables/useToasts';
import { descriptionMatch, fileTextMatch, matchTitle } from '@/Search/core/matches';
import { safeHref } from '@/Utils/safeHref';

import DocumentMeta from './DocumentMeta.vue';

// Props
interface Props {
  document: DocumentDisplayItem;
}

const props = defineProps<Props>();
const titleMatch = computed(() =>
  matchTitle(props.document.title, props.document._searchTitleMatches),
);
const summaryMatch = computed(
  () => descriptionMatch(props.document, 'summary') ?? fileTextMatch(props.document),
);
const foundInText = computed(() => summaryMatch.value?.field === 'body');
const toasts = useToasts();

const { getDocumentIcon, isShortcut, isUnresolvedShortcut, trackDocumentClick } =
  useDocumentDisplay(props.document);

// .url shortcuts link straight to their resolved target; otherwise share_url
// goes through DocumentRedirectController which appends web=1 server-side,
// falling back to the raw anonymous_url with web=1 added client-side.
const documentUrl = computed(() => getDocumentTargetUrl(props.document));

// Download URL appends ?download=1 to the share/anonymous URL.
// A .url shortcut has nothing meaningful to download.
const downloadUrl = computed(() => {
  if (isShortcut.value) return undefined;
  const base = props.document.share_url || props.document.anonymous_url;
  if (!base) return undefined;
  const separator = base.includes('?') ? '&' : '?';
  return `${base}${separator}download=1`;
});

const calendarEventUrl = computed(() => {
  if (props.document.calendar_event_public_url) return props.document.calendar_event_public_url;
  return props.document.calendar_event_id
    ? route('calendar.event', { calendar: props.document.calendar_event_id })
    : undefined;
});

const actionClass = [
  'flex size-9 items-center justify-center text-muted-foreground transition-colors pointer-coarse:size-11',
  'hover:bg-foreground/[0.07] hover:text-brand focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
];

// Copy share URL to clipboard
const copyShareUrl = async () => {
  const url = props.document.link_url || props.document.share_url;
  if (!url) {
    return;
  }

  try {
    await navigator.clipboard.writeText(url);
    toasts.success($t('search.document_copy_link_success'));
  } catch {
    toasts.error($t('common.link_copy_failed'));
  }
};
</script>
