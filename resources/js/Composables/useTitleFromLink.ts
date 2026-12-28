import { ref } from 'vue';

/** Fills an empty title from the linked record, and follows a new link until the editor writes their own. */
export function useTitleFromLink(
  read: () => string | null | undefined,
  write: (title: string) => void,
) {
  const filled = ref<string | null>(null);

  return (title: string): void => {
    const current = read()?.trim() ?? '';
    if (!current || current === filled.value) {
      filled.value = title;
      write(title);
    }
  };
}
