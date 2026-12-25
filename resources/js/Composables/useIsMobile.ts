import { useBelow } from '@/Composables/useAtLeast';

export function useIsMobile() {
  return useBelow('md');
}
