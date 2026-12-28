<template>
  <Dialog :open="ornament !== null" @update:open="(open) => !open && emit('close')">
    <!-- The dialog is the greeting card: it wears the frame its owner picked. -->
    <DialogContent
      close-at="corner"
      :class="[
        'max-h-[94svh] overflow-y-auto border-(--card-frame) pt-0 sm:max-w-4xl',
        shownBorder === 'gilded' ? 'border-3 border-double' : undefined,
      ]"
      :style="{ '--card-frame': CARD_FRAME[shownBorder] }"
      :data-border="shownBorder"
      data-slot="ornament-dialog-view"
    >
      <template v-if="ornament">
        <CardBand
          :border="shownBorder"
          class="-mx-6 block w-[calc(100%+3rem)] border-b border-(--card-frame)/50"
          data-slot="ornament-dialog-band"
        />
        <span
          v-for="corner in CORNERS"
          :key="corner"
          aria-hidden="true"
          :class="['pointer-events-none absolute size-1.5 rotate-45 bg-(--card-frame)', corner]"
        />
        <div class="grid gap-6 md:grid-cols-2">
          <!-- The ornament large, swinging gently on its own string under a fir bough. -->
          <div
            class="ornament-stage relative h-72 overflow-hidden border border-(--card-frame)/50 md:h-full md:min-h-96"
            aria-hidden="true"
          >
            <svg
              viewBox="-70 -14 140 150"
              preserveAspectRatio="xMidYMin meet"
              class="h-full w-full"
            >
              <path
                d="M-80 -10Q-20 -2 0 -4T80 -12"
                fill="none"
                style="stroke: var(--season-bark)"
                stroke-width="3.5"
                stroke-linecap="round"
              />
              <path
                d="M-74 -8l-6 6M-58 -6l-5 7M-40 -5l-4 7M-22 -4l-3 7M22 -5l3 7M40 -7l4 7M58 -9l5 7M74 -11l6 6"
                style="stroke: var(--season-fir-mid)"
                stroke-width="2.4"
                stroke-linecap="round"
              />
              <g class="ornament-swing">
                <TreeOrnament
                  :anchor="{ x: 0, y: -4 }"
                  :thread="Math.min(ornament.string_length, 40)"
                  :kind="ornament.kind"
                  :color="ornament.color ?? undefined"
                  :second-color="ornament.second_color ?? undefined"
                  :finish="ornament.finish"
                  :cord="ornament.cord"
                  :spin="0.5"
                  :radius="40"
                />
              </g>
            </svg>
          </div>

          <div class="flex min-w-0 flex-col gap-4">
            <DialogHeader class="gap-3 text-left">
              <div class="flex items-center gap-3">
                <UserAvatar :user="ornament.user" :size="48" />
                <div class="min-w-0">
                  <DialogTitle class="truncate">
                    {{ own ? $t('season.tree.yours') : ornament.user.name }}
                  </DialogTitle>
                  <p class="text-sm text-muted-foreground">
                    <template v-if="ornament.tenant"> {{ ornament.tenant }} · </template
                    >{{ formatNearDate(ornament.hung_at, { granularity: 'day' }) }}
                  </p>
                </div>
              </div>
              <DialogDescription>
                <span class="font-semibold text-foreground">{{
                  ornamentText(ornament.kind, 'kind')
                }}</span>
                · {{ ornamentText(ornament.kind, 'desc') }}
              </DialogDescription>
            </DialogHeader>

            <!-- Your own greeting is written and its frame picked right here; someone else's is only shown when there is one. -->
            <div v-if="editable || shownGreeting || hiddenNote" data-slot="ornament-dialog-card">
              <form
                v-if="editable"
                class="flex flex-col gap-2 border-t border-(--card-frame)/50 pt-4"
                data-slot="ornament-greeting-form"
                @submit.prevent="save"
              >
                <Label :for="`${uid}-greeting`" class="u-eyebrow">{{
                  $t('season.tree.greeting')
                }}</Label>
                <Textarea
                  :id="`${uid}-greeting`"
                  v-model="text"
                  :maxlength="140"
                  :disabled="saving"
                  rows="3"
                  :resizable="false"
                  class="min-h-20"
                  :placeholder="$t('season.tree.greeting_placeholder')"
                  :aria-describedby="`${uid}-greeting-hint`"
                />
                <p :id="`${uid}-greeting-hint`" class="text-xs text-muted-foreground">
                  {{ $t('season.tree.greeting_hint') }}
                  <span class="tabular-nums">{{ text.length }}/140</span>
                </p>
                <p v-if="hiddenNote" class="text-xs text-muted-foreground">
                  {{ hiddenNote }}
                </p>

                <template v-if="visibleBorders.length > 1">
                  <p class="u-eyebrow mt-2">
                    {{ $t('season.tree.look_border') }}
                  </p>
                  <div class="grid grid-cols-5 gap-1.5" :aria-label="$t('season.tree.look_border')">
                    <button
                      v-for="option in visibleBorders"
                      :key="option"
                      type="button"
                      :aria-pressed="pickedBorder === option"
                      :disabled="saving"
                      :aria-disabled="!allowedBorders.includes(option) || undefined"
                      :aria-label="
                        allowedBorders.includes(option)
                          ? $t(`season.tree.border_${option}`)
                          : `${$t(`season.tree.border_${option}`)}. ${tierText(tierOf('border', option), rewards)}`
                      "
                      :data-option="option"
                      :class="[
                        'relative flex aspect-[4/3] min-h-11 items-center justify-center border p-1 transition-colors',
                        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                        !allowedBorders.includes(option)
                          ? 'cursor-pointer border-dashed border-border bg-muted/40 hover:border-foreground/30'
                          : pickedBorder === option
                            ? 'border-brand bg-brand/5'
                            : 'border-border bg-background hover:border-foreground/40',
                      ]"
                      @click="pickBorder(option)"
                    >
                      <span
                        :class="[
                          'flex w-full flex-col border bg-popover',
                          allowedBorders.includes(option) ? undefined : 'opacity-55',
                        ]"
                        :style="{ borderColor: CARD_FRAME[option] }"
                      >
                        <CardBand :border="option" class="block h-2! w-full" />
                        <span class="m-1 h-0.5 w-3/4 bg-muted-foreground/40" />
                      </span>
                      <Lock
                        v-if="!allowedBorders.includes(option)"
                        class="absolute top-0.5 right-0.5 size-3 text-muted-foreground"
                        aria-hidden="true"
                      />
                    </button>
                  </div>
                  <p
                    class="min-h-4 text-xs text-muted-foreground"
                    aria-live="polite"
                    data-slot="card-border-note"
                  >
                    <template v-if="lockedBorder">
                      <span class="font-semibold text-foreground">{{
                        $t(`season.tree.border_${lockedBorder}`)
                      }}</span>
                      · {{ tierText(tierOf('border', lockedBorder), rewards) }}
                      <TierTasksLink :tier="tierOf('border', lockedBorder)" :rewards plain />
                    </template>
                    <template v-else>
                      {{ $t(`season.tree.border_${pickedBorder}`) }}
                    </template>
                  </p>
                </template>

                <p v-if="saveError" role="alert" class="text-sm text-destructive">
                  {{ saveError }}
                </p>
                <div class="flex items-center justify-end gap-2">
                  <span v-if="saved" class="mr-auto text-xs text-muted-foreground" role="status">{{
                    $t('common.saved')
                  }}</span>
                  <Button
                    type="submit"
                    variant="brand"
                    size="sm"
                    :disabled="saving"
                    data-slot="ornament-greeting-save"
                  >
                    {{ $t('common.save') }}
                  </Button>
                </div>
              </form>
              <div v-else class="border-t border-(--card-frame)/50 pt-4">
                <p
                  v-if="shownGreeting"
                  class="text-base leading-relaxed"
                  data-slot="ornament-dialog-greeting"
                >
                  „{{ shownGreeting }}“
                </p>
                <p v-if="hiddenNote" class="mt-2 text-xs text-muted-foreground">
                  {{ hiddenNote }}
                </p>
              </div>
            </div>

            <div class="mt-auto flex flex-wrap items-center gap-2">
              <Button
                v-if="canHeart && !own"
                variant="outline"
                size="sm"
                voice="sentence"
                class="gap-1.5"
                :aria-pressed="hearted"
                :aria-label="$t(hearted ? 'season.tree.heart_remove' : 'season.tree.heart_add')"
                data-slot="ornament-heart"
                @click="emit('heart')"
              >
                <Heart
                  :class="['size-4', hearted ? 'fill-brand text-brand' : 'text-muted-foreground']"
                  aria-hidden="true"
                />
                <span class="tabular-nums">{{ ornament.hearts }}</span>
              </Button>
              <span
                v-else
                class="inline-flex items-center gap-1.5 text-sm text-muted-foreground"
                data-slot="ornament-hearts"
              >
                <Heart
                  :class="['size-4', hearted ? 'fill-brand text-brand' : undefined]"
                  aria-hidden="true"
                />
                <span class="tabular-nums">{{ ornament.hearts }}</span>
              </span>
              <!-- Who left the hearts: a few avatars and first names, the whole list on tap. -->
              <UsersAvatarGroup
                v-if="heartGivers.length"
                :users="heartGivers"
                :max="3"
                size="xs"
                expandable
                :trigger-label="$t('season.tree.hearts_show_who')"
                trigger-slot="ornament-heart-givers"
                popover-slot="ornament-heart-givers-list"
              >
                <template #popover-title="{ count }">
                  <span class="inline-flex items-center gap-1.5 tabular-nums">
                    <Heart class="size-3.5 fill-brand text-brand" aria-hidden="true" />{{ count }}
                  </span>
                </template>
                <template #trigger-suffix>
                  <span class="min-w-0 truncate text-xs">{{ heartGiverNames }}</span>
                </template>
              </UsersAvatarGroup>
              <span
                v-else-if="loadingHearts"
                class="h-6 w-24 animate-pulse rounded-full bg-muted"
                aria-hidden="true"
                data-slot="ornament-heart-givers-loading"
              />
              <Button
                v-if="canModerate"
                variant="ghost"
                size="sm"
                voice="sentence"
                data-slot="ornament-moderate"
                @click="emit('moderate')"
              >
                {{
                  $t(
                    ornament.greeting_hidden
                      ? 'season.tree.show_greeting'
                      : 'season.tree.hide_greeting',
                  )
                }}
              </Button>
            </div>
          </div>
        </div>
      </template>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { Heart, Lock } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, useId, watch } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';
import { useDateFormatter } from '@/Composables/useDateFormatter';

import type { HeartGiver, SeasonRewardsData, TreeOrnamentData } from '../live/types';
import TierTasksLink from '../panel/TierTasksLink.vue';
import { tierText } from '../panel/tierText';
import CardBand from './CardBand.vue';
import { useOrnamentText } from './ornamentText';
import { BORDERS, CARD_FRAME, tierOf, type CardBorder, type PremiumTier } from './premium';
import TreeOrnament from './TreeOrnament.vue';

const { formatNearDate } = useDateFormatter();

const ornamentText = useOrnamentText();

const props = withDefaults(
  defineProps<{
    /** The ornament to show; the dialog is open while there is one. */
    ornament: TreeOrnamentData | null;
    /** It is the viewer's own. */
    own?: boolean;
    hearted?: boolean;
    /** The tree is open, so hearts can still be given. */
    canHeart?: boolean;
    /** The tree is open and it is yours: the greeting and border can be changed here. */
    canGreet?: boolean;
    saveGreeting?: (greeting: string, border: CardBorder) => Promise<string | null>;
    /** Fetches who gave the ornament a heart; without it only the count shows. */
    loadHearts?: (id: string) => Promise<HeartGiver[]>;
    canModerate?: boolean;
    allowedBorders?: CardBorder[];
    rewards?: SeasonRewardsData | null;
  }>(),
  {
    own: false,
    hearted: false,
    canHeart: true,
    canGreet: false,
    canModerate: false,
    allowedBorders: () => ['straw'],
    rewards: null,
  },
);

const emit = defineEmits<{
  close: [];
  heart: [];
  moderate: [];
}>();

const uid = useId();
/** Little knots tie the frame's corners, as on the hover card. */
const CORNERS = [
  'top-0.5 left-0.5',
  'top-0.5 right-0.5',
  'bottom-0.5 left-0.5',
  'bottom-0.5 right-0.5',
];

const editable = computed(() => props.own && props.canGreet && Boolean(props.saveGreeting));
/** A hidden greeting stays readable to its author and moderators. */
const shownGreeting = computed(
  () =>
    props.ornament?.greeting ??
    (props.own || props.canModerate ? (props.ornament?.greeting_original ?? null) : null),
);
const hiddenNote = computed(() =>
  props.ornament?.greeting_hidden && (props.own || props.canModerate)
    ? $t('season.tree.greeting_hidden')
    : null,
);

const heartGivers = ref<HeartGiver[]>([]);
const loadingHearts = ref(false);
let heartsRequest = 0;

/** Reloaded whenever the count moves, yours or someone else's live; the old list stays up meanwhile. */
watch(
  [() => props.ornament?.id, () => props.ornament?.hearts],
  async ([id, hearts], previous) => {
    const request = ++heartsRequest;
    if (id !== previous?.[0]) {
      heartGivers.value = [];
    }
    if (!id || !hearts || !props.loadHearts) {
      heartGivers.value = [];
      loadingHearts.value = false;
      return;
    }
    loadingHearts.value = true;
    try {
      const givers = await props.loadHearts(id);
      if (request === heartsRequest) {
        heartGivers.value = givers;
      }
    } catch {
      // Only the names are missing; the count still shows.
    } finally {
      if (request === heartsRequest) {
        loadingHearts.value = false;
      }
    }
  },
  { immediate: true },
);

const firstName = (giver: HeartGiver) => giver.name.split(' ')[0] || giver.name;
const heartGiverNames = computed(() => {
  const [first, second] = heartGivers.value.map(firstName);
  if (!first) {
    return '';
  }
  if (!second) {
    return first;
  }
  const rest = heartGivers.value.length - 2;
  return rest > 0
    ? $t('season.tree.hearts_more', { first, second, count: String(rest) })
    : $t('season.tree.hearts_two', { first, second });
});

const text = ref('');
const pickedBorder = ref<CardBorder>('straw');
const lockedBorder = ref<CardBorder | null>(null);
const saved = ref(false);
const saving = ref(false);
const saveError = ref<string | null>(null);

/** Fresh from the ornament each time it opens or is saved. */
watch(
  [() => props.ornament?.id, shownGreeting, () => props.ornament?.border],
  ([, greeting, border]) => {
    text.value = greeting ?? '';
    pickedBorder.value = border ?? 'straw';
    lockedBorder.value = null;
  },
  { immediate: true },
);
watch(
  [() => props.ornament?.id, text, pickedBorder],
  () => {
    saved.value = false;
    saveError.value = null;
  },
  { flush: 'sync' },
);

const isCategoryReachable = (tier: PremiumTier): boolean => {
  if (tier === 'everyone' || !props.rewards) {
    return true;
  }
  if (tier === 'personal') {
    return props.rewards.personal.unlocked || props.rewards.personal.total > 0;
  }
  return props.rewards.padalinys.unlocked || props.rewards.padalinys.tenants.length > 0;
};

const visibleBorders = computed(() =>
  BORDERS.filter(
    (option) =>
      props.allowedBorders.includes(option) || isCategoryReachable(tierOf('border', option)),
  ),
);

const shownBorder = computed(() =>
  editable.value ? pickedBorder.value : (props.ornament?.border ?? 'straw'),
);
const dirty = computed(
  () =>
    text.value !== (props.ornament?.greeting_original ?? props.ornament?.greeting ?? '') ||
    pickedBorder.value !== (props.ornament?.border ?? 'straw'),
);

const pickBorder = (option: CardBorder) => {
  if (!props.allowedBorders.includes(option)) {
    lockedBorder.value = option;
    return;
  }
  lockedBorder.value = null;
  pickedBorder.value = option;
};

const save = async () => {
  if (!props.saveGreeting || saving.value) {
    return;
  }
  if (!dirty.value) {
    emit('close');
    return;
  }

  const id = props.ornament?.id;
  saving.value = true;
  saveError.value = null;
  try {
    const error = await props.saveGreeting(text.value, pickedBorder.value);
    if (props.ornament?.id === id) {
      saveError.value = error;
      saved.value = error === null;
    }
  } finally {
    saving.value = false;
  }
};
</script>

<style scoped>
.ornament-stage {
  background:
    radial-gradient(
      circle at 50% 45%,
      color-mix(in oklch, var(--season-light) 30%, transparent) 0%,
      transparent 65%
    ),
    var(--background);
}

.ornament-swing {
  transform-box: view-box;
  transform-origin: 0 -4px;
  animation: ornament-swing 3.6s ease-in-out infinite;
}

@keyframes ornament-swing {
  0%,
  100% {
    transform: rotate(-3deg);
  }
  50% {
    transform: rotate(3deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .ornament-swing {
    animation: none;
  }
}

:global(html.reduce-motion) .ornament-swing {
  animation: none;
}
</style>
