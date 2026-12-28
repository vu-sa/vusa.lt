import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function useIsAdminContext() {
  const page = usePage();

  return computed(() => {
    const path = page.props.app?.path;
    return typeof path === 'string' && /^\/?mano(?:\/|$)/.test(path);
  });
}
