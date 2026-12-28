<template>
  <Teleport to="body">
    <div
      v-if="open"
      ref="panelEl"
      role="dialog"
      :aria-label="title"
      data-slot="unit-square-popover"
      class="fixed z-50 w-80 max-w-[calc(100vw-1rem)] rounded-lg border border-border bg-popover p-3 text-xs text-popover-foreground"
      :style="{ left: `${panelX}px`, top: `${panelY}px` }"
    >
      <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
          <p class="font-semibold text-foreground">
            {{ title }}
          </p>
          <p v-if="subtitle" class="mt-0.5 text-muted-foreground">
            {{ subtitle }}
          </p>
        </div>
        <button
          type="button"
          class="flex size-6 shrink-0 items-center justify-center text-muted-foreground hover:bg-secondary hover:text-foreground pointer-coarse:size-11"
          :aria-label="$t('common.close')"
          @click="emit('close')"
        >
          <X class="size-3.5" aria-hidden="true" />
        </button>
      </div>

      <ul class="mt-2 max-h-72 divide-y divide-border overflow-y-auto border-t border-border">
        <li
          v-for="institution in sortedInstitutions"
          :key="institution.id"
          class="space-y-1.5 py-2"
        >
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <Link
                :href="route('institutions.show', institution.id)"
                class="font-medium text-foreground underline-offset-4 hover:underline"
                @click="emit('close')"
              >
                {{ institution.name }}
              </Link>
              <p class="mt-0.5 text-muted-foreground tabular-nums">
                <span v-if="institution.duties_total > 0">
                  {{
                    $t('visak.statistics.coverage.count', {
                      filled: String(
                        filledDuties(institution.duties_total, institution.duties_vacant),
                      ),
                      total: String(institution.duties_total),
                    })
                  }}
                </span>
                <span v-else class="text-status-attention">
                  {{ $t('visak.statistics.vacancy.unstaffed') }}
                </span>
              </p>
            </div>
            <span
              :class="[
                'shrink-0 font-semibold tabular-nums',
                statusRoleParts[statusFor(institution).role].text,
              ]"
            >
              {{ statusLabelFor(institution) }}
            </span>
          </div>

          <ul
            v-if="(institution.representatives?.length ?? 0) > 0"
            class="flex flex-wrap gap-x-3 gap-y-1"
          >
            <li
              v-for="rep in institution.representatives"
              :key="rep.id"
              class="inline-flex items-center gap-1.5"
            >
              <UserAvatar :user="rep" size="xxs" />
              <Link
                v-if="rep.can_view"
                :href="route('users.show', rep.id)"
                class="text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                @click="emit('close')"
              >
                {{ rep.name }}
              </Link>
              <span v-else class="text-muted-foreground">{{ rep.name }}</span>
            </li>
          </ul>
        </li>
      </ul>

      <button
        v-if="jumpAnchor"
        type="button"
        :class="[
          'mt-2 flex min-h-8 w-full items-center justify-between border-t border-border pt-2',
          'text-left font-medium text-foreground underline-offset-4 hover:underline pointer-coarse:min-h-11',
        ]"
        @click="jumpToSection"
      >
        <span>{{ jumpLabel }}</span>
        <ArrowDown class="size-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
      </button>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDown, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { statusRoleParts } from '@/Constants/statuses';

import { activityStates, periodStates } from './periodStates';
import { filledDuties } from './statisticsLayout';
import type { GridColorMode, StatisticsInstitution } from './types';

const props = withDefaults(
  defineProps<{
    open: boolean;
    x: number;
    y: number;
    title: string;
    subtitle?: string;
    institutions: StatisticsInstitution[];
    colorMode?: GridColorMode;
    jumpAnchor?: string;
    jumpLabel?: string;
  }>(),
  {
    colorMode: 'period',
  },
);

const emit = defineEmits<{
  close: [];
  jump: [anchor: string];
}>();

const panelEl = ref<HTMLDivElement | null>(null);
const panelX = ref(props.x + 12);
const panelY = ref(props.y + 12);

const sortedInstitutions = computed(() =>
  [...props.institutions].sort((a, b) => a.name.localeCompare(b.name, 'lt')),
);

function statusFor(institution: StatisticsInstitution) {
  return props.colorMode === 'status'
    ? activityStates[institution.activity_status ?? 'no_activity']
    : periodStates[institution.state];
}

function statusLabelFor(institution: StatisticsInstitution): string {
  if (props.colorMode === 'status') {
    return $t(activityStates[institution.activity_status ?? 'no_activity'].labelKey);
  }

  return institution.state === 'met'
    ? $t('visak.statistics.meetings_short', { count: String(institution.meetings_count) })
    : $t(periodStates[institution.state].labelKey);
}

/** Matches StatisticsTooltip's exact anchor so clicking a hovered square pins the card in place. */
function position(): void {
  const offset = 12;
  const targetX = props.x + offset;
  const targetY = props.y + offset;
  const box = panelEl.value?.getBoundingClientRect();
  if (!box) {
    panelX.value = Math.max(8, targetX);
    panelY.value = Math.max(8, targetY);
    return;
  }
  panelX.value = Math.max(8, Math.min(window.innerWidth - box.width - 8, targetX));
  panelY.value = Math.max(8, Math.min(window.innerHeight - box.height - 8, targetY));
}

function jumpToSection(): void {
  const anchor = props.jumpAnchor;
  emit('close');
  if (!anchor) {
    return;
  }
  emit('jump', anchor);
  document.querySelector(anchor)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function onPointerDown(event: PointerEvent): void {
  if (!props.open) {
    return;
  }
  if (event.target instanceof Node && !panelEl.value?.contains(event.target)) {
    emit('close');
  }
}

function onKeyDown(event: KeyboardEvent): void {
  if (props.open && event.key === 'Escape') {
    emit('close');
  }
}

watch(
  () => [props.open, props.x, props.y, props.institutions.length],
  async () => {
    if (!props.open) {
      return;
    }
    panelX.value = props.x + 12;
    panelY.value = props.y + 12;
    await nextTick();
    position();
  },
  { immediate: true },
);

onMounted(() => {
  document.addEventListener('pointerdown', onPointerDown);
  document.addEventListener('keydown', onKeyDown);
});

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onPointerDown);
  document.removeEventListener('keydown', onKeyDown);
});
</script>
