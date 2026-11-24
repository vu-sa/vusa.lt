<template>
  <div class="flex flex-col gap-7" data-slot="ornament-looks">
    <div v-for="row in rows" :key="row.look" :data-look="row.look">
      <p class="u-eyebrow mb-2">
        {{ $t(`season.tree.look_${row.look}`) }}
      </p>
      <div class="grid grid-cols-5 gap-1.5" role="radiogroup" :aria-label="$t(`season.tree.look_${row.look}`)">
        <button
          v-for="option in row.options"
          :key="option"
          type="button"
          role="radio"
          :aria-checked="row.value === option"
          :aria-disabled="!isAllowed(row.look, option) || undefined"
          :aria-label="optionLabel(row.look, option)"
          :data-option="option"
          :data-locked="!isAllowed(row.look, option) || undefined"
          :class="[
            'relative flex aspect-square items-center justify-center border p-1 transition-colors',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
            !isAllowed(row.look, option)
              ? 'cursor-not-allowed border-dashed border-border bg-muted/40'
              : row.value === option ? 'border-brand bg-brand/5' : 'border-border bg-background hover:border-foreground/40',
          ]"
          @click="pick(row.look, option)"
        >
          <span :class="['flex size-full items-center justify-center', isAllowed(row.look, option) ? undefined : 'opacity-55']">
            <OrnamentPreview v-if="row.look === 'finish'" :kind :color :finish="option as OrnamentFinish" class="size-full" />
            <svg v-else viewBox="-12 -2 24 44" class="h-full" aria-hidden="true">
              <path d="M-12 2Q0 0 12 3" fill="none" style="stroke: var(--season-bark)" stroke-width="2" />
              <OrnamentString :from="{ x: 0, y: 1.6 }" :to="{ x: 0, y: 44 }" :cord="option as OrnamentCord" />
            </svg>
          </span>
          <Lock v-if="!isAllowed(row.look, option)" class="absolute top-0.5 right-0.5 size-3 text-muted-foreground" aria-hidden="true" />
        </button>
      </div>
      <p class="mt-1.5 min-h-4 text-xs text-muted-foreground" aria-live="polite" data-slot="ornament-look-note">
        <template v-if="tapped[row.look]">
          <span class="font-semibold text-foreground">{{ $t(`season.tree.${row.look}_${tapped[row.look]}`) }}</span>
          · {{ tierText(tierOf(row.look, tapped[row.look]!)) }}
        </template>
        <template v-else>
          {{ $t(`season.tree.${row.look}_${row.value}`) }}
        </template>
      </p>
    </div>

    <!-- Exactly what is still missing, so a locked look is never a mystery. -->
    <div v-if="rewards" class="border-t border-border pt-4" data-slot="ornament-rewards">
      <p class="u-eyebrow mb-2">
        {{ $t('season.tree.rewards_title') }}
      </p>
      <ul class="flex flex-col gap-2 text-xs">
        <li v-for="tier in (['personal', 'padalinys'] as const)" :key="tier" class="flex items-start gap-2" :data-tier="tier">
          <component
            :is="rewards[tier].unlocked ? LockOpen : Lock"
            :class="['mt-px size-3.5 shrink-0', rewards[tier].unlocked ? 'text-status-success' : 'text-muted-foreground']"
            aria-hidden="true"
          />
          <span>{{ tierText(tier) }}</span>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Lock, LockOpen } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, reactive } from 'vue';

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
import type { AllowedLooks, SeasonRewardsData } from '../live/types';
import OrnamentPreview from './OrnamentPreview.vue';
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

const rows = computed(() => [
  // Only the VU SA cut-outs come in other materials.
  ...(isLogoKind(props.kind) ? [{ look: 'finish' as const, options: FINISHES, value: finish.value }] : []),
  { look: 'cord' as const, options: CORDS, value: cord.value },
]);

const isAllowed = (look: Look, option: string) => (props.allowed[look] as string[]).includes(option);

const pick = (look: Look, option: string) => {
  if (!isAllowed(look, option)) {
    tapped[look] = option;
    return;
  }
  tapped[look] = undefined;
  if (look === 'finish') {
    finish.value = option as OrnamentFinish;
  }
  else {
    cord.value = option as OrnamentCord;
  }
};

const tierText = (tier: PremiumTier) => tierTextFor(tier, props.rewards);

const optionLabel = (look: Look, option: string) => {
  const name = $t(`season.tree.${look}_${option}`);
  return isAllowed(look, option) ? name : `${name}. ${tierText(tierOf(look, option))}`;
};
</script>
