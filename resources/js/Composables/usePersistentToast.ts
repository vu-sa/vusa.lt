import { onMounted, watch } from 'vue';
import { toast, type ExternalToast } from 'vue-sonner';

export interface PersistentToastContent {
  title: string;
  description?: string;
  /** Runs without closing the toast. */
  action?: { label: string; onClick: () => void };
}

interface PersistentToastOptions {
  id: string;
  /** Null while there is nothing to show. */
  content: () => PersistentToastContent | null;
  type?: 'warning';
  appearance?: Pick<ExternalToast, 'class'>;
}

/** A toast that waits to be closed and then stays closed while the person moves between pages; a reload brings it back. */
export function usePersistentToast({
  id,
  content,
  type,
  appearance,
}: PersistentToastOptions): void {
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

    if (closed) {
      return;
    }

    const { title, description, action } = next;
    shown = true;
    const show = type ? toast[type] : toast;
    show(title, {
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
