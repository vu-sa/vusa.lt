<template>
  <DatedTimeline v-slot="{ event }" :events>
    <p class="mt-0.5 text-sm">
      {{ event.kind === 'took_over' ? $t('institutions.succession.took_over') : $t('institutions.succession.handed_over') }}
    </p>
    <ul class="mt-1">
      <li v-for="linked in event.institutions" :key="linked.link_id" class="flex min-h-11 flex-wrap items-center justify-between gap-x-2">
        <Link :href="route('institutions.show', linked.id)" class="min-w-0 font-medium break-words hover:underline">
          {{ linked.name }}
        </Link>
        <span class="flex items-center gap-1">
          <StatusBadge v-if="!linked.is_active" :status="archivedStatus" />
          <Button
            v-if="canManage && event.kind === 'took_over'"
            size="sm"
            variant="ghost"
            class="u-touch"
            :aria-label="`${$t('Atsieti')}: ${linked.name}`"
            data-testid="succession-unlink"
            @click="emit('unlink', linked)"
          >
            <X class="size-4" aria-hidden="true" />
          </Button>
        </span>
      </li>
    </ul>
  </DatedTimeline>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { X } from '@lucide/vue';

import { DatedTimeline, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { archivedStatus } from '@/Constants/statusIcons';
import type { InstitutionSuccessionEvent, LinkedInstitution } from '@/Types/InstitutionPage';

defineProps<{ events: InstitutionSuccessionEvent[]; canManage: boolean }>();
const emit = defineEmits<{ unlink: [institution: LinkedInstitution] }>();
</script>
