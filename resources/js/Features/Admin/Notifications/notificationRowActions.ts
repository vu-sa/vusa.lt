import { usePage } from '@inertiajs/vue3';
import { Check, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import {
  getNotificationPrimaryAction,
  getNotificationPrimaryActionIcon,
  getNotificationSecondaryAction,
  getNotificationUrl,
  type Notification,
} from '@/Composables/useNotificationFormatting';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

export function notificationRowActions(notification: Notification): AdminRecordAction[] {
  const primary = getNotificationPrimaryAction(notification);
  const url = getNotificationUrl(notification);
  const secondary = getNotificationSecondaryAction(notification);
  const navigation = (href: string) => {
    const page = usePage();
    const current = import.meta.env.SSR
      ? new URL(page.url, page.props.app.url)
      : new URL(window.location.href);
    const destination = new URL(href, current);
    const external = destination.origin !== current.origin;
    return {
      external,
      plain:
        !external &&
        !(destination.pathname === '/mano' || destination.pathname.startsWith('/mano/')),
    };
  };
  return [
    ...(primary
      ? [
          {
            key: 'primary',
            label: primary.label,
            icon: getNotificationPrimaryActionIcon(notification),
            primary: true,
            href: primary.url,
            ...navigation(primary.url),
          },
        ]
      : []),
    ...(url && url !== primary?.url
      ? [
          {
            key: 'open',
            label: $t('common.open'),
            role: 'open' as const,
            href: url,
            ...navigation(url),
          },
        ]
      : []),
    ...(secondary
      ? [
          {
            key: 'secondary',
            label: secondary.label,
            href: secondary.url,
            ...navigation(secondary.url),
          },
        ]
      : []),
    ...(!notification.read_at
      ? [{ key: 'read', label: $t('Pažymėti kaip skaitytą'), icon: Check }]
      : []),
    { key: 'delete', label: $t('common.delete'), icon: Trash2, destructive: true },
  ];
}
