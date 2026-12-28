<template>
  <CollectionPage
    :row-actions="notificationRowActions"
    :source
    collection="notifications"
    :eyebrow
    :title="$t('Pranešimai')"
    default-view="rows"
    :available-views="['rows']"
    :item-key="(item) => item.id"
    :quick-filters
    @row-navigate="markUnreadRowAsRead"
    @row-action="
      (item, key) => (key === 'read' ? handleMarkAsRead(item.id) : handleDelete(item.id))
    "
    @quick-filter="toggleUnread"
  >
    <template #actions>
      <Button as-child variant="outline" voice="sentence">
        <Link :href="route('profile.notifications')">
          <Settings aria-hidden="true" />
          {{ $t('shell.account.notifications') }}
        </Link>
      </Button>

      <DropdownMenu v-if="notifications.length > 0">
        <DropdownMenuTrigger as-child>
          <Button variant="outline" voice="sentence">
            <MoreHorizontal aria-hidden="true" />
            {{ $t('common.actions') }}
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
          <DropdownMenuItem v-if="unreadCount > 0" @click="handleMarkAllAsRead">
            {{ $t('notifications.index.mark_all_read') }}
          </DropdownMenuItem>
          <DropdownMenuItem v-if="readCount > 0" @click="handleDeleteRead">
            {{ $t('notifications.index.delete_read') }}
          </DropdownMenuItem>
          <DropdownMenuItem variant="destructive" @click="handleDeleteAll">
            {{ $t('notifications.index.delete_all') }}
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </template>
    <template #row="{ item, actions }">
      <NotificationCard
        :notification="item"
        :actions
        @mark-as-read="handleMarkAsRead"
        @delete="handleDelete"
      />
    </template>
    <template #empty>
      <EmptyState
        :title="
          unreadOnly
            ? $t('notifications.index.empty_unread_title')
            : $t('notifications.index.empty_all_title')
        "
        :description="
          unreadOnly
            ? $t('notifications.index.empty_unread_body')
            : $t('notifications.index.empty_all_body')
        "
      />
    </template>
  </CollectionPage>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { MoreHorizontal, Settings } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, toRef } from 'vue';

import { quickFilterLabel } from '@/Components/Collection/quickFilterLabel';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { markNotificationRead } from '@/Composables/markNotificationRead';
import { useLocalCollectionSource } from '@/Composables/useCollectionSource';
import type { Notification } from '@/Composables/useNotificationFormatting';
import { useToasts } from '@/Composables/useToasts';
import NotificationCard from '@/Features/Admin/Notifications/NotificationCard.vue';
import { notificationRowActions } from '@/Features/Admin/Notifications/notificationRowActions';

const props = defineProps<{ notifications: Notification[] }>();

const eyebrow = computed(() => $t('shell.workspaces.pradzia.title'));

const toasts = useToasts();
const source = useLocalCollectionSource<Notification>({
  items: toRef(props, 'notifications'),
  searchText: (item) => [item.data.title, item.data.body, item.data.message],
  defaultSort: 'created_at:desc',
  sortOptions: () => [
    { value: 'created_at:desc', label: $t('Naujausi'), by: (item) => item.created_at },
  ],
  facets: [
    {
      field: 'read',
      label: $t('Būsena'),
      get: (item) => (item.read_at ? 'read' : 'unread'),
      valueLabel: (value) =>
        value === 'unread' ? $t('notifications.index.filter_unread') : $t('Visi'),
    },
  ],
});

const unreadCount = computed(() => props.notifications.filter((item) => !item.read_at).length);
const readCount = computed(() => props.notifications.filter((item) => item.read_at).length);
const unreadOnly = computed(
  () =>
    source.filters.value.read === 'unread' ||
    (Array.isArray(source.filters.value.read) && source.filters.value.read.includes('unread')),
);

const quickFilters = computed(() => [
  {
    id: 'unread',
    label: quickFilterLabel($t('notifications.index.filter_unread'), unreadCount.value),
    active: unreadOnly.value,
  },
  { id: 'all', label: $t('Visi'), active: !unreadOnly.value },
]);

function toggleUnread(id: string): void {
  source.setFilter('read', id === 'unread' ? ['unread'] : undefined);
}

const handleMarkAsRead = (id: string) => {
  router.post(
    route('notifications.markAsRead', id),
    {},
    {
      preserveScroll: true,
      only: ['notifications'],
    },
  );
};

const handleDelete = (id: string) => {
  router.delete(route('notifications.destroy', id), {
    preserveScroll: true,
    only: ['notifications'],
    onSuccess: () => {
      toasts.success($t('notifications.index.deleted'));
    },
  });
};

const handleMarkAllAsRead = () => {
  router.post(
    route('notifications.mark-as-read.all'),
    {},
    {
      preserveScroll: true,
      only: ['notifications'],
      onSuccess: () => {
        toasts.success($t('notifications.index.all_marked_read'));
      },
    },
  );
};

const handleDeleteRead = () => {
  router.delete(route('notifications.destroy-all'), {
    preserveScroll: true,
    only: ['notifications'],
    data: { read_only: true },
    onSuccess: () => {
      toasts.success($t('notifications.index.read_deleted'));
    },
  });
};

const handleDeleteAll = () => {
  router.delete(route('notifications.destroy-all'), {
    preserveScroll: true,
    only: ['notifications'],
    onSuccess: () => {
      toasts.success($t('notifications.index.all_deleted'));
    },
  });
};

function markUnreadRowAsRead(item: Notification): void {
  if (!item.read_at) {
    markNotificationRead(item.id);
  }
}
</script>
