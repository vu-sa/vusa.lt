<template>
  <!-- Controlled (`:open`), not just listened to (`@update:open`): opening on hover means
       something outside a click has to be able to set the state, so the popover can no longer be
       left to manage its own open/closed internally. -->
  <Popover :open="isPopoverOpen" @update:open="handlePopoverOpenChange">
    <PopoverTrigger
      as-child
      @mouseenter="openOnHover"
      @mouseleave="scheduleClose"
      @focus="openOnHover"
      @blur="scheduleClose"
    >
      <Button
        voice="brand"
        variant="ghost"
        :size="size === 'medium' ? 'default' : 'xs'"
        class="flex w-auto items-center justify-between gap-2 border border-border text-sm font-bold tracking-wide text-foreground uppercase transition-colors duration-200 hover:border-brand hover:bg-transparent hover:text-brand dark:hover:bg-transparent dark:hover:text-brand pointer-coarse:min-h-11"
        :disabled="isDisabled"
        :title="$t('Pasirinkti padalinį')"
      >
        <div class="flex items-center gap-2">
          <!-- Brand-coloured pin: it is the one mark that tells a reader this control is about
               *where* they are. The label itself is full-strength — this names the current unit,
               so it is content, not chrome. -->
          <IFluentLocation24Regular class="h-4 w-4 text-brand" />
          <span>{{ padalinys }}</span>
        </div>
        <IFluentChevronDown24Regular
          class="h-4 w-4 opacity-50 transition-transform duration-200"
          :class="{ 'rotate-180': isPopoverOpen }"
        />
      </Button>
    </PopoverTrigger>
    <!-- Fixed width regardless of `viewMode` — it used to grow from 300px to 520px switching into
         map mode, which reads as the panel jumping under the cursor. -->
    <!-- `@close-auto-focus.prevent`: reka-ui returns focus to the trigger whenever the popover
         closes, which fires the trigger's own `@focus`/`@focusin` handler and reopens it right
         after a hover-out closes it. Suppressing the auto-focus breaks that loop.
         `@open-auto-focus.prevent`: reka-ui also focuses the first tabbable element (the "List"
         button) whenever the popover opens, which paints a focus ring even though the popover was
         opened by hover, not keyboard. -->
    <PopoverContent
      class="w-96 border-0 p-0 shadow-2xl dark:border dark:border-border/50 [.a11y-contrast_&]:border [.a11y-contrast_&]:border-border"
      align="start"
      @mouseenter="openOnHover"
      @mouseleave="scheduleClose"
      @focusin="openOnHover"
      @focusout="scheduleCloseOnFocusOut"
      @open-auto-focus.prevent
      @close-auto-focus="preventCloseAutoFocus"
      @pointer-down-outside="preventDismiss"
      @focus-outside="preventDismiss"
    >
      <div class="flex items-center gap-2 border-b border-border/50 p-2">
        <Button
          v-for="view in ['list', 'map'] as const"
          :key="view"
          voice="brand"
          :variant="viewMode === view ? 'brand' : 'ghost'"
          size="sm"
          class="flex-1"
          :class="viewMode !== view && 'text-muted-foreground hover:text-foreground'"
          @click="setViewMode(view)"
        >
          <component
            :is="view === 'list' ? IFluentList24Regular : IFluentMap24Regular"
            class="h-4 w-4"
          />
          {{ view === 'list' ? $t('navigation.view_list') : $t('navigation.view_map') }}
        </Button>
      </div>

      <!-- List View -->
      <div v-if="viewMode === 'list'" class="padalinys-list">
        <ScrollArea class="h-[350px]">
          <div class="overflow-hidden">
            <button
              v-for="option in options_padaliniai"
              :key="option.key"
              type="button"
              :class="[
                'group flex w-full cursor-pointer items-center gap-3 px-3 py-2 text-left transition-colors hover:bg-secondary',
                'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
                isActivePadalinys(option.key) && 'bg-secondary',
              ]"
              @click="handleSelectPadalinys(option.key)"
            >
              <span
                class="flex h-11 w-16 shrink-0 items-center justify-center overflow-hidden bg-secondary"
                data-slot="unit-thumbnail"
              >
                <img
                  v-if="option.primary_institution?.image_url"
                  :src="option.primary_institution.image_url"
                  alt=""
                  loading="lazy"
                  class="size-full object-cover"
                  :style="{
                    objectPosition: option.primary_institution.image_focal_point ?? '50% 30%',
                  }"
                />
                <span
                  v-else
                  class="text-xs font-bold tracking-wide text-muted-foreground uppercase"
                  aria-hidden="true"
                >
                  {{ option.key.substring(0, 4) }}
                </span>
              </span>

              <span class="min-w-0 flex-1">
                <span
                  class="block truncate text-sm font-bold transition-colors group-hover:text-brand"
                  :class="isActivePadalinys(option.key) ? 'text-brand' : 'text-foreground'"
                >
                  {{ option.label }}
                </span>
                <!-- The main office's unit name and short name are both "VU SA"; showing both
                     stacks the same words twice. -->
                <span
                  v-if="secondaryLabel(option)"
                  class="block truncate text-xs text-muted-foreground"
                >
                  {{ secondaryLabel(option) }}
                </span>
              </span>

              <IFluentCheckmark24Regular
                v-if="isActivePadalinys(option.key)"
                class="size-4 shrink-0 text-brand"
              />
            </button>
          </div>
        </ScrollArea>
      </div>

      <!-- Map View with LoadWhenVisible for better performance -->
      <div v-else-if="viewMode === 'map'" class="padalinys-map relative">
        <Suspense>
          <PadalinysMap
            ref="mapComponentRef"
            :faculties="options_padaliniai"
            search-query=""
            :on-faculty-select="handleSelectPadalinys"
            :faculty-locations
            class="max-h-[350px] overflow-hidden"
            @update:hovered-location="hoveredLocation = $event"
          />
          <template #fallback>
            <div class="flex h-[350px] w-full items-center justify-center rounded-md bg-muted">
              <div class="flex flex-col items-center gap-4">
                <Skeleton class="h-10 w-10 rounded-full" />
                <div class="space-y-2">
                  <Skeleton class="h-3 w-28" />
                  <Skeleton class="h-2 w-20" />
                </div>
                <div class="mt-2 text-sm text-muted-foreground">
                  {{ $t('Loading map...') }}
                </div>
              </div>
            </div>
          </template>
        </Suspense>
      </div>
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { useStorage } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import type { FocusOutsideEvent, PointerDownOutsideEvent } from 'reka-ui';
import { computed, ref, watch, nextTick } from 'vue';
import IFluentCheckmark24Regular from '~icons/fluent/checkmark-24-regular';
import IFluentChevronDown24Regular from '~icons/fluent/chevron-down-24-regular';
import IFluentList24Regular from '~icons/fluent/list-24-regular';
import IFluentLocation24Regular from '~icons/fluent/location-24-regular';
import IFluentMap24Regular from '~icons/fluent/map-24-regular';

import { Button } from '@/Components/ui/button';
import { Popover, PopoverTrigger, PopoverContent } from '@/Components/ui/popover';
import { ScrollArea } from '@/Components/ui/scroll-area';
import { Skeleton } from '@/Components/ui/skeleton';
import { useHoverPopover } from '@/Composables/useHoverPopover';
import type { TenantOption } from '@/Composables/useTenantOptions';
import { useTenantOptions } from '@/Composables/useTenantOptions';

import PadalinysMap from './PadalinysMap.vue';

interface Props {
  /** Button size variant - affects padding and height */
  size?: 'small' | 'medium';
  /** Additional options to prepend to the dropdown list */
  prependOptions?: Array<TenantOption>;
  /** Override default label when on main tenant (instead of "Padaliniai") */
  mainTenantLabel?: string;
}

interface FacultyLocation {
  lat: number;
  lng: number;
  city: 'vilnius' | 'kaunas' | 'siauliai';
}

const props = defineProps<Props>();
const mapComponentRef = ref<InstanceType<typeof PadalinysMap> | null>(null);

// Faculty locations with real geographical coordinates for Vilnius, Kaunas, and Šiauliai
const facultyLocations: Record<string, FacultyLocation> = {
  // Central
  vusa: { lat: 54.682265, lng: 25.2868833, city: 'vilnius' },
  // Main faculties with approximate real coordinates
  chgf: { lat: 54.675974, lng: 25.2740121, city: 'vilnius' }, // Faculty of Chemistry and Geosciences
  evaf: { lat: 54.72238, lng: 25.332105, city: 'vilnius' }, // Faculty of Economics
  filf: { lat: 54.683494, lng: 25.2885235, city: 'vilnius' }, // Faculty of Philology
  ff: { lat: 54.72238, lng: 25.331061, city: 'vilnius' }, // Faculty of Physics
  fsf: { lat: 54.683777, lng: 25.2870587, city: 'vilnius' }, // Faculty of Philosophy
  gmc: { lat: 54.722313, lng: 25.326331, city: 'vilnius' }, // Life Sciences Center
  if: { lat: 54.6831617, lng: 25.2870202, city: 'vilnius' }, // Faculty of History
  kf: { lat: 54.721975, lng: 25.333105, city: 'vilnius' }, // Faculty of Communication
  knf: { lat: 54.89535, lng: 23.88947, city: 'kaunas' }, // Kaunas Faculty
  mif: { lat: 54.67509, lng: 25.273487, city: 'vilnius' }, // Faculty of Mathematics and Informatics
  mf: { lat: 54.682572, lng: 25.25881457, city: 'vilnius' }, // Faculty of Medicine
  sa: { lat: 55.92864804, lng: 23.3145673, city: 'siauliai' }, // Šiauliai Academy
  tf: { lat: 54.72238, lng: 25.33312, city: 'vilnius' }, // Faculty of Law
  tspmi: { lat: 54.678565, lng: 25.284323, city: 'vilnius' }, // Institute of International Relations
  vm: { lat: 54.72498, lng: 25.3362, city: 'vilnius' }, // Business School
};

const viewMode = useStorage('padalinysSelectorViewMode', 'list'); // 'list' or 'map'
const hoveredLocation = ref<TenantOption | null>(null);

const {
  open: isPopoverOpen,
  openNow: openOnHover,
  scheduleClose,
  onOpenChange,
} = useHoverPopover(150);

const {
  options: options_padaliniai,
  isActive: isActivePadalinys,
  switchTenant: handleSelectPadalinys,
  currentLabel,
} = useTenantOptions(props.prependOptions);

const padalinys = currentLabel(props.mainTenantLabel);

/** The short name below a unit's name, unless it just repeats it. */
function secondaryLabel(option: TenantOption): string {
  const shortName = $t(option.primary_institution?.short_name ?? '');

  return shortName.trim().toLowerCase() === (option.label ?? '').trim().toLowerCase()
    ? ''
    : shortName;
}

const isDisabled = computed(() => options_padaliniai.value.length === 0);

/** Blocks reka-ui's default focus-return-to-trigger, which would re-fire the trigger's focus handler and reopen the popover. */
function preventCloseAutoFocus(event: Event): void {
  event.preventDefault();
}

/** Leaflet's click-driven zoom can be misread as outside interaction and unmount the map. */
function preventDismiss(event: PointerDownOutsideEvent | FocusOutsideEvent): void {
  event.preventDefault();
}

/** Leaflet replaces focused marker nodes during zoom; pointer presence remains authoritative. */
function scheduleCloseOnFocusOut(event: FocusEvent): void {
  if ((event.currentTarget as HTMLElement | null)?.matches(':hover')) {
    return;
  }
  scheduleClose();
}

// Set view mode and refresh the map after it becomes visible.
const setViewMode = (mode: 'list' | 'map') => {
  viewMode.value = mode;

  if (mode === 'map') {
    // Give DOM time to update before initializing map
    nextTick(() => {
      if (mapComponentRef.value) {
        setTimeout(() => {
          mapComponentRef.value?.forceUpdateMap();
        }, 50);
      }
    });
  }
};

// Refresh geometry once per actual open transition, not on every focus event within the map.
const handlePopoverOpenChange = (open: boolean) => {
  onOpenChange(open);
};

watch(isPopoverOpen, (open) => {
  if (open && viewMode.value === 'map') {
    nextTick(() => {
      setTimeout(() => {
        mapComponentRef.value?.forceUpdateMap();
      }, 100);
    });
  }
});
</script>
