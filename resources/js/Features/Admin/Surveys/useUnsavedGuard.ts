import { router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref, toValue, type MaybeRefOrGetter } from 'vue';

export interface UseUnsavedGuardOptions {
  isDirty: MaybeRefOrGetter<boolean>;
  onConfirmedLeave?: () => void;
}

function isSamePageNavigation(url: unknown): boolean {
  if (!url) {
    return false;
  }
  try {
    const target = url instanceof URL ? url : new URL(String(url), window.location.origin);
    return target.pathname === window.location.pathname;
  } catch {
    return false;
  }
}

export function useUnsavedGuard(options: UseUnsavedGuardOptions) {
  const leaveDialogOpen = ref(false);
  const pendingVisitUrl = ref<string | null>(null);
  let allowNextVisit = false;

  function handleBeforeUnload(event: BeforeUnloadEvent): void {
    if (!toValue(options.isDirty)) {
      return;
    }
    event.preventDefault();
  }

  const stopRouterGuard = router.on('before', (event) => {
    const { visit } = event.detail;
    const method = (visit.method ?? 'get').toLowerCase();
    if (
      allowNextVisit ||
      !toValue(options.isDirty) ||
      method !== 'get' ||
      visit.prefetch ||
      visit.async ||
      Boolean(visit.only?.length) ||
      Boolean(visit.except?.length) ||
      isSamePageNavigation(visit.url)
    ) {
      return;
    }

    event.preventDefault();
    pendingVisitUrl.value = visit.url?.href ?? null;
    leaveDialogOpen.value = true;
  });

  function confirmLeave(): void {
    const destination = pendingVisitUrl.value;
    pendingVisitUrl.value = null;
    leaveDialogOpen.value = false;
    if (!destination) {
      return;
    }

    const resetBypass = () => {
      allowNextVisit = false;
    };

    allowNextVisit = true;
    try {
      router.visit(destination, {
        onSuccess: () => {
          options.onConfirmedLeave?.();
        },
        onFinish: resetBypass,
        onCancel: resetBypass,
        onError: resetBypass,
      });
    } catch (error) {
      allowNextVisit = false;
      throw error;
    }
  }

  onMounted(() => {
    window.addEventListener('beforeunload', handleBeforeUnload);
  });

  onUnmounted(() => {
    stopRouterGuard();
    window.removeEventListener('beforeunload', handleBeforeUnload);
  });

  return {
    leaveDialogOpen,
    confirmLeave,
  };
}
