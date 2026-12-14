import type { InertiaForm } from '@inertiajs/vue3';

import type { AgendaItemFormData } from '@/Composables/useAgendaItemAutosave';
import { createMockForm } from '@/tests/helpers/createMockForm';

/** Typed helper boundary around createMockForm for AgendaItem component tests. */
export function createAgendaItemForm(
  initialData: Partial<AgendaItemFormData> = {},
): InertiaForm<AgendaItemFormData> {
  return createMockForm(initialData) as unknown as InertiaForm<AgendaItemFormData>;
}
