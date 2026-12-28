<template>
  <CollectionRow
    :actions="actions ?? notificationRowActions(notification)"
    :class="[ROW_PADDING_CLASS, !notification.read_at && 'bg-(--inset)']"
    data-slot="notification-row"
    @navigate="markRead"
    @select="
      (key) =>
        key === 'read' ? emit('markAsRead', notification.id) : emit('delete', notification.id)
    "
  >
    <template #lead>
      <EntityTypeMark v-if="modelType" :type="modelType" size="lg" icon-only class="mt-0.5" />
      <span
        v-else
        class="mt-0.5 inline-flex size-10 shrink-0 items-center justify-center rounded-xs"
        :style="familyStyle(getNotificationFamily(notification))"
        aria-hidden="true"
      >
        <component :is="icon" class="size-5" />
      </span>
    </template>

    <div class="space-y-1">
      <p class="flex min-h-5 flex-wrap items-center gap-x-2 text-xs text-muted-foreground">
        <span
          v-if="!notification.read_at"
          class="size-1.5 shrink-0 rounded-sm bg-brand-fill"
          aria-hidden="true"
        />
        <span class="text-2xs font-semibold tracking-wide text-brand uppercase">{{
          categoryTag
        }}</span>
        <time :datetime="notification.created_at">{{ formattedTime }}</time>
      </p>

      <div class="flex items-center gap-2">
        <img
          v-if="notification.data.subject?.image"
          :src="notification.data.subject.image"
          :alt="notification.data.subject.name"
          class="size-5 shrink-0 object-cover"
        />
        <h2
          class="line-clamp-2 text-sm leading-snug text-pretty"
          :class="
            notification.read_at
              ? 'font-medium text-muted-foreground'
              : 'font-semibold text-foreground'
          "
        >
          <NotificationLink
            v-if="url"
            :href="url"
            class="transition-colors hover:text-brand"
            @click="markRead"
          >
            {{ title }}
          </NotificationLink>
          <span v-else>{{ title }}</span>
        </h2>
      </div>

      <p v-if="message" class="line-clamp-2 text-sm text-muted-foreground">
        {{ message }}
      </p>

      <p
        v-if="excerpt"
        class="line-clamp-3 border-l-2 border-border pl-2 text-sm text-muted-foreground"
        data-slot="notification-excerpt"
      >
        {{ excerpt }}
      </p>

      <ContextFacts v-if="context.length" class="mt-2" data-slot="notification-context">
        <ContextFact
          v-for="row in context"
          :key="row.label"
          :label="row.label"
          :value="row.value"
        />
      </ContextFacts>
    </div>
  </CollectionRow>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import NotificationLink from '@/Components/Notifications/NotificationLink.vue';
import { ContextFact, ContextFacts } from '@/Components/Patterns';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { markNotificationRead } from '@/Composables/markNotificationRead';
import {
  getNotificationIcon,
  getNotificationFamily,
  getNotificationModelType,
  getNotificationTitle,
  getNotificationMessage,
  getNotificationUrl,
  getNotificationContext,
  getNotificationCategoryTag,
  formatNotificationTime,
  type Notification,
} from '@/Composables/useNotificationFormatting';
import { familyStyle } from '@/Constants/entityTypes';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import { notificationRowActions } from './notificationRowActions';

const props = defineProps<{
  notification: Notification;
  actions?: AdminRecordAction[];
}>();

const emit = defineEmits<{
  (event: 'markAsRead', id: string): void;
  (event: 'delete', id: string): void;
}>();

const modelType = computed(() => getNotificationModelType(props.notification));
const icon = computed(() => getNotificationIcon(props.notification));
const categoryTag = computed(() => getNotificationCategoryTag(props.notification));
const title = computed(() => getNotificationTitle(props.notification));
const message = computed(() => getNotificationMessage(props.notification));
const excerpt = computed(() => props.notification.data.excerpt);
const url = computed(() => getNotificationUrl(props.notification));
const context = computed(() => getNotificationContext(props.notification));
const formattedTime = computed(() => formatNotificationTime(props.notification));

const markRead = () => {
  if (!props.notification.read_at) {
    markNotificationRead(props.notification.id);
  }
};
</script>
