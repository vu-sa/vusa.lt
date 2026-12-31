<template>
  <p
    v-if="hasStudentNumber(...texts)"
    class="flex gap-1.5 text-xs text-status-attention"
    role="status"
    data-testid="student-number-warning"
  >
    <TriangleAlert class="mt-px size-3.5 shrink-0" aria-hidden="true" />
    {{ $t('agenda_templates.ui.student_number') }}
  </p>
</template>

<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue';

import { hasStudentNumber } from '@/Utils/studentNumber';

/** For texts of an item that is not private. Never blocks saving: a seven-digit number can be something else. */
defineProps<{ texts: Array<string | null | undefined> }>();
</script>
