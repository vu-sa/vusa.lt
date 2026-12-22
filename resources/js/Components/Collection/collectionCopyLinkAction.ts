import { Link2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { AdminRecordAction } from '@/Types/AdminRecordAction';

export function collectionCopyLinkAction(url: string): AdminRecordAction {
  return {
    key: 'copy-link',
    group: 'view',
    label: $t('Kopijuoti nuorodą'),
    icon: Link2,
    menuOnly: true,
    clipboard: { text: url },
  };
}
