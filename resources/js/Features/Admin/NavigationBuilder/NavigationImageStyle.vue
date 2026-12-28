<template>
  <div class="space-y-6">
    <div class="grid gap-6 @md/style:grid-cols-2">
      <FormFieldWrapper id="image_overlay" :label="$t('navigation.form.image_overlay')">
        <div class="flex h-11 items-center gap-3">
          <Slider
            v-model="overlayStep"
            :max="OVERLAYS.length - 1"
            :step="1"
            :aria-label="$t('navigation.form.image_overlay')"
            data-testid="image-overlay"
          />
          <output class="w-28 shrink-0 text-right text-sm text-muted-foreground">{{
            $t(`navigation.form.image_overlay_${overlay}`)
          }}</output>
        </div>
      </FormFieldWrapper>

      <FormFieldWrapper id="image_blur" :label="$t('navigation.form.image_blur')">
        <div class="flex h-11 items-center gap-3">
          <Slider
            v-model="blurStep"
            :max="BLURS.length - 1"
            :step="1"
            :aria-label="$t('navigation.form.image_blur')"
            data-testid="image-blur"
          />
          <output class="w-12 shrink-0 text-right text-sm text-muted-foreground tabular-nums"
            >{{ blur }} px</output
          >
        </div>
      </FormFieldWrapper>
    </div>

    <FormFieldWrapper
      v-for="field in fields"
      :id="field.id"
      :key="field.id"
      :label="field.label"
      :hint="field.hint"
    >
      <div role="group" :aria-label="field.label" class="grid grid-cols-3 gap-3">
        <button
          v-for="option in field.options"
          :key="option.value"
          type="button"
          :aria-pressed="option.selected"
          :class="[
            'group flex cursor-pointer flex-col justify-end gap-1.5 rounded-md text-xs font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
            option.selected ? 'text-foreground' : 'text-muted-foreground hover:text-foreground',
          ]"
          :data-testid="`${field.id}-${option.value}`"
          @click="option.pick"
        >
          <!-- The photo itself, drawn with the menu's own classes. -->
          <span
            :class="[
              'relative block w-full overflow-hidden rounded-md bg-ink',
              option.frame,
              option.selected
                ? 'ring-2 ring-brand ring-offset-2 ring-offset-background'
                : 'ring-1 ring-border group-hover:ring-foreground/30',
            ]"
            data-surface="public"
            aria-hidden="true"
          >
            <img
              :class="[
                'absolute inset-0 size-full object-cover',
                overlayClass[overlay],
                blurClass[blur],
              ]"
              :style="{ objectPosition: focal ?? '50% 50%' }"
              :src="image"
              alt=""
            />
            <span :class="['absolute inset-0', gradientClass[option.gradient]]" />
            <span
              class="absolute bottom-2 left-2 h-1.5 w-1/2 rounded-xs bg-background dark:bg-foreground"
            />
          </span>
          {{ option.label }}
        </button>
      </div>
    </FormFieldWrapper>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { blurClass, gradientClass, overlayClass } from '@/Components/Public/Nav/navLinkStyles';
import type { NavLink } from '@/Components/Public/Nav/types';
import { Slider } from '@/Components/ui/slider';

type Overlay = NonNullable<NavLink['image_overlay']>;
type Blur = NonNullable<NavLink['image_blur']>;
type Gradient = NonNullable<NavLink['image_gradient']>;
type Height = NonNullable<NavLink['image_height']>;

const OVERLAYS: Overlay[] = ['none', 'light', 'medium', 'heavy'];
const BLURS: Blur[] = [0, 2, 4, 8];
const GRADIENTS: Gradient[] = ['none', 'bottom', 'full'];
const HEIGHTS: Height[] = ['short', 'tall'];

/** How a menu card treats its photo: every choice is shown on that photo. */
defineProps<{ image: string; focal?: string }>();

const overlay = defineModel<Overlay>('overlay', { required: true });
const blur = defineModel<Blur>('blur', { required: true });
const gradient = defineModel<Gradient>('gradient', { required: true });
const height = defineModel<Height>('height', { required: true });

const overlayStep = computed({
  get: () => [OVERLAYS.indexOf(overlay.value)],
  set: ([step]) => {
    overlay.value = OVERLAYS[step ?? 0] ?? 'none';
  },
});

const blurStep = computed({
  get: () => [Math.max(0, BLURS.indexOf(blur.value))],
  set: ([step]) => {
    blur.value = BLURS[step ?? 0] ?? 0;
  },
});

const fields = computed(() => [
  {
    id: 'image_gradient',
    label: $t('navigation.form.image_gradient'),
    hint: undefined,
    options: GRADIENTS.map((value) => ({
      value,
      label: $t(`navigation.form.image_gradient_${value}`),
      frame: 'h-20',
      gradient: value,
      selected: gradient.value === value,
      pick: () => {
        gradient.value = value;
      },
    })),
  },
  {
    id: 'image_height',
    label: $t('navigation.form.image_height'),
    hint: $t('navigation.form.image_height_hint'),
    options: HEIGHTS.map((value) => ({
      value,
      label: $t(`navigation.form.image_height_${value}`),
      frame: value === 'tall' ? 'h-32' : 'h-16',
      gradient: gradient.value,
      selected: height.value === value,
      pick: () => {
        height.value = value;
      },
    })),
  },
]);
</script>
