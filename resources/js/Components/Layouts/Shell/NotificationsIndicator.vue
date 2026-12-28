<template>
  <Popover v-model:open="isOpen">
    <PopoverTrigger as-child>
      <Button
        variant="outline"
        size="icon"
        class="relative size-8 shrink-0 text-muted-foreground pointer-coarse:size-11"
        data-tour="notifications-indicator"
        :aria-label="
          unreadNotificationsCount > 0
            ? $t('shell.badges.notifications_unread', { count: String(unreadNotificationsCount) })
            : $t('Pranešimai')
        "
      >
        <Bell class="size-4" :class="{ 'animate-bell-swing': hasNewNotification }" />
        <span
          v-if="unreadNotificationsCount > 0"
          class="absolute -top-1 -right-1 flex min-h-4 min-w-4 items-center justify-center bg-brand-fill px-0.5 text-2xs font-semibold text-brand-foreground tabular-nums"
          aria-hidden="true"
        >
          {{ unreadNotificationsCount > 9 ? '9+' : unreadNotificationsCount }}
        </span>
      </Button>
    </PopoverTrigger>
    <PopoverContent
      :class="[
        'flex max-h-[min(36rem,var(--reka-popover-content-available-height))] w-80 max-w-[calc(100vw-2rem)] flex-col overflow-hidden',
        'p-0 sm:w-96',
      ]"
      align="end"
      :collision-padding="16"
      :side-offset="8"
    >
      <!-- Header -->
      <div
        class="flex shrink-0 items-center justify-between gap-3 border-b border-border px-4 py-3"
      >
        <h2 class="text-sm font-semibold text-foreground">
          {{ $t('Pranešimai') }}
        </h2>
        <div class="flex items-center gap-1.5">
          <Button
            v-if="unreadNotificationsCount > 0"
            variant="ghost"
            size="xs"
            voice="sentence"
            class="text-brand hover:text-foreground pointer-coarse:min-h-11"
            @click="markAllAsRead"
          >
            {{ $t('notifications.index.mark_all_read') }}
          </Button>
          <Button
            as-child
            variant="outline"
            size="icon-sm"
            class="size-7 text-muted-foreground"
            :title="$t('shell.account.notifications')"
            :aria-label="$t('shell.account.notifications')"
          >
            <Link :href="route('profile.notifications')" @click="isOpen = false">
              <Settings class="size-3.5" aria-hidden="true" />
            </Link>
          </Button>
        </div>
      </div>

      <!-- Notifications List -->
      <div class="max-h-96 min-h-0 flex-1 overflow-y-auto overscroll-contain">
        <div v-if="notifications.length > 0" class="divide-y divide-border/60">
          <div
            v-for="notification in notifications"
            :key="notification.id"
            :class="[
              'group relative flex items-start gap-3 transition-colors hover:bg-foreground/[0.05] sm:gap-3.5',
              ROW_PADDING_CLASS,
              !notification.read_at && 'bg-(--inset)',
            ]"
          >
            <!-- Model mark when the notification maps to a model; otherwise the same size and rounding. -->
            <EntityTypeMark
              v-if="getNotificationModelType(notification)"
              :type="getNotificationModelType(notification)!"
              size="lg"
              icon-only
              class="mt-0.5"
            />
            <span
              v-else
              class="mt-0.5 inline-flex size-10 shrink-0 items-center justify-center rounded-xs"
              :style="familyStyle(getNotificationFamily(notification))"
              aria-hidden="true"
            >
              <component :is="getNotificationIcon(notification)" class="size-5" />
            </span>

            <!-- Content Area -->
            <NotificationLink
              :href="getNotificationUrl(notification)"
              class="min-w-0 flex-1 cursor-pointer focus-visible:ring-1 focus-visible:ring-brand focus-visible:outline-hidden"
              @click="openNotification(notification)"
            >
              <!-- Eyebrow: Tag & Unread marker dot -->
              <div class="flex items-center gap-1.5">
                <span class="text-2xs font-semibold tracking-wide text-brand uppercase">
                  {{ getNotificationCategoryTag(notification) }}
                </span>
                <span
                  v-if="!notification.read_at"
                  class="size-1.5 shrink-0 rounded-sm bg-brand-fill"
                  aria-hidden="true"
                />
              </div>

              <!-- Title with avatar if present -->
              <div class="mt-0.5 flex items-center gap-1.5">
                <img
                  v-if="notification.data.subject?.image"
                  :src="notification.data.subject.image"
                  :alt="notification.data.subject.name"
                  class="size-4 shrink-0 object-cover"
                />
                <p
                  class="line-clamp-2 text-sm leading-snug text-pretty break-words"
                  :class="
                    notification.read_at
                      ? 'font-medium text-muted-foreground'
                      : 'font-semibold text-foreground'
                  "
                >
                  {{ getNotificationTitle(notification) }}
                </p>
              </div>

              <!-- Message body -->
              <p
                v-if="getNotificationMessage(notification)"
                class="mt-0.5 line-clamp-2 text-xs break-words text-muted-foreground"
              >
                {{ getNotificationMessage(notification) }}
              </p>

              <p
                v-if="notification.data.excerpt"
                class="mt-0.5 line-clamp-2 border-l-2 border-border pl-2 text-xs break-words text-muted-foreground"
                data-slot="notification-excerpt"
              >
                {{ notification.data.excerpt }}
              </p>

              <!-- Timestamp -->
              <p class="mt-1 text-xs text-muted-foreground">
                {{ formatNotificationTime(notification) }}
              </p>
            </NotificationLink>

            <div
              data-slot="notification-row-actions"
              class="flex shrink-0 items-center gap-1.5 self-start pt-0.5"
            >
              <Button
                v-if="getPrimaryAction(notification)"
                as-child
                data-slot="notification-primary-action"
                variant="outline"
                size="icon-sm"
                voice="sentence"
                class="size-7 text-muted-foreground pointer-coarse:size-11"
                :title="getPrimaryAction(notification)!.label"
                :aria-label="getPrimaryAction(notification)!.label"
              >
                <NotificationLink
                  :href="getPrimaryAction(notification)!.url"
                  @click="openNotification(notification)"
                >
                  <component
                    :is="getNotificationPrimaryActionIcon(notification)"
                    class="size-3.5"
                    aria-hidden="true"
                  />
                </NotificationLink>
              </Button>
              <Button
                v-if="!notification.read_at"
                variant="outline"
                size="icon-sm"
                class="size-7 text-muted-foreground"
                :title="$t('Pažymėti kaip skaitytą')"
                :aria-label="$t('Pažymėti kaip skaitytą')"
                @click.stop="markAsRead(notification.id)"
              >
                <Check class="size-3.5" aria-hidden="true" />
              </Button>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-else class="flex flex-col items-center justify-center p-8 text-center">
          <div
            class="mb-3 flex size-10 items-center justify-center rounded-md border border-border bg-secondary"
          >
            <Bell class="size-5 text-muted-foreground" />
          </div>
          <p class="text-sm font-semibold text-foreground">
            {{ $t('notifications.index.empty_unread_title') }}
          </p>
          <p class="mt-1 max-w-[200px] text-xs text-muted-foreground">
            {{ $t('notifications.index.empty_unread_body') }}
          </p>
        </div>
      </div>

      <Link
        :href="route('notifications.index')"
        :class="[
          'block shrink-0 border-t border-border px-4 py-3 text-center text-xs font-semibold tracking-wide uppercase',
          'text-brand transition-colors hover:bg-foreground/[0.05] pointer-coarse:min-h-11',
          'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
        ]"
        @click="isOpen = false"
      >
        {{ $t('notifications.view_all') }}
      </Link>
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, Check, Settings } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import NotificationLink from '@/Components/Notifications/NotificationLink.vue';
import { useRealtimeNotifications } from '@/Components/Notifications/useRealtimeNotifications';
import EntityTypeMark from '@/Components/Patterns/EntityTypeMark.vue';
import { Button } from '@/Components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { markNotificationRead } from '@/Composables/markNotificationRead';
import {
  getNotificationIcon,
  getNotificationFamily,
  getNotificationModelType,
  getNotificationTitle,
  getNotificationMessage,
  getNotificationUrl,
  getNotificationPrimaryAction as getPrimaryAction,
  getNotificationPrimaryActionIcon,
  getNotificationCategoryTag,
  formatNotificationTime,
  type Notification,
} from '@/Composables/useNotificationFormatting';
import { useUnreadNotificationCount } from '@/Composables/useUnreadNotificationCount';
import { familyStyle } from '@/Constants/entityTypes';

const isOpen = ref(false);

const page = usePage();
const authUser = computed(() => page.props.auth?.user);

const { hasNewNotification } = useRealtimeNotifications();

const notifications = computed(() => {
  return (authUser.value?.unreadNotifications || []) as Notification[];
});

const unreadNotificationsCount = useUnreadNotificationCount();

const openNotification = (notification: Notification) => {
  if (!notification.read_at) {
    markNotificationRead(notification.id);
  }
  isOpen.value = false;
};

const markAsRead = async (id: string) => {
  await router.post(
    route('notifications.markAsRead', id),
    {},
    {
      preserveState: true,
      preserveScroll: true,
    },
  );
};

const markAllAsRead = () => {
  router.post(
    route('notifications.mark-as-read.all'),
    {},
    {
      preserveState: true,
      preserveScroll: true,
    },
  );
};
</script>

<style scoped>
@keyframes bell-swing {
  0% {
    transform: rotate(0deg);
  }
  15% {
    transform: rotate(12deg);
  }
  30% {
    transform: rotate(-10deg);
  }
  45% {
    transform: rotate(8deg);
  }
  60% {
    transform: rotate(-6deg);
  }
  75% {
    transform: rotate(4deg);
  }
  100% {
    transform: rotate(0deg);
  }
}

.animate-bell-swing {
  animation: bell-swing 0.8s ease;
  transform-origin: top center;
}
</style>
