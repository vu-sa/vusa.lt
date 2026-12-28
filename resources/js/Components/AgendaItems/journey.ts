import { useDateFormatter } from '@/Composables/useDateFormatter';

/** An item may take years to pass every institution, so another year is always named. */
export function useJourneyDate() {
  const { formatDate } = useDateFormatter();

  return (value: string | null) =>
    formatDate(value, {
      format:
        value && new Date(value).getFullYear() !== new Date().getFullYear() ? 'full' : 'short',
    });
}

/** Opens a part of a journey step in place. */
export const TOGGLE_CLASS =
  'group/toggle -ml-2 inline-flex min-h-9 items-center gap-1.5 rounded-md px-2 text-sm font-medium text-foreground hover:bg-foreground/[0.07] focus-visible:outline-2 focus-visible:outline-ring pointer-coarse:min-h-11';
