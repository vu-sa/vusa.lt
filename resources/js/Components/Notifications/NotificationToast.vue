<template>
  <div class="flex w-full min-w-[280px] items-start gap-2.5">
    <!-- Icon -->
    <div
      class="flex size-8 shrink-0 items-center justify-center rounded-md border border-border"
      :style="familyStyle(family)"
    >
      <component :is="IconComponent" class="size-4" />
    </div>

    <!-- Content -->
    <div class="min-w-0 flex-1 py-0.5">
      <p class="truncate text-xs font-semibold text-foreground">
        {{ title }}
      </p>
      <p class="mt-0.5 line-clamp-2 text-xs text-muted-foreground">
        {{ message }}
      </p>
    </div>

    <!-- View action -->
    <NotificationLink
      v-if="url"
      :href="url"
      :aria-label="$t('common.view')"
      class="inline-flex size-7 shrink-0 items-center justify-center rounded-md border border-border text-muted-foreground transition-colors hover:border-brand hover:text-foreground"
    >
      <ArrowRight class="size-3.5" />
    </NotificationLink>
  </div>
</template>

<script setup lang="ts">
import { ArrowRight, Bell } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import {
  getNotificationIcon,
  getNotificationFamily,
  getNotificationTitle,
  getNotificationMessage,
  getNotificationUrl,
  type Notification,
} from '@/Composables/useNotificationFormatting';
import { familyStyle } from '@/Constants/entityTypes';

import NotificationLink from './NotificationLink.vue';

const props = defineProps<{
  notification?: Notification;
}>();

const hasValidNotification = computed(() => {
  return (
    props.notification && props.notification.data && typeof props.notification.data === 'object'
  );
});

const family = computed(() =>
  hasValidNotification.value ? getNotificationFamily(props.notification!) : undefined,
);

const IconComponent = computed(() => {
  if (!hasValidNotification.value) {
    return Bell;
  }
  return getNotificationIcon(props.notification!);
});

const title = computed(() => {
  if (!hasValidNotification.value) {
    return $t('notifications.toast_fallback_title');
  }
  return getNotificationTitle(props.notification!);
});

const message = computed(() => {
  if (!hasValidNotification.value) {
    return '';
  }
  return getNotificationMessage(props.notification!);
});

const url = computed(() => {
  if (!hasValidNotification.value) {
    return null;
  }
  return getNotificationUrl(props.notification!);
});
</script>
