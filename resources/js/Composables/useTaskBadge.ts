import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import type { PageProps } from '@/Types/index';

export function useTaskBadge() {
  const page = usePage<PageProps>();

  return computed(() => {
    const user = page.props.auth?.user;
    const pending = user?.tasks_count ?? 0;
    const overdue = user?.overdue_tasks_count ?? 0;

    if (pending <= 0) {
      return null;
    }

    return {
      count: pending,
      label:
        overdue > 0
          ? $t('shell.badges.tasks_overdue', { count: String(pending), overdue: String(overdue) })
          : $t('shell.badges.tasks_pending', { count: String(pending) }),
    };
  });
}
