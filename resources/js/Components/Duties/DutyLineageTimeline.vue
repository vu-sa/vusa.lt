<template>
  <DatedTimeline v-slot="{ event }" :events :until="(event) => event.kind === 'rename'">
    <p v-if="event.kind === 'rename'" class="mt-0.5 text-sm">
      {{ $t('Vadinosi') }} „{{ event.name }}“
    </p>

    <template v-else>
      <p class="mt-0.5 text-sm">
        {{ headline(event) }}
      </p>
      <ul class="mt-1">
        <li
          v-for="linked in event.duties"
          :key="linked.link_id"
          class="flex min-h-11 flex-wrap items-center justify-between gap-x-2"
        >
          <Link
            :href="route('duties.show', linked.id)"
            class="min-w-0 font-medium break-words hover:underline"
          >
            <InflectedDutyName :name="linked.name ?? ''" />
            <span v-if="linked.institution_name" class="font-normal text-muted-foreground">
              · {{ linked.institution_name }}</span
            >
          </Link>
          <span class="flex flex-wrap items-center gap-1">
            <StatusBadge v-if="!linked.is_active" :status="archivedStatus" />
            <Button
              v-if="linked.can_fold"
              size="sm"
              variant="ghost"
              voice="sentence"
              class="u-touch"
              :disabled="Boolean(linked.fold_blocked_reason)"
              :aria-describedby="
                linked.fold_blocked_reason ? `fold-blocked-${linked.link_id}` : undefined
              "
              data-testid="lineage-fold"
              @click="emit('fold', linked)"
            >
              <Merge class="size-4" aria-hidden="true" />
              {{ $t('Tai buvo tik pervadinimas') }}
            </Button>
            <Button
              v-if="canManage && event.kind === 'took_over'"
              size="sm"
              variant="ghost"
              voice="sentence"
              class="u-touch"
              :aria-label="`${$t('forms.history_remove.action')}: ${linked.name}`"
              data-testid="lineage-unlink"
              @click="unlinkTarget = linked"
            >
              <X class="size-4" aria-hidden="true" />
              <span class="hidden sm:inline">{{ $t('forms.history_remove.action') }}</span>
            </Button>
          </span>
          <p
            v-if="linked.can_fold && linked.fold_blocked_reason"
            :id="`fold-blocked-${linked.link_id}`"
            class="w-full pb-2 text-xs text-muted-foreground"
            data-testid="lineage-fold-blocked"
          >
            {{ linked.fold_blocked_reason }}
          </p>
        </li>
      </ul>
    </template>
  </DatedTimeline>

  <ConfirmDialog
    :open="unlinkTarget !== null"
    :title="$t('forms.history_remove.title', { name: unlinkTarget?.name ?? '' })"
    :description="$t('dutiables.lineage.unlink_description')"
    :confirm-label="$t('common.remove')"
    destructive
    @update:open="!$event && (unlinkTarget = null)"
    @confirm="confirmUnlink"
  />
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Merge, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import { ConfirmDialog, DatedTimeline, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { archivedStatus } from '@/Constants/statusIcons';

import InflectedDutyName from './InflectedDutyName.vue';

export interface LineageLinkedDuty {
  id: string;
  link_id: number;
  name: string | null;
  is_active: boolean;
  institution_name: string | null;
  can_fold?: boolean;
  fold_blocked_reason?: string | null;
}

export type DutyLineageEvent =
  | { kind: 'rename'; date: string; name: string | null }
  | { kind: 'took_over' | 'handed_over'; date: string; duties: LineageLinkedDuty[] };

defineProps<{ events: DutyLineageEvent[]; canManage: boolean }>();
const emit = defineEmits<{ unlink: [duty: LineageLinkedDuty]; fold: [duty: LineageLinkedDuty] }>();

const unlinkTarget = ref<LineageLinkedDuty | null>(null);

function confirmUnlink(): void {
  const linked = unlinkTarget.value;
  unlinkTarget.value = null;

  if (linked) {
    emit('unlink', linked);
  }
}

// Merge or split is read from how many duties share the day, never stored.
const headline = (event: Extract<DutyLineageEvent, { duties: LineageLinkedDuty[] }>) => {
  const several = event.duties.length > 1;

  return event.kind === 'took_over'
    ? several
      ? $t('Sujungta iš šių pareigybių:')
      : $t('Perėmė darbą iš')
    : several
      ? $t('Padalinta į šias pareigybes:')
      : $t('Darbą perėmė');
};
</script>
