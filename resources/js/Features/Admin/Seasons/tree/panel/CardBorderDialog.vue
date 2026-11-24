<template>
  <Dialog v-model:open="open">
    <DialogContent class="sm:max-w-md" data-slot="card-border-dialog">
      <DialogHeader>
        <DialogTitle>{{ $t('season.tree.look_border') }}</DialogTitle>
        <DialogDescription>{{ $t('season.tree.border_description') }}</DialogDescription>
      </DialogHeader>

      <div class="grid grid-cols-3 gap-2 sm:grid-cols-5" role="radiogroup" :aria-label="$t('season.tree.look_border')">
        <button
          v-for="option in BORDERS"
          :key="option"
          type="button"
          role="radio"
          :aria-checked="border === option"
          :aria-disabled="!allowed.includes(option) || undefined"
          :aria-label="allowed.includes(option) ? $t(`season.tree.border_${option}`) : `${$t(`season.tree.border_${option}`)}. ${tierText(tierOf('border', option), rewards)}`"
          :data-option="option"
          :data-locked="!allowed.includes(option) || undefined"
          :class="[
            'relative flex aspect-square items-center justify-center border p-1.5 transition-colors',
            'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
            !allowed.includes(option)
              ? 'cursor-not-allowed border-dashed border-border bg-muted/40'
              : border === option ? 'border-brand bg-brand/5' : 'border-border bg-background hover:border-foreground/40',
          ]"
          @click="pick(option)"
        >
          <!-- A tiny card: its frame colour and the band across its top. -->
          <span
            :class="['flex w-full flex-col border bg-popover', allowed.includes(option) ? undefined : 'opacity-55']"
            :style="{ borderColor: CARD_FRAME[option] }"
          >
            <CardBand :border="option" class="block h-2! w-full" />
            <span class="m-1 h-0.5 w-3/4 bg-muted-foreground/40" />
            <span class="mx-1 mb-1 h-0.5 w-1/2 bg-muted-foreground/30" />
          </span>
          <Lock v-if="!allowed.includes(option)" class="absolute top-0.5 right-0.5 size-3 text-muted-foreground" aria-hidden="true" />
        </button>
      </div>

      <p class="min-h-8 text-xs text-muted-foreground" aria-live="polite" data-slot="card-border-note">
        <template v-if="tapped">
          <span class="font-semibold text-foreground">{{ $t(`season.tree.border_${tapped}`) }}</span>
          · {{ tierText(tierOf('border', tapped), rewards) }}
        </template>
        <template v-else>
          {{ $t(`season.tree.border_${border}`) }}
        </template>
      </p>

      <DialogFooter>
        <Button variant="outline" size="sm" voice="sentence" data-slot="card-border-done" @click="open = false">
          {{ $t('season.tree.border_done') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { Lock } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';

import type { SeasonRewardsData } from '../live/types';
import CardBand from '../ornament/CardBand.vue';
import { BORDERS, CARD_FRAME, tierOf, type CardBorder } from '../ornament/premium';
import { tierText } from './tierText';

const props = defineProps<{
  allowed: CardBorder[];
  rewards: SeasonRewardsData | null;
}>();

const open = defineModel<boolean>('open', { required: true });
const border = defineModel<CardBorder>('border', { required: true });

/** A locked border last tapped: it says what is still missing instead of being picked. */
const tapped = ref<CardBorder | null>(null);

watch(open, () => {
  tapped.value = null;
});

const pick = (option: CardBorder) => {
  if (!props.allowed.includes(option)) {
    tapped.value = option;
    return;
  }
  tapped.value = null;
  border.value = option;
};
</script>
