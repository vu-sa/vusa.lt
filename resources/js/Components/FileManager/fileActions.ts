import {
  Download,
  ExternalLink,
  Eye,
  FolderInput,
  Info,
  Link2,
  PencilLine,
  Trash2,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { entityText } from '@/Utils/entityText';

import { getFilesArchive } from './fileApi';
import type { DirectoryEntry, FileEntry, FileManagerAbilities, ItemAction } from './types';
import { previewKind, publicUrl } from './utils';

export type FolderLike = Pick<DirectoryEntry, 'path' | 'name' | 'items'>;

/** A file's ⋯ menu, by what the reader may do with it. */
export function fileActionsFor(file: FileEntry, abilities: FileManagerAbilities): ItemAction[] {
  const actions: ItemAction[] = [];

  if (previewKind(file.name) !== null) {
    actions.push({ key: 'preview', label: $t('files.ui.preview'), icon: Eye });
  }
  actions.push(
    { key: 'details', label: $t('files.ui.details'), icon: Info },
    { key: 'copyLink', label: $t('common.copy_link'), icon: Link2 },
    { key: 'open', label: $t('files.ui.open_original'), icon: ExternalLink },
    { key: 'download', label: $t('common.download'), icon: Download },
  );
  if (abilities.update) {
    actions.push(
      { key: 'rename', label: $t('files.ui.rename'), icon: PencilLine },
      { key: 'move', label: $t('files.ui.move'), icon: FolderInput },
    );
  }
  if (abilities.delete) {
    actions.push({ key: 'delete', label: $t('common.delete'), icon: Trash2, destructive: true });
  }

  return actions;
}

/** A folder's ⋯ menu; a folder with contents cannot be deleted, so it gets a note instead. */
export function folderActionsFor(
  directory: FolderLike,
  abilities: FileManagerAbilities,
): { actions: ItemAction[]; note?: string } {
  const actions: ItemAction[] = [];
  let note: string | undefined;

  if (abilities.update) {
    actions.push({ key: 'rename', label: $t('files.ui.rename'), icon: PencilLine });
  }
  if (abilities.deleteDirectory) {
    if ((directory.items ?? 0) === 0) {
      actions.push({
        key: 'delete',
        label: entityText('delete', 'folder'),
        icon: Trash2,
        destructive: true,
      });
    } else {
      note = $t('files.ui.delete_folder_not_empty', { count: String(directory.items) });
    }
  }

  return { actions, note };
}

function saveAs(href: string, name: string): void {
  const anchor = document.createElement('a');
  anchor.href = href;
  anchor.download = name;
  document.body.appendChild(anchor);
  anchor.click();
  anchor.remove();
}

/** One file as it is; several as one zip, because browsers block a run of downloads. Throws with a message to show. */
export async function downloadPaths(paths: string[]): Promise<void> {
  if (paths.length === 1) {
    saveAs(publicUrl(paths[0]!), paths[0]!.split('/').pop() ?? '');
    return;
  }

  const { blob, name } = await getFilesArchive(paths);
  const url = URL.createObjectURL(blob);
  saveAs(url, name);
  window.setTimeout(() => URL.revokeObjectURL(url), 60_000);
}
