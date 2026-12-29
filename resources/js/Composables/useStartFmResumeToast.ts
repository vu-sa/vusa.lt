import { trans as $t } from 'laravel-vue-i18n';
import { onMounted, ref, watch, type Component } from 'vue';
import type { ExternalToast } from 'vue-sonner';

import { openStartFmFrom } from '@/Utils/startFmHandoff';

import { usePersistentToast } from './usePersistentToast';
import type { StartFmContext } from './useStartFm';

/** Per tab, so another tab doesn't offer a radio that plays in this one. */
const STORAGE_KEY = 'start-fm-was-playing';

/** Storage can be blocked; then the radio is just not offered. */
function remember(playing: boolean): void {
  try {
    if (playing) sessionStorage.setItem(STORAGE_KEY, '1');
    else sessionStorage.removeItem(STORAGE_KEY);
  } catch {
    // Not offered.
  }
}

function wasPlaying(): boolean {
  try {
    return sessionStorage.getItem(STORAGE_KEY) !== null;
  } catch {
    return false;
  }
}

/**
 * Offers to go on listening after a reload cut the radio off: browsers don't let a page start sound by itself.
 * Once closed, it returns only after the radio has been started again.
 */
export function useStartFmResumeToast(
  radio: Pick<StartFmContext, 'status' | 'isOpen' | 'open'>,
  { icon, appearance }: { icon: Component; appearance?: Pick<ExternalToast, 'class'> },
): void {
  const offered = ref(false);

  onMounted(() => {
    offered.value = !radio.isOpen.value && wasPlaying();
  });

  watch(radio.status, (status) => {
    offered.value = false;
    if (status === 'playing') remember(true);
    else if (status === 'paused' || status === 'idle') remember(false);
  });

  usePersistentToast({
    id: 'start-fm-resume',
    appearance,
    content: () =>
      offered.value
        ? {
            title: $t('radio.resume'),
            icon,
            action: {
              label: $t('radio.play'),
              onClick: ({ currentTarget }) =>
                openStartFmFrom(
                  (currentTarget as HTMLElement | null)?.closest('[data-sonner-toast]') ?? null,
                  radio.open,
                ),
            },
          }
        : null,
    onClose: () => remember(false),
  });
}
