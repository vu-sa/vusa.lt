<template>
  <TooltipProvider :delay-duration="150">
    <div class="flex min-h-0 flex-col gap-3" data-slot="ornament-chooser">
      <div class="-mr-2 flex min-h-0 flex-col gap-8 pr-2 md:flex-1 md:overflow-y-auto" data-slot="ornament-collection">
        <section v-for="category in categories" :key="category.key" :data-category="category.key">
          <h3 class="mb-3 text-xs font-semibold">
            {{ $t(`season.tree.category_${category.key}`) }}
          </h3>

          <div
            class="grid grid-cols-[repeat(auto-fill,minmax(4.25rem,1fr))] gap-2"
            :role="category.hasChoices ? 'radiogroup' : undefined"
            :aria-label="category.hasChoices ? $t(`season.tree.category_${category.key}`) : undefined"
          >
            <template v-for="tile in category.tiles" :key="tile.key">
              <Tooltip v-if="tile.kind !== null">
                <TooltipTrigger as-child>
                  <button
                    type="button"
                    role="radio"
                    :aria-checked="kind === tile.kind"
                    :aria-label="ornamentText(tile.kind, 'kind')"
                    :data-kind="tile.kind"
                    :class="[
                      'relative aspect-square border p-1.5 transition-colors',
                      'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                      kind === tile.kind ? 'border-brand bg-brand/5' : 'border-border bg-background hover:border-foreground/40',
                    ]"
                    @click="choose(tile.kind)"
                  >
                    <OrnamentPreview :kind="tile.kind" :color :second-color="secondColor" class="size-full" />
                  </button>
                </TooltipTrigger>
                <TooltipContent class="max-w-56">
                  {{ ornamentText(tile.kind, 'kind') }}
                </TooltipContent>
              </Tooltip>
              <div
                v-else
                class="flex aspect-square flex-col items-center justify-center gap-1 border border-dashed border-border bg-muted/40 p-1 text-center text-xs text-muted-foreground"
              >
                <template v-if="tile.opensAt">
                  <Lock class="size-3.5" aria-hidden="true" />
                  <time :datetime="tile.opensAt" class="first-letter:uppercase">{{ formatDate(tile.opensAt, { format: 'short', locale: getActiveLanguage() }) }}</time>
                </template>
                <span v-else>{{ $t('season.tree.coming_soon') }}</span>
              </div>
            </template>
          </div>
        </section>
      </div>
    </div>
  </TooltipProvider>
</template>

<script setup lang="ts">
import { Lock } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { formatDate } from '@/Utils/dateTime';

import type { AdventDoorData } from '../live/types';
import { useOrnamentText } from '../ornament/ornamentText';
import { ORNAMENT_CATEGORIES, type OrnamentKind } from '../ornament/types';
import OrnamentPreview from './OrnamentPreview.vue';

const props = defineProps<{
  allowedKinds: OrnamentKind[];
  color: string | null;
  secondColor?: string | null;
  doors?: AdventDoorData[];
}>();

const kind = defineModel<OrnamentKind>('kind', { required: true });
const ornamentText = useOrnamentText();
const isAllowed = (option: OrnamentKind) => props.allowedKinds.includes(option);

interface Tile {
  key: string | number;
  kind: OrnamentKind | null;
  opensAt: string | null;
}

const categories = computed(() => {
  const groups: { key: string; tiles: Tile[] }[] = ORNAMENT_CATEGORIES.map(category => ({
    key: category.key,
    tiles: category.kinds.filter(isAllowed).map(option => ({ key: option, kind: option, opensAt: null })),
  }));

  if (props.doors) {
    const tiles = props.doors.flatMap((door): Tile[] => {
      if (door.empty || !door.opened) {
        return [{ key: door.day, kind: null, opensAt: door.empty ? null : door.opensAt }];
      }

      return door.kind && isAllowed(door.kind) ? [{ key: door.day, kind: door.kind, opensAt: null }] : [];
    });
    groups.push({ key: 'historic', tiles });
  }

  return groups.map(group => ({ ...group, hasChoices: group.tiles.some(tile => tile.kind !== null) }));
});
const choose = (option: OrnamentKind | null) => {
  if (option !== null) {
    kind.value = option;
  }
};
</script>
