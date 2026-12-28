import { router } from '@inertiajs/vue3';
import { onScopeDispose, ref } from 'vue';

export interface PendingEditor {
  hasPending: () => boolean;
  saveThen: (saved: () => void, failed?: () => void) => void;
}

/**
 * Every way off the page (‹ ›, breadcrumbs, the shell) waits for pending answers to be saved. When the server
 * refuses one, `blocked` is set, so the page can ask whether to leave without it.
 */
export function useSaveBeforeLeaving(editors: () => PendingEditor[]) {
  const blocked = ref(false);
  let destination: string | null = null;
  let leaving = false;

  const pending = () => editors().filter(editor => editor.hasPending());
  const leave = () => {
    blocked.value = false;
    if (!destination) return;
    leaving = true;
    router.visit(destination);
  };
  const saveAll = () => {
    const [next] = pending();
    if (next) next.saveThen(saveAll, () => (blocked.value = true));
    else leave();
  };

  const stopGuard = router.on('before', (event) => {
    const { visit } = event.detail;
    // A partial reload stays on the page, and a colleague's change is merged into what is open.
    const staysHere = visit.async || visit.only?.length || visit.except?.length;
    if (leaving || visit.method !== 'get' || visit.prefetch || staysHere || !pending().length) return;

    event.preventDefault();
    destination = visit.url.href;
    saveAll();
  });

  const warn = (event: BeforeUnloadEvent) => {
    if (!leaving && pending().length) event.preventDefault();
  };
  window.addEventListener('beforeunload', warn);
  onScopeDispose(() => {
    stopGuard();
    window.removeEventListener('beforeunload', warn);
  });

  const stay = () => {
    blocked.value = false;
    destination = null;
  };

  return { blocked, leave, stay };
}
