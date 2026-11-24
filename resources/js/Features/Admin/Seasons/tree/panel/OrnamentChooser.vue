<template>
  <TooltipProvider :delay-duration="150">
    <div class="flex min-h-0 flex-col gap-3" data-slot="ornament-chooser">
      <!-- On wide screens the collection takes the column's full height and scrolls on its own. -->
      <div class="-mr-2 flex min-h-0 flex-col gap-8 pr-2 md:flex-1 md:overflow-y-auto" data-slot="ornament-collection">
        <section v-for="category in ORNAMENT_CATEGORIES" :key="category.key" :data-category="category.key">
          <h3 class="mb-3 flex items-baseline gap-2 text-xs font-semibold">
            {{ $t(`season.tree.category_${category.key}`) }}
            <span v-if="category.upcoming" class="font-normal text-muted-foreground">{{ $t('season.tree.coming_soon') }}</span>
          </h3>

          <div
            class="grid grid-cols-[repeat(auto-fill,minmax(4.25rem,1fr))] gap-2"
            :role="category.kinds.length > 0 ? 'radiogroup' : undefined"
            :aria-label="$t(`season.tree.category_${category.key}`)"
          >
            <Tooltip v-for="option in category.kinds" :key="option">
              <TooltipTrigger as-child>
                <button
                  type="button"
                  role="radio"
                  :aria-checked="kind === option"
                  :aria-disabled="!isAllowed(option) || undefined"
                  :aria-label="$t(`season.tree.kind_${option}`)"
                  :data-kind="option"
                  :data-locked="!isAllowed(option) || undefined"
                  :class="[
                    'relative aspect-square border p-1.5 transition-colors',
                    'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                    !isAllowed(option)
                      ? 'cursor-not-allowed border-dashed border-border bg-muted/40'
                      : kind === option ? 'border-brand bg-brand/5' : 'border-border bg-background hover:border-foreground/40',
                  ]"
                  @click="choose(option)"
                >
                  <OrnamentPreview :kind="option" :color :second-color="secondColor" :class="['size-full', isAllowed(option) ? undefined : 'opacity-35 grayscale']" />
                  <Lock v-if="!isAllowed(option)" class="absolute top-1 right-1 size-3 text-muted-foreground" aria-hidden="true" />
                </button>
              </TooltipTrigger>
              <TooltipContent class="max-w-56">
                <p class="font-semibold">
                  {{ $t(`season.tree.kind_${option}`) }}
                </p>
                <p v-if="!isAllowed(option)">
                  {{ $t('season.tree.locked_kind') }}
                </p>
              </TooltipContent>
            </Tooltip>

            <!-- Room kept for ornaments still being drawn. -->
            <span
              v-for="slot in category.upcoming ?? 0"
              :key="`upcoming-${slot}`"
              class="flex aspect-square items-center justify-center border border-dashed border-border/70 text-muted-foreground/50"
              aria-hidden="true"
              data-slot="ornament-upcoming"
            >
              <Sparkle class="size-3.5" />
            </span>
          </div>
        </section>
      </div>

      <!-- On touch there is no hover: tapping a locked one says who it is for. -->
      <p v-if="lockedPicked" class="flex items-start gap-1.5 text-xs text-muted-foreground" data-slot="ornament-locked-note" aria-live="polite">
        <Lock class="mt-px size-3.5 shrink-0" aria-hidden="true" />
        {{ $t('season.tree.locked_kind') }}
      </p>
    </div>
  </TooltipProvider>
</template>

<script setup lang="ts">
import { Lock, Sparkle } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';

import { ORNAMENT_CATEGORIES, type OrnamentKind } from '../ornament/types';
import OrnamentPreview from './OrnamentPreview.vue';

const props = defineProps<{
  allowedKinds: OrnamentKind[];
  color: string | null;
  secondColor?: string | null;
}>();

const kind = defineModel<OrnamentKind>('kind', { required: true });

const lockedPicked = ref(false);

const isAllowed = (option: OrnamentKind) => props.allowedKinds.includes(option);

const choose = (option: OrnamentKind) => {
  lockedPicked.value = !isAllowed(option);
  if (!lockedPicked.value) {
    kind.value = option;
  }
};
</script>
