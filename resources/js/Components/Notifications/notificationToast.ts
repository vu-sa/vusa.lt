import { Bell } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { h } from 'vue';
import { toast } from 'vue-sonner';

import { markNotificationRead } from '@/Composables/markNotificationRead';
import {
  getNotificationFamily,
  getNotificationIcon,
  getNotificationMessage,
  getNotificationTitle,
  getNotificationUrl,
  type Notification,
} from '@/Composables/useNotificationFormatting';
import { familyColor } from '@/Constants/entityTypes';

import { visitNotificationUrl } from './notificationNavigation';

export interface NotificationToastOptions {
  duration?: number;
  navigate?: (url: string) => void;
}

export function showNotificationToast(
  notification?: Notification,
  options: NotificationToastOptions = {},
): void {
  const hasValidNotification = Boolean(
    notification && notification.data && typeof notification.data === 'object',
  );

  const title = hasValidNotification
    ? getNotificationTitle(notification!)
    : $t('notifications.toast_fallback_title');
  const description = hasValidNotification
    ? getNotificationMessage(notification!) || undefined
    : undefined;
  const url = hasValidNotification ? getNotificationUrl(notification!) : null;
  const Icon = hasValidNotification ? getNotificationIcon(notification!) : Bell;
  const family = hasValidNotification ? getNotificationFamily(notification!) : undefined;
  const navigate = options.navigate ?? visitNotificationUrl;

  toast(title, {
    description,
    duration: options.duration ?? 6000,
    icon: () =>
      h(Icon, {
        class: 'size-4',
        style: family ? { color: familyColor(family) } : undefined,
        'aria-hidden': true,
      }),
    action: url
      ? {
          label: $t('common.open'),
          onClick: () => {
            if (notification!.id && !notification!.read_at) {
              markNotificationRead(notification!.id);
            }
            navigate(url);
          },
        }
      : undefined,
  });
}
