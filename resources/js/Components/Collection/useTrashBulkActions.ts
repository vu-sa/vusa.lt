import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, type Ref } from 'vue';
import { toast } from 'vue-sonner';

import type { TrashResource } from '@/Components/Collection/types';
import { useRestoreWithRelated } from '@/Components/Collection/useRestoreWithRelated';
import { useBatchedAbilities } from '@/Composables/useBatchedAbilities';

/** The server's cap on one batch (`TrashRecordsRequest`). */
export const TRASH_BATCH_LIMIT = 100;

interface TrashBulkOptions {
  /** Undefined outside the trash view, where nothing is asked or offered. */
  resource: () => TrashResource | undefined;
  visibleIds: () => (string | number)[];
  selection: Ref<string[]>;
  refresh?: () => void;
}

/**
 * Restore and permanently delete many trashed records. Each action takes the selected records it is
 * allowed on, so a record kept by its history can still be picked for restoring.
 */
export function useTrashBulkActions(options: TrashBulkOptions) {
  const abilities = useBatchedAbilities<'restore' | 'forceDelete' | 'archive'>(
    (ids) => route('api.v1.admin.trash.abilities', { collection: options.resource() ?? '', ids }),
    () => (options.resource() ? options.visibleIds() : []),
  );

  const canSelect = (id: string | number) =>
    abilities.can(id, 'restore') || abilities.can(id, 'forceDelete');
  const isSelectionPending = (id: string | number) =>
    Boolean(options.resource()) && !abilities.isResolved(id);
  const hasSelectable = computed(
    () => Boolean(options.resource()) && options.visibleIds().some(canSelect),
  );
  const restorable = computed(() =>
    options.selection.value.filter((id) => abilities.can(id, 'restore')),
  );
  const deletable = computed(() =>
    options.selection.value.filter((id) => abilities.can(id, 'forceDelete')),
  );

  const archivable = computed(() =>
    options.selection.value.filter((id) => abilities.can(id, 'archive')),
  );

  const { restoreWithRelated } = useRestoreWithRelated();
  const isPending = ref(false);
  const pendingDelete = ref<string[] | null>(null);

  function visitOptions(ids: string[]) {
    return {
      preserveScroll: true,
      preserveState: true,
      onStart: () => {
        isPending.value = true;
      },
      onSuccess: () => {
        options.selection.value = [];
      },
      onError: (errors: Record<string, string>) => {
        const [message] = Object.values(errors);
        if (message) toast.error(message);
        options.selection.value = [];
      },
      onFinish: () => {
        isPending.value = false;
        abilities.invalidate(ids);
        options.refresh?.();
      },
    };
  }

  function restore(): void {
    const ids = restorable.value;
    const collection = options.resource();
    if (isPending.value || ids.length === 0 || !collection) return;
    void restoreWithRelated({
      collection,
      ids,
      restore: (related) =>
        router.patch(
          route('trash.bulkRestore', collection),
          { ids, ...(related ? { related } : {}) },
          visitOptions(ids),
        ),
    });
  }

  function archive(): void {
    const ids = archivable.value;
    if (isPending.value || ids.length === 0) return;
    router.post(route('trash.bulkArchive', options.resource()), { ids }, visitOptions(ids));
  }

  function askDelete(): void {
    if (!isPending.value && deletable.value.length > 0) {
      pendingDelete.value = [...deletable.value];
    }
  }

  function confirmDelete(): void {
    const ids = pendingDelete.value;
    pendingDelete.value = null;
    if (!ids) return;
    router.delete(route('trash.bulkForceDelete', options.resource()), {
      data: { ids },
      ...visitOptions(ids),
    });
  }

  const dialog = computed(() => {
    if (!pendingDelete.value) return null;
    const kept = options.selection.value.length - pendingDelete.value.length;

    return {
      title: $t('Ištrinti pažymėtus įrašus visam laikui (:count)?', {
        count: String(pendingDelete.value.length),
      }),
      description: [
        $t('trash.irreversible'),
        ...(kept > 0
          ? [
              $t('Kitų pažymėtų įrašų (:count) ištrinti negalima, todėl jie liks.', {
                count: String(kept),
              }),
            ]
          : []),
      ].join(' '),
      confirmLabel: $t('trash.delete_forever'),
      destructive: true,
    };
  });

  return {
    canSelect,
    isSelectionPending,
    hasSelectable,
    restorable,
    archivable,
    deletable,
    isPending,
    restore,
    archive,
    askDelete,
    confirmDelete,
    pendingDelete,
    dialog,
  };
}
