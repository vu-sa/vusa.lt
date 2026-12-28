import { trans as $t } from 'laravel-vue-i18n';

import { entityText } from '@/Utils/entityText';

export interface DeleteDialog {
  title: string;
  description: string;
  confirmLabel: string;
  destructive: boolean;
}

interface DeleteDialogOptions {
  /** Names the record in the title while it has no name of its own (a key in entities.php). */
  entity?: string;
  /** The model has no trash that people can open, so deleting is final. */
  irreversible?: boolean;
  /** Deleting for good from the trash. */
  forever?: boolean;
  /** A consequence the reader cannot guess ("Pareigybės ir posėdžiai liks."), never a repeat of the title. */
  note?: string;
}

/** The words of every delete confirmation; spread it onto a `ConfirmDialog` with `v-bind`. */
export function deleteDialog(
  name: string | null | undefined,
  options: DeleteDialogOptions = {},
): DeleteDialog {
  const { entity, irreversible = false, forever = false, note } = options;
  const consequence = $t(irreversible || forever ? 'trash.irreversible' : 'trash.moves_to_trash');

  let title = forever
    ? `${$t('trash.delete_forever')}?`
    : `${entity ? entityText('delete', entity) : $t('common.delete')}?`;
  if (name) {
    title = $t(forever ? 'trash.delete_named_forever' : 'trash.delete_named', { name });
  }

  return {
    title,
    description: note ? `${consequence} ${note}` : consequence,
    confirmLabel: $t(forever ? 'trash.delete_forever' : 'common.delete'),
    destructive: true,
  };
}
