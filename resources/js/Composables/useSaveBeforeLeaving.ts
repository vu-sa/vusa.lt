import { router } from '@inertiajs/vue3';
import { onScopeDispose, ref } from 'vue';

export interface PendingEditor {
  hasPending: () => boolean;
  saveThen: (saved: () => void, failed?: () => void) => void;
  sendNow: () => void;
}

/**
 * Every way off the page (‹ ›, breadcrumbs, the shell) waits for pending answers to be saved. When the server
 * refuses one, `blocked` is set, so the page can ask whether to leave without it.
 */
export function useSaveBeforeLeaving(editors: () => PendingEditor[]) {
  const blocked = ref(false);
  let destination: string | null = null;
  let leaving = false;
  let saving = false;

  const pending = () => editors().filter((editor) => editor.hasPending());
  const leave = () => {
    blocked.value = false;
    saving = false;
    if (!destination) return;
    leaving = true;
    // Still here once it finished: the visit failed, so the page is guarded again.
    router.visit(destination, { onFinish: () => setTimeout(() => (leaving = false)) });
  };
  const saveAll = () => {
    const [next] = pending();
    if (next)
      next.saveThen(saveAll, () => {
        saving = false;
        blocked.value = true;
      });
    else leave();
  };

  const stopGuard = router.on('before', (event) => {
    const { visit } = event.detail;
    // A partial reload stays on the page, and a colleague's change is merged into what is open.
    const staysHere = visit.async || visit.only?.length || visit.except?.length;
    if (leaving || visit.method !== 'get' || visit.prefetch || staysHere || !pending().length)
      return;

    event.preventDefault();
    destination = visit.url.href;
    if (saving) return;
    saving = true;
    saveAll();
  });

  const warn = (event: BeforeUnloadEvent) => {
    if (!leaving && pending().length) event.preventDefault();
  };
  window.addEventListener('beforeunload', warn);
  onScopeDispose(() => {
    if (!leaving) pending().forEach((editor) => editor.sendNow());
    stopGuard();
    window.removeEventListener('beforeunload', warn);
  });

  const stay = () => {
    blocked.value = false;
    destination = null;
  };

  return { blocked, leave, stay };
}
