<template>
  <DatedTimeline v-slot="{ event }" :events>
    <p class="mt-0.5 text-sm">
      {{
        event.kind === 'took_over'
          ? $t('institutions.succession.took_over')
          : $t('institutions.succession.handed_over')
      }}
    </p>
    <ul class="mt-1">
      <li
        v-for="linked in event.institutions"
        :key="linked.link_id"
        class="flex min-h-11 flex-wrap items-center justify-between gap-x-2"
      >
        <Link
          :href="route('institutions.show', linked.id)"
          class="min-w-0 font-medium break-words hover:underline"
        >
          {{ linked.name }}
        </Link>
        <span class="flex items-center gap-1">
          <StatusBadge v-if="!linked.is_active" :status="archivedStatus" />
          <Button
            v-if="canManage && event.kind === 'took_over'"
            size="sm"
            variant="ghost"
            voice="sentence"
            class="u-touch"
            :aria-label="`${$t('forms.history_remove.action')}: ${linked.name}`"
            data-testid="succession-unlink"
            @click="unlinkTarget = linked"
          >
            <X class="size-4" aria-hidden="true" />
            <span class="hidden sm:inline">{{ $t('forms.history_remove.action') }}</span>
          </Button>
        </span>
      </li>
    </ul>
  </DatedTimeline>

  <ConfirmDialog
    :open="unlinkTarget !== null"
    :title="$t('forms.history_remove.title', { name: unlinkTarget?.name ?? '' })"
    :description="$t('institutions.succession.unlink_description')"
    :confirm-label="$t('common.remove')"
    destructive
    @update:open="!$event && (unlinkTarget = null)"
    @confirm="confirmUnlink"
  />
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import { ConfirmDialog, DatedTimeline, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { archivedStatus } from '@/Constants/statusIcons';
import type { InstitutionSuccessionEvent, LinkedInstitution } from '@/Types/InstitutionPage';

defineProps<{ events: InstitutionSuccessionEvent[]; canManage: boolean }>();
const emit = defineEmits<{ unlink: [institution: LinkedInstitution] }>();

const unlinkTarget = ref<LinkedInstitution | null>(null);

function confirmUnlink(): void {
  const linked = unlinkTarget.value;
  unlinkTarget.value = null;

  if (linked) {
    emit('unlink', linked);
  }
}
</script>
