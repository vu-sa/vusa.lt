import { computed, nextTick, ref, toValue, type MaybeRefOrGetter } from 'vue';

export function useRevealedComments(count: MaybeRefOrGetter<number>) {
  const revealed = ref(false);
  const showComments = computed(() => toValue(count) > 0 || revealed.value);

  function revealComments(): void {
    revealed.value = true;
    void nextTick(() => {
      const activity = document.querySelector<HTMLElement>('[data-slot="record-activity"]');
      activity?.scrollIntoView?.({ block: 'nearest' });
      activity?.querySelector<HTMLElement>('[data-testid="composer-launcher"]')?.focus();
    });
  }

  function hideComments(): void {
    revealed.value = false;
  }

  return { showComments, revealComments, hideComments };
}
