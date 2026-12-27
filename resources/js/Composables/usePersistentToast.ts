import { onMounted, watch } from 'vue';
import { toast, type ExternalToast } from 'vue-sonner';

export interface PersistentToastContent {
  title: string;
  description?: string;
  /** Runs without closing the toast. */
  action?: { label: string; onClick: () => void };
}

interface PersistentToastOptions {
  /** Names the toast and, with `closedUntilChanged`, its closed mark in this browser. */
  id: string;
  /** Null while there is nothing to show. */
  content: () => PersistentToastContent | null;
  /** Keeps the toast closed across reloads while this returns the same value. Without it, a reload brings the toast back. */
  closedUntilChanged?: () => string;
  appearance?: Pick<ExternalToast, 'class'>;
}

function readClosed(key: string): string | null {
  try {
    return localStorage.getItem(key);
  }
  catch {
    return null;
  }
}

function storeClosed(key: string, value: string): void {
  try {
    localStorage.setItem(key, value);
  }
  catch {
    // Storage is blocked: the toast stays closed until the next full load.
  }
}

/** A toast that waits to be closed and then stays closed while the person moves between pages. */
export function usePersistentToast({ id, content, closedUntilChanged, appearance }: PersistentToastOptions): void {
  const storageKey = `toast-closed:${id}`;
  let shown = false;
  let closed = false;

  const update = (): void => {
    const next = content();

    if (!next) {
      if (shown) {
        // Sonner calls onDismiss for this too, and only the user's own close may be remembered.
        shown = false;
        toast.dismiss(id);
      }
      return;
    }

    if (closed || (closedUntilChanged && readClosed(storageKey) === closedUntilChanged())) {
      return;
    }

    const { title, description, action } = next;
    shown = true;
    toast(title, {
      id,
      description,
      duration: Infinity,
      closeButton: true,
      action: action && {
        label: action.label,
        onClick: (event: MouseEvent) => {
          event.preventDefault();
          action.onClick();
        },
      },
      onDismiss: () => {
        if (!shown) {
          return;
        }
        shown = false;
        closed = true;
        if (closedUntilChanged) {
          storeClosed(storageKey, closedUntilChanged());
        }
      },
      ...appearance,
    });
  };

  // Not earlier: <Toaster> only renders toasts created after it subscribes in its own setup.
  onMounted(() => {
    update();
    watch(() => {
      const next = content();
      return next && [next.title, next.description, next.action?.label].join('\n');
    }, update);
  });
}
