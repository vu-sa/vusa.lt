<template>
  <!-- TooltipProvider renders no element, so as the root it would drop the parent's class. -->
  <div class="flex min-h-0 flex-col gap-3" data-slot="ornament-chooser">
    <TooltipProvider :delay-duration="150">
      <div
        class="-mr-2 flex min-h-0 flex-col gap-8 pr-2 md:u-scrollbar-thin md:flex-1 md:overflow-y-scroll"
        data-slot="ornament-collection"
      >
        <section v-for="category in categories" :key="category.key" :data-category="category.key">
          <h3 class="mb-3 text-xs font-semibold">
            {{ $t(`season.tree.category_${category.key}`) }}
          </h3>

          <div
            class="grid grid-cols-[repeat(auto-fill,minmax(4.25rem,1fr))] gap-2"
            :aria-label="
              category.hasChoices ? $t(`season.tree.category_${category.key}`) : undefined
            "
          >
            <template v-for="tile in category.tiles" :key="tile.key">
              <Tooltip v-if="tile.kind !== null">
                <TooltipTrigger as-child>
                  <button
                    type="button"
                    :aria-pressed="kind === tile.kind"
                    :aria-label="ornamentText(tile.kind, 'kind')"
                    :data-kind="tile.kind"
                    :class="[
                      'relative aspect-square border p-1.5 transition-colors',
                      'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                      kind === tile.kind
                        ? 'border-brand bg-brand/5'
                        : 'border-border bg-background hover:border-foreground/40',
                    ]"
                    @click="choose(tile.kind)"
                  >
                    <OrnamentPreview :kind="tile.kind" :color :second-color class="size-full" />
                  </button>
                </TooltipTrigger>
                <TooltipContent class="max-w-56">
                  {{ ornamentText(tile.kind, 'kind') }}
                </TooltipContent>
              </Tooltip>
              <!-- A shut door whose day has already come leads straight to the advent calendar. -->
              <button
                v-else-if="tile.ready && tile.opensAt"
                type="button"
                class="relative flex aspect-square cursor-pointer flex-col items-center justify-center border border-brand/60 bg-brand/5 p-1 text-center text-foreground transition-colors hover:border-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                data-slot="ornament-ready-door"
                @click="emit('open-calendar')"
              >
                <span class="sr-only"
                  >{{ formatDate(tile.opensAt, { format: 'short', locale: getActiveLanguage() }) }}
                  — {{ $t('season.calendar.open') }}</span
                >
                <Gift class="absolute top-1 right-1 size-3 text-brand" aria-hidden="true" />
                <time
                  :datetime="tile.opensAt"
                  class="flex flex-col items-center leading-none"
                  aria-hidden="true"
                >
                  <span class="text-lg font-bold tabular-nums">{{
                    Number(
                      formatDateWith(
                        tile.opensAt,
                        { day: 'numeric' },
                        { locale: getActiveLanguage() },
                      ),
                    )
                  }}</span>
                  <span class="mt-0.5 text-2xs text-muted-foreground">{{
                    formatDateWith(tile.opensAt, { month: 'long' }, { locale: getActiveLanguage() })
                  }}</span>
                </time>
              </button>
              <!-- A future shut door is a calendar page: its day, and nothing about what is behind it. -->
              <div
                v-else
                class="relative flex aspect-square flex-col items-center justify-center border border-dashed border-border bg-muted/40 p-1 text-center text-muted-foreground"
              >
                <template v-if="tile.opensAt">
                  <Lock class="absolute top-1 right-1 size-3" aria-hidden="true" />
                  <time
                    :datetime="tile.opensAt"
                    :aria-label="
                      formatDate(tile.opensAt, { format: 'short', locale: getActiveLanguage() })
                    "
                    class="flex flex-col items-center leading-none"
                  >
                    <span class="text-lg font-bold text-foreground/70 tabular-nums">{{
                      Number(
                        formatDateWith(
                          tile.opensAt,
                          { day: 'numeric' },
                          { locale: getActiveLanguage() },
                        ),
                      )
                    }}</span>
                    <span class="mt-0.5 text-xs">{{
                      formatDateWith(
                        tile.opensAt,
                        { month: 'long' },
                        { locale: getActiveLanguage() },
                      )
                    }}</span>
                  </time>
                </template>
                <span v-else class="text-xs">{{ $t('season.tree.coming_soon') }}</span>
              </div>
            </template>
          </div>
        </section>
      </div>
    </TooltipProvider>
  </div>
</template>

<script setup lang="ts">
import { Gift, Lock } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { formatDate, formatDateWith } from '@/Utils/dateTime';

import type { AdventDoorData } from '../live/types';
import { useOrnamentText } from '../ornament/ornamentText';
import { ORNAMENT_CATEGORIES, type OrnamentKind } from '../ornament/types';
import OrnamentPreview from './OrnamentPreview.vue';

const props = defineProps<{
  allowedKinds: OrnamentKind[];
  color: string | null;
  secondColor?: string | null;
  doors?: AdventDoorData[];
  now?: number;
}>();

const emit = defineEmits<{ 'open-calendar': [] }>();

const kind = defineModel<OrnamentKind>('kind', { required: true });
const ornamentText = useOrnamentText();
const isAllowed = (option: OrnamentKind) => props.allowedKinds.includes(option);

interface Tile {
  key: string | number;
  kind: OrnamentKind | null;
  opensAt: string | null;
  ready: boolean;
}

const categories = computed(() => {
  const nowMs = props.now ?? Date.now();
  const groups: { key: string; tiles: Tile[] }[] = ORNAMENT_CATEGORIES.map((category) => ({
    key: category.key,
    tiles: category.kinds
      .filter(isAllowed)
      .map((option) => ({ key: option, kind: option, opensAt: null, ready: false })),
  }));

  const tiles = (props.doors ?? []).flatMap((door): Tile[] => {
    if (door.empty || !door.opened) {
      return [
        {
          key: door.day,
          kind: null,
          opensAt: door.empty ? null : door.opensAt,
          ready: !door.empty && Date.parse(door.opensAt) <= nowMs,
        },
      ];
    }

    return door.kind && isAllowed(door.kind)
      ? [{ key: door.day, kind: door.kind, opensAt: null, ready: false }]
      : [];
  });
  const shownKinds = new Set(
    [...groups.flatMap((group) => group.tiles), ...tiles].map((tile) => tile.kind),
  );
  for (const option of props.allowedKinds) {
    if (!shownKinds.has(option)) {
      tiles.push({ key: option, kind: option, opensAt: null, ready: false });
    }
  }
  if (tiles.length > 0) {
    groups.push({ key: 'historic', tiles });
  }

  return groups.map((group) => ({
    ...group,
    hasChoices: group.tiles.some((tile) => tile.kind !== null),
  }));
});
const choose = (option: OrnamentKind | null) => {
  if (option !== null) {
    kind.value = option;
  }
};
</script>
