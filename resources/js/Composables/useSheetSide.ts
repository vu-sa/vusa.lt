import { computed } from 'vue';

import { useIsMobile } from '@/Composables/useIsMobile';

export function useSheetSide(size: 'default' | 'narrow' = 'default') {
  const isMobile = useIsMobile();
  const side = computed(() => isMobile.value ? 'bottom' : 'right');
  const sizeClasses = computed(() => {
    if (size === 'narrow') return isMobile.value ? 'max-h-[92dvh]' : 'w-full sm:max-w-sm';
    return isMobile.value ? 'h-[92dvh] max-h-[92dvh]' : 'w-full sm:max-w-xl';
  });

  return { side, sizeClasses };
}
