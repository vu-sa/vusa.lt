import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { apiRequest } from '@/Composables/apiRequest';
import { useToasts } from '@/Composables/useToasts';
import type { PageProps } from '@/Types/index';
import { reloadDocument } from '@/Utils/reloadDocument';

/** Shared, so the toast, the account menu and the phone Meniu open the one dialog in AdminLayout. */
const pickerOpen = ref(false);
const stopping = ref(false);

/** Acting as another member, for super admins on local and staging. */
export function useImpersonation() {
  const page = usePage<PageProps>();
  const toasts = useToasts();

  const impersonatorName = computed(
    () => page.props.auth?.impersonating?.impersonator_name ?? null,
  );
  const isImpersonating = computed(() => impersonatorName.value !== null);
  const canImpersonate = computed(
    () =>
      ['local', 'staging'].includes(page.props.app?.env) &&
      Boolean(page.props.auth?.user?.isSuperAdmin) &&
      !isImpersonating.value,
  );

  /** Resolves to an error message, or null once the page is reloading as the member. */
  async function start(userId: string): Promise<string | null> {
    const result = await apiRequest(route('api.v1.admin.impersonate.start'), {
      method: 'POST',
      body: { user_id: userId },
    });

    if (!result.ok) {
      return (
        (result.status === 0 ? null : result.message) ?? $t('Nepavyko prisijungti kaip šis narys.')
      );
    }

    // Not router.reload(): the persistent admin layout would keep the previous user's preferences and caches.
    reloadDocument();
    return null;
  }

  async function stop(): Promise<void> {
    if (stopping.value) {
      return;
    }
    stopping.value = true;

    try {
      const result = await apiRequest(route('api.v1.admin.impersonate.stop'), { method: 'POST' });

      if (!result.ok) {
        toasts.error(
          (result.status === 0 ? null : result.message) ?? $t('Nepavyko grįžti į savo paskyrą.'),
        );
        return;
      }

      reloadDocument();
    } finally {
      stopping.value = false;
    }
  }

  return { pickerOpen, canImpersonate, isImpersonating, impersonatorName, start, stop };
}
