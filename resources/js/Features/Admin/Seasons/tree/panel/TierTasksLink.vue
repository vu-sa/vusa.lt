<template>
  <Link
    v-if="href"
    :href
    :class="[
      'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
      plain
        ? 'relative whitespace-nowrap underline underline-offset-2 hover:text-foreground pointer-coarse:after:absolute pointer-coarse:after:-inset-x-2 pointer-coarse:after:-inset-y-3'
        : 'inline-flex w-fit items-center gap-1 font-semibold text-brand underline-offset-4 hover:underline pointer-coarse:min-h-11',
    ]"
    :data-tasks-link="tier"
  >
    {{ $t(`season.tree.tier_${tier}_tasks`) }}
    <ArrowRight v-if="!plain" class="size-3.5 shrink-0" aria-hidden="true" />
  </Link>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { TaskActionType } from '@/Types/TaskTypes';

import type { SeasonRewardsData } from '../live/types';
import type { PremiumTier } from '../ornament/premium';

const props = defineProps<{
  tier: PremiumTier;
  rewards: SeasonRewardsData | null | undefined;
  /** Inside running text: underlined, in the text's own colour. */
  plain?: boolean;
}>();

const href = computed(() => {
  const { tier, rewards } = props;
  if (tier === 'everyone' || !rewards || rewards[tier].unlocked) {
    return null;
  }

  const filter = { action_type: TaskActionType.PeriodicityGap };
  if (tier === 'personal') {
    const missing = rewards.personal.green < rewards.personal.total;
    return missing && rewards.tasks.mine ? route('tasks.index', filter) : null;
  }

  return rewards.tasks.padalinys ? route('tasks.summary', filter) : null;
});
</script>
