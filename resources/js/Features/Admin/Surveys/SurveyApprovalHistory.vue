<template>
  <div class="max-w-3xl space-y-8" data-slot="survey-approval-history">
    <section
      v-if="currentApprovals.length > 0"
      class="space-y-3"
      data-testid="approval-current-round"
    >
      <h3 class="text-xs u-caps text-muted-foreground">
        {{ $t('surveys.approval.current_round') }}
      </h3>
      <ul class="divide-y divide-border border-y border-border">
        <li
          v-for="approval in currentApprovals"
          :key="approval.id"
          class="flex items-start gap-3 py-4"
        >
          <UserAvatar
            v-if="approval.user"
            :user="approval.user"
            size="sm"
            class="mt-0.5 shrink-0"
          />
          <div class="min-w-0 flex-1 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-sm font-semibold text-foreground">
                {{ approval.user?.name ?? '—' }}
              </span>
              <StatusBadge :status="approvalDecisionStatuses[approval.decision]" />
              <span v-if="approval.created_at" class="text-xs text-muted-foreground tabular-nums">
                {{ formatDateTime(approval.created_at) }}
              </span>
            </div>
            <p v-if="approval.notes" class="text-sm whitespace-pre-line text-foreground">
              {{ approval.notes }}
            </p>
          </div>
        </li>
      </ul>
    </section>

    <section
      v-if="revertedApprovals.length > 0"
      class="space-y-3"
      data-testid="approval-earlier-rounds"
    >
      <h3 class="text-xs u-caps text-muted-foreground">
        {{ $t('surveys.approval.earlier_rounds') }}
      </h3>
      <ul class="divide-y divide-border border-y border-border">
        <li
          v-for="approval in revertedApprovals"
          :key="approval.id"
          class="flex items-start gap-3 py-4 text-muted-foreground"
        >
          <UserAvatar
            v-if="approval.user"
            :user="approval.user"
            size="sm"
            class="mt-0.5 shrink-0"
          />
          <div class="min-w-0 flex-1 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-sm font-medium text-muted-foreground">
                {{ approval.user?.name ?? '—' }}
              </span>
              <StatusBadge :status="approvalDecisionStatuses[approval.decision]" />
              <Badge variant="secondary">
                {{ $t('surveys.approval.reverted_label') }}
              </Badge>
              <span v-if="approval.created_at" class="text-xs text-muted-foreground tabular-nums">
                {{ formatDateTime(approval.created_at) }}
              </span>
            </div>
            <p v-if="approval.notes" class="text-sm whitespace-pre-line text-muted-foreground">
              {{ approval.notes }}
            </p>
            <p v-if="approval.reversion_notes" class="text-xs text-muted-foreground">
              {{ approval.reversion_notes }}
            </p>
          </div>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { StatusBadge } from '@/Components/Patterns';
import { Badge } from '@/Components/ui/badge';
import { approvalDecisionStatuses } from '@/Constants/statusIcons';
import { formatDateTime } from '@/Utils/dateTime';

import type { SurveyApproval } from './types';

const props = defineProps<{
  approvals: SurveyApproval[];
}>();

const currentApprovals = computed(() =>
  props.approvals.filter((approval) => approval.reverted_at === null),
);
const revertedApprovals = computed(() =>
  props.approvals.filter((approval) => approval.reverted_at !== null),
);
</script>
