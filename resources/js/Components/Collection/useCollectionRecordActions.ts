import { router } from '@inertiajs/vue3';
import { Archive, ArchiveRestore, Copy, Pencil, RotateCcw, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import {
  ARCHIVABLE_ENTITIES,
  HISTORY_KEEPING_ENTITIES,
  type ArchivableEntity,
} from '@/Components/Archive/types';
import { useUnarchive } from '@/Components/Archive/useUnarchive';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionDialog } from '@/Components/Collection/types';
import { useRestoreWithRelated } from '@/Components/Collection/useRestoreWithRelated';
import type { CollectionSource } from '@/Composables/useCollectionSource';
import { withOptimisticRollback } from '@/Composables/useOptimisticVisit';
import { deleteDialog } from '@/Utils/deleteDialog';

interface RecordActionOptions<T extends { id: string | number } = { id: string | number }> {
  /** Route name prefix: `pages` → `pages.edit`, `pages.destroy`, `pages.restore`, `pages.forceDelete`. */
  routePrefix: string;
  source: Pick<CollectionSource<unknown>, 'refresh' | 'hideItems'> &
    Partial<Pick<CollectionSource<unknown>, 'patchItems'>>;
  canEdit?: (item: T) => boolean;
  /** Offers `<prefix>.duplicate`; off unless given. */
  canDuplicate?: (item: T) => boolean;
  /** Offers archiving; the page renders `ArchiveRecordDialog` for `archiving`. */
  canArchive?: (item: T) => boolean;
  canUnarchive?: (item: T) => boolean;
  canDelete?: (item: T) => boolean;
  canRestore?: (item: T) => boolean;
  canForceDelete?: (item: T) => boolean;
  onMutated?: (id: string) => void;
  /** The model has no trash that people can open. */
  deletePermanently?: boolean;
  /** Said before moving a record to the trash. */
  deleteNote?: () => string;
  /** What else goes with a record deleted for good, beyond the record itself. */
  forceDeleteNote?: () => string;
  /** Set when the record has its own page: Atidaryti then leads. */
  openHref?: (id: string) => string;
  editHref?: (id: string) => string;
  /** The record is edited in a sheet over the list, so the page handles the `edit:` key itself. */
  editInPlace?: boolean;
}

export interface PendingRecordAction {
  kind: 'delete' | 'forceDelete';
  id: string;
  name: string;
  /** Why permanent deletion is refused; the dialog explains instead of confirming. */
  blockedReason?: string | null;
}

/**
 * A deleted or restored row leaves the list at once and returns if the server refuses. Inertia
 * preserves collection state, so mutations must also refresh the source.
 */
export function useCollectionRecordActions<
  T extends { id: string | number } = { id: string | number },
>(options: RecordActionOptions<T>) {
  const { restoreWithRelated } = useRestoreWithRelated();
  const pending = ref<PendingRecordAction | null>(null);
  const archiving = ref<{ id: string; name: string } | null>(null);
  const archiveOpen = ref(false);
  const unarchive = useUnarchive(
    () => options.routePrefix as ArchivableEntity,
    (id) => archiveChanged(String(id), false),
  );
  const isArchivable = ARCHIVABLE_ENTITIES.some((entity) => entity === options.routePrefix);
  const historyKeeping = HISTORY_KEEPING_ENTITIES.find((entity) => entity === options.routePrefix);
  const allowed = (check: ((item: T) => boolean) | undefined, item: T) => check?.(item) ?? true;

  function rowActions(item: T, name: string, isTrash: boolean): CollectionRowAction[] {
    const id = String(item.id);

    if (isTrash) {
      return [
        ...(allowed(options.canRestore, item)
          ? [
              {
                key: `restore:${id}:${name}`,
                label: $t('common.restore'),
                icon: RotateCcw,
                primary: !allowed(options.canForceDelete, item),
              },
            ]
          : []),
        ...(isArchivable && allowed(options.canRestore, item)
          ? [
              {
                key: `archiveTrashed:${id}`,
                group: 'change' as const,
                label: $t('archive.move_to_archive'),
                icon: Archive,
              },
            ]
          : []),
        ...(allowed(options.canForceDelete, item)
          ? [
              {
                key: `forceDelete:${id}:${name}`,
                label: $t('trash.delete_forever'),
                icon: Trash2,
                role: 'delete' as const,
                destructive: true,
              },
            ]
          : []),
      ];
    }

    return [
      ...(options.openHref
        ? [
            {
              key: `open:${id}`,
              label: $t('common.open'),
              role: 'open' as const,
              primary: true,
              href: options.openHref(id),
            },
          ]
        : []),
      ...(allowed(options.canEdit, item)
        ? [
            {
              key: `edit:${id}`,
              label: $t('common.edit'),
              icon: Pencil,
              role: 'edit' as const,
              ...(options.editInPlace
                ? {}
                : { href: options.editHref?.(id) ?? route(`${options.routePrefix}.edit`, id) }),
            },
          ]
        : []),
      ...(options.canDuplicate?.(item)
        ? [{ key: `duplicate:${id}`, label: $t('Dubliuoti'), icon: Copy }]
        : []),
      ...archiveActions(item, name),
      ...(allowed(options.canDelete, item)
        ? [
            {
              key: `delete:${id}:${name}`,
              label: $t('common.delete'),
              icon: Trash2,
              role: 'delete' as const,
              destructive: true,
            },
          ]
        : []),
    ];
  }

  function archiveActions(item: T, name: string): CollectionRowAction[] {
    return [
      ...(options.canArchive?.(item)
        ? [
            {
              key: `archive:${item.id}:${name}`,
              group: 'change' as const,
              label: $t('archive.archive'),
              icon: Archive,
            },
          ]
        : []),
      ...(options.canUnarchive?.(item)
        ? [
            {
              key: `unarchive:${item.id}`,
              group: 'work' as const,
              label: $t('archive.unarchive'),
              icon: ArchiveRestore,
            },
          ]
        : []),
    ];
  }

  function archiveChanged(id: string, archived: boolean): void {
    options.source.patchItems?.([id], { is_archived: archived } as never);
    options.onMutated?.(id);
    options.source.refresh();
  }

  function select(key: string, blockedReason?: string | null): void {
    const [kind, id = '', ...rest] = key.split(':');
    const name = rest.join(':');

    if (kind === 'restore') {
      void restoreWithRelated({
        collection: options.routePrefix,
        ids: [id],
        name,
        restore: (related) =>
          router.patch(
            related
              ? route('trash.bulkRestore', options.routePrefix)
              : route(`${options.routePrefix}.restore`, id),
            related ? { ids: [id], related } : {},
            withOptimisticRollback(
              options.source.hideItems([id]),
              {
                preserveScroll: true,
                onSuccess: () => options.source.refresh(),
              },
              () => options.source.refresh(),
            ),
          ),
      });
    } else if (kind === 'archiveTrashed') {
      router.post(
        route('trash.bulkArchive', options.routePrefix),
        { ids: [id] },
        { preserveScroll: true, onSuccess: () => options.source.refresh() },
      );
    } else if (kind === 'duplicate') {
      // The redirect may land on this same list, whose source reads its rows and sort only on mount.
      router.post(route(`${options.routePrefix}.duplicate`, id), {}, { preserveState: 'errors' });
    } else if (kind === 'archive') {
      archiving.value = { id, name };
      archiveOpen.value = true;
    } else if (kind === 'unarchive') {
      unarchive.execute(id);
    } else if (kind === 'delete' || kind === 'forceDelete') {
      pending.value = { kind, id, name, blockedReason };
    }
  }

  function confirm(): void {
    const action = pending.value;
    pending.value = null;

    if (!action || action.blockedReason) {
      return;
    }

    const routeName =
      action.kind === 'delete'
        ? `${options.routePrefix}.destroy`
        : `${options.routePrefix}.forceDelete`;
    const listUrl = window.location.href;
    router.delete(
      route(routeName, action.id),
      withOptimisticRollback(
        options.source.hideItems([action.id]),
        {
          preserveScroll: true,
          replace: true,
          onSuccess: () => {
            // The redirect goes to the bare list. Inertia's `preserveUrl` would leave the deleted row in the history entry.
            window.history.replaceState(window.history.state, '', listUrl);
            options.onMutated?.(action.id);
            options.source.refresh();
          },
        },
        () => options.source.refresh(),
      ),
    );
  }

  const dialog = computed<CollectionDialog | null>(() => {
    const action = pending.value;

    if (!action) {
      return null;
    }
    if (action.kind === 'forceDelete' && action.blockedReason) {
      return {
        title: $t('trash.delete_forever_blocked'),
        description: action.blockedReason,
        confirmLabel: $t('common.got_it'),
        destructive: false,
      };
    }

    return action.kind === 'forceDelete'
      ? deleteDialog(action.name, { forever: true, note: options.forceDeleteNote?.() })
      : {
          ...deleteDialog(action.name, {
            irreversible: options.deletePermanently,
            note: options.deleteNote?.(),
          }),
          ...(historyKeeping
            ? {
                keepsHistory: {
                  entity: historyKeeping,
                  id: action.id,
                  name: action.name,
                  onArchived: () => archiveChanged(action.id, true),
                },
              }
            : {}),
        };
  });

  return {
    archiving,
    archiveOpen,
    archived: (id: string) => archiveChanged(id, true),
    archiveActions,
    pending,
    rowActions,
    select,
    confirm,
    dialog,
  };
}

/** A preview has room to name the restore; a row keeps it in ⋯ beside a permanent delete. */
export const previewTrashActions = (actions: CollectionRowAction[]): CollectionRowAction[] =>
  actions.map((action) =>
    action.key.startsWith('restore:') ? { ...action, primary: true } : action,
  );
