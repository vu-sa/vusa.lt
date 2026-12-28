<template>
  <div
    v-if="rows.length > 0 || visibleTiers.length > 0"
    class="flex flex-col gap-7"
    data-slot="ornament-looks"
  >
    <div v-for="row in rows" :key="row.look" :data-look="row.look">
      <p class="u-eyebrow mb-2">
        {{ $t(`season.tree.look_${row.look}`) }}
      </p>
      <div class="grid grid-cols-5 gap-1.5" :aria-label="$t(`season.tree.look_${row.look}`)">
        <button
          v-for="option in row.options"
          :key="option"
          type="button"
          :aria-pressed="row.value === option"
          :aria-disabled="!isAllowed(row.look, option) || undefined"
          :aria-label="optionLabel(row.look, option)"
          :data-option="option"
          :data-locked="!isAllowed(row.look, option) || undefined"
          :class="[
            'relative flex aspect-square items-center justify-center border p-1 transition-colors',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
            !isAllowed(row.look, option)
              ? 'cursor-pointer border-dashed border-border bg-muted/40 hover:border-foreground/30'
              : row.value === option
                ? 'border-brand bg-brand/5'
                : 'border-border bg-background hover:border-foreground/40',
          ]"
          @click="pick(row.look, option)"
        >
          <span
            :class="[
              'flex size-full items-center justify-center',
              isAllowed(row.look, option) ? undefined : 'opacity-55',
            ]"
          >
            <OrnamentPreview
              v-if="row.look === 'finish'"
              :kind
              :color
              :finish="option as OrnamentFinish"
              class="size-full"
            />
            <svg v-else viewBox="-12 -2 24 44" class="h-full" aria-hidden="true">
              <path
                d="M-12 2Q0 0 12 3"
                fill="none"
                style="stroke: var(--season-bark)"
                stroke-width="2"
              />
              <OrnamentString
                :from="{ x: 0, y: 1.6 }"
                :to="{ x: 0, y: 44 }"
                :cord="option as OrnamentCord"
              />
            </svg>
          </span>
          <Lock
            v-if="!isAllowed(row.look, option)"
            class="absolute top-0.5 right-0.5 size-3 text-muted-foreground"
            aria-hidden="true"
          />
        </button>
      </div>
      <p
        class="mt-1.5 min-h-4 text-xs text-muted-foreground"
        aria-live="polite"
        data-slot="ornament-look-note"
      >
        <template v-if="tapped[row.look]">
          <span class="font-semibold text-foreground">{{
            $t(`season.tree.${row.look}_${tapped[row.look]}`)
          }}</span>
          · {{ tierText(tierOf(row.look, tapped[row.look]!)) }}
          <TierTasksLink :tier="tierOf(row.look, tapped[row.look]!)" :rewards plain />
        </template>
        <template v-else>
          {{ $t(`season.tree.${row.look}_${row.value}`) }}
        </template>
      </p>
    </div>

    <!-- Exactly what is still missing, so a locked look is never a mystery. -->
    <div
      v-if="rewards && visibleTiers.length > 0"
      class="border-t border-border pt-4"
      data-slot="ornament-rewards"
    >
      <p class="u-eyebrow mb-2">
        {{ $t('season.tree.rewards_title') }}
      </p>
      <ul class="flex flex-col gap-2 text-xs">
        <li
          v-for="tier in visibleTiers"
          :key="tier"
          class="flex items-start gap-2"
          :data-tier="tier"
        >
          <component
            :is="rewards[tier].unlocked ? LockOpen : Lock"
            :class="[
              'mt-px size-3.5 shrink-0',
              rewards[tier].unlocked ? 'text-status-success' : 'text-muted-foreground',
            ]"
            aria-hidden="true"
          />
          <div class="flex flex-col gap-0.5">
            <span>{{ tierText(tier) }}</span>
            <TierTasksLink :tier :rewards />
          </div>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Lock, LockOpen } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, reactive } from 'vue';

import type { AllowedLooks, SeasonRewardsData } from '../live/types';
import OrnamentString from '../ornament/OrnamentString.vue';
import {
  CORDS,
  FINISHES,
  tierOf,
  type OrnamentCord,
  type OrnamentFinish,
  type PremiumTier,
} from '../ornament/premium';
import { isLogoKind, type OrnamentKind } from '../ornament/types';
import OrnamentPreview from './OrnamentPreview.vue';
import TierTasksLink from './TierTasksLink.vue';
import { tierText as tierTextFor } from './tierText';

type Look = 'finish' | 'cord';

const props = defineProps<{
  kind: OrnamentKind;
  color: string | null;
  allowed: AllowedLooks;
  /** Absent on an old tree. */
  rewards: SeasonRewardsData | null;
}>();

const finish = defineModel<OrnamentFinish>('finish', { required: true });
const cord = defineModel<OrnamentCord>('cord', { required: true });

/** The locked look last tapped in each row: on touch there is no hover to say who it is for. */
const tapped = reactive<Partial<Record<Look, string>>>({});

const isAllowed = (look: Look, option: string) =>
  (props.allowed[look] as string[]).includes(option);

/** Hide representational categories when the viewer holds no counted duties for them (unless already unlocked). */
const isCategoryReachable = (tier: PremiumTier): boolean => {
  if (tier === 'everyone' || !props.rewards) {
    return true;
  }
  if (tier === 'personal') {
    return props.rewards.personal.unlocked || props.rewards.personal.total > 0;
  }
  return props.rewards.padalinys.unlocked || props.rewards.padalinys.tenants.length > 0;
};

const visibleOptions = <T extends string>(look: Look, options: readonly T[]): T[] =>
  options.filter((option) => isAllowed(look, option) || isCategoryReachable(tierOf(look, option)));

const visibleTiers = computed(() =>
  (['personal', 'padalinys'] as const).filter(isCategoryReachable),
);

const rows = computed(() => {
  const list: { look: Look; options: readonly string[]; value: string }[] = [];
  if (isLogoKind(props.kind)) {
    const finishes = visibleOptions('finish', FINISHES);
    if (finishes.length > 1) {
      list.push({ look: 'finish', options: finishes, value: finish.value });
    }
  }
  const cords = visibleOptions('cord', CORDS);
  if (cords.length > 1) {
    list.push({ look: 'cord', options: cords, value: cord.value });
  }
  return list;
});

const pick = (look: Look, option: string) => {
  if (!isAllowed(look, option)) {
    tapped[look] = option;
    return;
  }
  tapped[look] = undefined;
  if (look === 'finish') {
    finish.value = option as OrnamentFinish;
  } else {
    cord.value = option as OrnamentCord;
  }
};

const tierText = (tier: PremiumTier) => tierTextFor(tier, props.rewards);

const optionLabel = (look: Look, option: string) => {
  const name = $t(`season.tree.${look}_${option}`);
  return isAllowed(look, option) ? name : `${name}. ${tierText(tierOf(look, option))}`;
};
</script>
