import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

import { addDaysIso } from '@/Utils/dateTime';

import type { CadenceDraft, CadenceRow } from './index';

export function useCadenceCrud() {
  const editingId = ref<string | null>(null);
  const adding = ref(false);
  const processing = ref(false);
  const errors = ref<Record<string, string>>({});

  const visitOptions = {
    preserveScroll: true,
    preserveState: true,
    onStart: () => {
      processing.value = true;
      errors.value = {};
    },
    onError: (failed: Record<string, string>) => {
      errors.value = failed;
    },
    onFinish: () => {
      processing.value = false;
    },
  };

  function reset(): void {
    editingId.value = null;
    adding.value = false;
    errors.value = {};
  }

  function startEditing(id: string): void {
    reset();
    editingId.value = id;
  }

  function startAdding(): void {
    reset();
    adding.value = true;
  }

  function create(value: CadenceDraft): void {
    router.post(
      route('settings.cadences.store'),
      { ...value },
      {
        ...visitOptions,
        onSuccess: reset,
      },
    );
  }

  function update(cadence: CadenceRow, value: CadenceDraft): void {
    router.patch(
      route('settings.cadences.update', cadence.id),
      { ...value },
      { ...visitOptions, onSuccess: reset },
    );
  }

  function destroy(cadence: CadenceRow): void {
    router.delete(route('settings.cadences.destroy', cadence.id), visitOptions);
  }

  return {
    editingId,
    adding,
    processing,
    errors,
    reset,
    startEditing,
    startAdding,
    create,
    update,
    destroy,
  };
}

export function prefillFrom(cadences: CadenceRow[]): CadenceDraft {
  const latest = [...cadences].sort((a, b) => a.start_date.localeCompare(b.start_date)).at(-1);

  if (latest) {
    const [year, month, day] = latest.end_date.split('-').map(Number) as [number, number, number];
    const lastDay = new Date(Date.UTC(year + 1, month, 0)).getUTCDate();
    const end = new Date(Date.UTC(year + 1, month - 1, Math.min(day, lastDay)));

    return {
      start_date: addDaysIso(latest.end_date, 1),
      end_date: end.toISOString().slice(0, 10),
    };
  }

  return { start_date: '', end_date: '' };
}
