import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

/**
 * The roster is replaced wholesale per term — one idempotent PUT rather than
 * add/remove endpoints, matching how the server stores it as a set (O22).
 */
export function useSecretaryRoster(institutionId: string) {
  const processingCadenceId = ref<string | null>(null);

  function save(cadenceId: string, userIds: string[]): void {
    router.put(
      route('institutions.secretaries.update', institutionId),
      {
        cadence_id: cadenceId,
        user_ids: userIds,
      },
      {
        preserveScroll: true,
        // Keeps the open tab; only the deferred panel that holds the roster is refreshed.
        preserveState: true,
        only: ['management'],
        onStart: () => {
          processingCadenceId.value = cadenceId;
        },
        onFinish: () => {
          processingCadenceId.value = null;
        },
      },
    );
  }

  return { processingCadenceId, save };
}
