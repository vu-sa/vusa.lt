<template>
  <div class="flex min-h-0 flex-col gap-5" data-slot="ornament-customizer">
    <div class="flex shrink-0 flex-col gap-3">
      <!-- Hung from the Pradžia hero's fir bough on its own string, so the string length reads at a glance. -->
      <div
        class="mx-auto h-56 w-full max-w-96 overflow-hidden border border-border bg-background"
        data-slot="ornament-customizer-preview"
      >
        <!-- Slice, so the bough always runs out past the left edge instead of ending in mid-air. -->
        <svg
          viewBox="-136 -22 272 172"
          preserveAspectRatio="xMidYMin slice"
          class="h-full w-full"
          aria-hidden="true"
        >
          <g :transform="BOUGH_PLACEMENT">
            <FirBough />
          </g>
          <TreeOrnament
            :anchor="{ x: 0, y: 0 }"
            :thread="stringLength"
            :kind
            :color="color ?? BULB_SWATCHES[0]"
            :second-color="secondColor ?? undefined"
            :finish
            :cord
            :spin="0.5"
            :radius="kind === 'straw-garden' ? 29 : 32"
          />
        </svg>
      </div>
      <div class="min-w-0">
        <p class="font-semibold">
          {{ ornamentText(kind, 'kind') }}
        </p>
        <p class="mt-1 text-sm text-muted-foreground">
          {{ ornamentText(kind, 'desc') }}
        </p>
      </div>
    </div>

    <!-- The controls scroll under the preview on wide screens. -->
    <div
      class="-mx-2 flex flex-col gap-7 px-2 md:u-scrollbar-thin md:min-h-0 md:flex-1 md:overflow-y-scroll"
      data-slot="ornament-controls"
    >
      <div v-if="kind === 'bulb-vusa'" data-slot="vusa-bauble-colors">
        <p class="u-eyebrow mb-2">
          {{ $t('season.tree.color') }}
        </p>
        <BulbSwatches
          v-model="color"
          :label="$t('season.tree.color')"
          :swatches="VUSA_BAUBLE.map((way) => way.glass)"
          :marks="Object.fromEntries(VUSA_BAUBLE.map((way) => [way.glass, way.seal]))"
          :custom="false"
        />
      </div>
      <div v-else-if="kind === 'bulb'" class="flex flex-col gap-4" data-slot="bulb-colors">
        <div>
          <p class="u-eyebrow mb-2">
            {{ $t('season.tree.color') }}
          </p>
          <BulbSwatches v-model="color" :label="$t('season.tree.color')" />
        </div>
        <div v-if="!isRainbowBulb(color)" data-slot="bulb-second-color">
          <p class="u-eyebrow mb-2">
            {{ $t('season.tree.second_color') }}
          </p>
          <BulbSwatches
            v-model="secondColor"
            :label="$t('season.tree.second_color')"
            :swatches="BULB_SOLID_SWATCHES"
            optional
          />
        </div>
      </div>

      <div>
        <p class="u-eyebrow mb-3">
          {{ $t('season.tree.string') }}
        </p>
        <Slider
          :model-value="[stringLength]"
          :min="STRING_LENGTH.min"
          :max="STRING_LENGTH.max"
          :step="2"
          :aria-label="$t('season.tree.string')"
          @update:model-value="(value) => value?.[0] !== undefined && (stringLength = value[0])"
        />
      </div>

      <OrnamentLooks
        v-model:finish="finish"
        v-model:cord="cord"
        :kind
        :color
        :allowed="allowedLooks"
        :rewards
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { watch } from 'vue';

import { Slider } from '@/Components/ui/slider';

import { along, STEM_BEND } from '../../advent/firBough';
import FirBough from '../../advent/FirBough.vue';
import type { AllowedLooks, SeasonRewardsData } from '../live/types';
import { useOrnamentText } from '../ornament/ornamentText';
import type { OrnamentCord, OrnamentFinish } from '../ornament/premium';
import { STRING_LENGTH } from '../ornament/stringPhysics';
import TreeOrnament from '../ornament/TreeOrnament.vue';
import {
  BULB_SOLID_SWATCHES,
  BULB_SWATCHES,
  isRainbowBulb,
  VUSA_BAUBLE,
  type OrnamentKind,
} from '../ornament/types';
import BulbSwatches from './BulbSwatches.vue';
import OrnamentLooks from './OrnamentLooks.vue';

const ornamentText = useOrnamentText();

defineProps<{
  kind: OrnamentKind;
  allowedLooks: AllowedLooks;
  rewards: SeasonRewardsData | null;
}>();

const finish = defineModel<OrnamentFinish>('finish', { required: true });
const cord = defineModel<OrnamentCord>('cord', { required: true });

const color = defineModel<string | null>('color', { required: true });
const secondColor = defineModel<string | null>('secondColor', { required: true });
const stringLength = defineModel<number>('stringLength', { required: true });

watch(color, (value) => {
  if (isRainbowBulb(value)) {
    secondColor.value = null;
  }
});

// Mirrored like the hero's, and moved so the string leaves the stem at the origin.
const [hangX, hangY] = along(STEM_BEND, 0.72);
const BOUGH_PLACEMENT = `scale(0.8) translate(${hangX} ${-hangY}) scale(-1 1)`;
</script>
