<template>
  <!-- Development warning for missing breadcrumb state -->
  <div
    v-if="isDevelopment && isInFallbackMode"
    data-testid="fallback-warning"
    class="inline-flex items-center gap-2 border border-brand bg-brand/10 !px-3 !py-1.5 text-xs text-brand"
  >
    ⚠️ Breadcrumbs in fallback mode - check console
  </div>

  <nav
    v-else-if="items.length > 0"
    :aria-label="$t('Naršymo kelias')"
    class="max-w-full"
    data-slot="public-breadcrumbs"
  >
    <!-- The trail would otherwise lead Google's snippet ("Pradinis / … / …"). -->
    <div data-nosnippet>
      <ol class="flex flex-wrap items-center gap-2 text-xs font-medium text-muted-foreground">
        <template v-for="(item, index) in items" :key="index">
          <!-- Ellipsis for the items hidden after the first one -->
          <li
            v-if="index === 1 && (mobileOverflow || desktopOverflow)"
            data-testid="breadcrumb-ellipsis"
            aria-hidden="true"
            :class="[
              'inline-flex items-center gap-2',
              visibilityClass(mobileOverflow, desktopOverflow),
            ]"
          >
            <span class="shrink-0 opacity-60">/</span>
            <span class="shrink-0 px-0.5 text-muted-foreground/60">…</span>
          </li>

          <li
            v-if="isVisibleOnMobile(index) || isVisibleOnDesktop(index)"
            :class="[
              'inline-flex min-w-0 items-center gap-2',
              visibilityClass(isVisibleOnMobile(index), isVisibleOnDesktop(index)),
            ]"
          >
            <span v-if="index > 0" class="shrink-0 opacity-60" aria-hidden="true">/</span>

            <SmartLink
              v-if="item.href && index < items.length - 1"
              :href="item.href"
              :prefetch="item.prefetch ?? true"
              class="inline-flex flex-shrink-0 items-center gap-1.5 transition-colors hover:text-brand"
            >
              <span class="max-w-24 truncate sm:max-w-40">{{ $t(item.label) }}</span>
            </SmartLink>

            <!-- Current page (last item, no link) -->
            <span
              v-else
              class="inline-flex min-w-0 items-center gap-1.5 text-foreground"
              aria-current="page"
            >
              <span class="max-w-28 truncate sm:max-w-48">{{ $t(item.label) }}</span>
            </span>
          </li>
        </template>
      </ol>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import SmartLink from '@/Components/Public/SmartLink.vue';
import { useBreadcrumbs } from '@/Composables/useBreadcrumbsUnified';

withDefaults(
  defineProps<{
    /** Kept for backwards compatibility across existing pages. */
    variant?: 'inline';
  }>(),
  {
    variant: 'inline',
  },
);

// Get breadcrumbs from unified state with graceful fallback
const breadcrumbState = useBreadcrumbs();
const { breadcrumbs } = breadcrumbState;

// Check if we're in fallback mode
const isInFallbackMode = computed(() => '__isFallback' in breadcrumbState);

// Development mode detection
const isDevelopment = computed(() => import.meta.env.DEV);

// Shortened with CSS rather than a JS breakpoint, so server and client render the same markup.
// Phones keep home and the parent; the current page is already the heading below.
const maxDesktopItems = 5;

const items = computed(() => breadcrumbs.value);

const mobileOverflow = computed(() => items.value.length > 3);
const desktopOverflow = computed(() => items.value.length > maxDesktopItems);

function isVisibleOnMobile(index: number) {
  return index === 0 || (items.value.length > 2 && index === items.value.length - 2);
}

function isVisibleOnDesktop(index: number) {
  return index === 0 || index >= items.value.length - (maxDesktopItems - 1);
}

function visibilityClass(onMobile: boolean, onDesktop: boolean) {
  if (onMobile && onDesktop) return '';
  if (onMobile) return 'sm:hidden';
  if (onDesktop) return 'max-sm:hidden';
  return 'hidden';
}
</script>
