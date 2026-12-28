import { ExternalLink, Globe, Pencil, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import type { DocumentFolderRow } from './types';

/** SharePoint, where the file is edited, leads for managers; the pencil changes only the title. */
export function documentFileActions(file: DocumentFolderRow): AdminRecordAction[] {
  const removed = Boolean(file.removed_from_sharepoint_at);
  const canEdit = file.can.update && !removed;
  const cleanup = removed && file.can.update;
  const inSharepoint = Boolean(file.sharepoint_web_url) && !removed;
  const sharepointLeads = inSharepoint && (canEdit || !file.public_url);
  const publicLeads = Boolean(file.public_url) && !sharepointLeads && !cleanup;

  return [
    ...(canEdit && file.can.edit_title
      ? [
          {
            key: 'title',
            role: 'edit' as const,
            label: $t('files.ui.edit_document_title'),
            icon: Pencil,
          },
        ]
      : []),
    ...(inSharepoint
      ? [
          {
            key: 'sharepoint',
            role: sharepointLeads ? ('open' as const) : undefined,
            primary: sharepointLeads,
            label: $t('Atidaryti SharePoint'),
            shortLabel: $t('SharePoint'),
            icon: ExternalLink,
            href: file.sharepoint_web_url!,
            external: true,
          },
        ]
      : []),
    ...(file.public_url
      ? [
          {
            key: 'public',
            role: publicLeads ? ('open' as const) : undefined,
            primary: publicLeads,
            label: $t('Atidaryti vusa.lt nuorodą'),
            icon: Globe,
            href: file.public_url,
            external: true,
          },
        ]
      : []),
    ...(cleanup
      ? [
          {
            key: 'delete',
            label: $t('common.delete'),
            icon: Trash2,
            destructive: true,
            primary: true,
          },
        ]
      : []),
  ];
}
