<!-- NOTHING may precede the root <div> here — not even a comment. See the script block. -->
<template>
  <div
    class="nav-link-card group text-sm transition-colors"
    :class="
      isCard
        ? [
            'relative isolate block min-h-24 grow overflow-hidden rounded-md border',
            !link.is_active && 'grayscale',
          ]
        : ['flex items-center gap-2 rounded-md border bg-background p-2 hover:bg-muted/50']
    "
    :data-link-id="link.id"
    :data-link-type="linkType"
  >
    <template v-if="isCard">
      <img
        v-if="imageUrl"
        class="absolute inset-0 size-full object-cover"
        :class="[imageOverlayClass, imageBlurClass]"
        :style="{ objectPosition: imageFocal }"
        :src="imageUrl"
        alt=""
      />
      <div v-else class="absolute inset-0 flex items-center justify-center bg-muted">
        <ImageIcon class="size-6 text-muted-foreground" />
      </div>
      <div class="absolute inset-0" :class="imageGradientClass" />

      <button
        type="button"
        class="nav-link-handle absolute top-1.5 left-1.5 z-20 cursor-grab touch-none bg-background/80 p-1 text-foreground hover:text-foreground active:cursor-grabbing"
        :aria-label="`${$t('Tempti')}: ${displayName}`"
      >
        <GripVertical class="size-3.5" />
      </button>

      <div
        class="absolute top-1.5 right-1.5 z-20 flex items-center rounded-sm border border-border bg-background/90 p-1"
      >
        <Tooltip>
          <TooltipTrigger as-child>
            <span class="mr-2 inline-flex">
              <Switch
                :aria-label="`${$t('navigation.builder.active')}: ${displayName}`"
                :disabled="pending"
                :model-value="link.is_active"
                @update:model-value="(val) => $emit('toggle-active', val)"
              />
            </span>
          </TooltipTrigger>
          <TooltipContent>
            {{
              link.is_active ? $t('navigation.builder.active') : $t('navigation.builder.inactive')
            }}
          </TooltipContent>
        </Tooltip>

        <Button
          :as="Link"
          size="icon-sm"
          variant="ghost"
          :href="route('navigation.edit', { navigation: link.id })"
          :aria-label="`${$t('common.edit')}: ${displayName}`"
        >
          <Pencil class="size-4" aria-hidden="true" />
        </Button>

        <AlertDialog>
          <AlertDialogTrigger as-child>
            <Button
              :disabled="pending"
              size="icon-sm"
              variant="ghost"
              class="text-destructive hover:text-destructive"
              :aria-label="`${$t('common.delete')}: ${displayName}`"
            >
              <Trash2 class="size-4" />
            </Button>
          </AlertDialogTrigger>
          <AlertDialogContent>
            <AlertDialogHeader>
              <AlertDialogTitle destructive>
                {{ $t('navigation.builder.delete_confirm_title') }}
              </AlertDialogTitle>
              <AlertDialogDescription>{{
                $t('navigation.builder.delete_confirm_description')
              }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
              <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
              <AlertDialogAction variant="destructive" :disabled="pending" @click="$emit('delete')">
                {{ $t('common.delete') }}
              </AlertDialogAction>
            </AlertDialogFooter>
          </AlertDialogContent>
        </AlertDialog>
      </div>

      <!-- eslint-disable-next-line admin-redesign/no-legacy-utility -- white type over a photo, in both themes -->
      <span class="absolute inset-x-0 bottom-0 z-10 truncate p-2 font-medium text-white">
        {{ displayName }}
      </span>
    </template>

    <template v-else>
      <button
        type="button"
        class="nav-link-handle cursor-grab touch-none text-muted-foreground hover:text-foreground active:cursor-grabbing"
        :aria-label="`${$t('Tempti')}: ${displayName}`"
      >
        <GripVertical class="size-4" />
      </button>

      <component
        :is="typeIcon"
        class="size-3.5 shrink-0 text-muted-foreground"
        :class="[!link.is_active && 'opacity-50']"
      />

      <!-- Only the descriptive content goes grey when inactive — the switch and action
           buttons must stay at full contrast so they're still usable and legible. -->
      <div class="min-w-0 flex-1" :class="[!link.is_active && 'text-muted-foreground']">
        <div class="flex items-center gap-1.5">
          <span class="truncate" :class="[isStructural && 'text-muted-foreground italic']">
            {{ displayName }}
          </span>
          <Badge
            v-if="link.extra_attributes?.small_text"
            :variant="link.extra_attributes.badge_variant ?? 'rose'"
          >
            {{ link.extra_attributes.small_text }}
          </Badge>
          <Star
            v-if="link.extra_attributes?.featured"
            class="fill-status-warning text-status-warning size-3 shrink-0"
          />
        </div>
        <p v-if="link.url && link.url !== '#'" class="truncate text-xs text-muted-foreground">
          {{ link.url }}
        </p>
      </div>

      <Tooltip>
        <TooltipTrigger as-child>
          <!-- The plain `<span>` (not the Switch itself) is the as-child target: both
               TooltipTrigger and SwitchRoot set their own `data-state` attribute, and
               `as-child` merges the trigger's attrs onto whatever single element it
               wraps — landing the tooltip's own `data-state` (open/closed) on the
               Switch's root would clobber its `checked`/`unchecked` one, and with it
               every `data-[state=...]` Tailwind class the Switch relies on for color. -->
          <span class="inline-flex">
            <Switch
              :aria-label="`${$t('navigation.builder.active')}: ${displayName}`"
              :disabled="pending"
              :model-value="link.is_active"
              @update:model-value="(val) => $emit('toggle-active', val)"
            />
          </span>
        </TooltipTrigger>
        <TooltipContent>
          {{ link.is_active ? $t('navigation.builder.active') : $t('navigation.builder.inactive') }}
        </TooltipContent>
      </Tooltip>

      <Button
        :as="Link"
        size="icon-sm"
        variant="ghost"
        :href="route('navigation.edit', { navigation: link.id })"
        :aria-label="`${$t('common.edit')}: ${displayName}`"
      >
        <Pencil class="size-4" aria-hidden="true" />
      </Button>

      <AlertDialog>
        <AlertDialogTrigger as-child>
          <Button
            :disabled="pending"
            size="icon-sm"
            variant="ghost"
            class="text-destructive hover:text-destructive"
            :aria-label="`${$t('common.delete')}: ${displayName}`"
          >
            <Trash2 class="size-4" />
          </Button>
        </AlertDialogTrigger>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle destructive>
              {{ $t('navigation.builder.delete_confirm_title') }}
            </AlertDialogTitle>
            <AlertDialogDescription>{{
              $t('navigation.builder.delete_confirm_description')
            }}</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>{{ $t('common.cancel') }}</AlertDialogCancel>
            <AlertDialogAction variant="destructive" :disabled="pending" @click="$emit('delete')">
              {{ $t('common.delete') }}
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </template>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
  GripVertical,
  Image as ImageIcon,
  Link as LinkIcon,
  Minus,
  Pencil,
  Star,
  Trash2,
  Type,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
/**
 * One draggable card in the navigation builder. A `card` fills
 * its whole column on the public site, so this card previews that treatment
 * (background image, gradient, name overlaid at the bottom, `grow` so it stretches to
 * the column's height) instead of the compact row every other type uses. The two
 * layouts are `<template>` branches inside the one root element rather than sibling
 * v-if/v-else roots.
 *
 * That single root element is load-bearing, and the template above must keep it as the
 * *literal first thing* in the block: Vue's SFC compiler preserves template comments in
 * dev builds, so a leading `<!-- … -->` turns the root into a Fragment (two text
 * anchors + the comment + the div). SortableJS drags only the `<div>`, leaving the
 * anchors behind in the source column — the moved node then sits outside the range
 * `removeFragment` walks on unmount, so Vue can no longer remove it and a cross-column
 * drag leaves a duplicate card behind in the column it came from. Prose about this
 * component belongs here in the script, never above the template's root.
 */
import { computed } from 'vue';

import { blurClass, gradientClass, overlayClass } from '@/Components/Public/Nav/navLinkStyles';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/Components/ui/alert-dialog';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Switch } from '@/Components/ui/switch';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/Components/ui/tooltip';

import type { AdminNavigationLink } from './types';

const props = defineProps<{
  pending?: boolean;
  link: AdminNavigationLink;
}>();

defineEmits<{
  (event: 'toggle-active', value: boolean): void;
  (event: 'delete'): void;
}>();

const linkType = computed(() => props.link.extra_attributes?.type ?? 'link');

const isStructural = computed(() => linkType.value === 'divider' || linkType.value === 'heading');
const isCard = computed(() => linkType.value === 'card');

const imageUrl = computed(() => props.link.extra_attributes?.image ?? null);
const imageOverlayClass = computed(
  () => overlayClass[props.link.extra_attributes?.image_overlay ?? 'medium'],
);
const imageBlurClass = computed(() => blurClass[props.link.extra_attributes?.image_blur ?? 0]);
const imageGradientClass = computed(
  () => gradientClass[props.link.extra_attributes?.image_gradient ?? 'bottom'],
);
const imageFocal = computed(() => props.link.extra_attributes?.image_focal ?? '50% 50%');

const displayName = computed(() => {
  if (linkType.value === 'divider') {
    return $t('navigation.form.type_divider');
  }

  if (linkType.value === 'heading') {
    return props.link.name || $t('navigation.form.type_heading');
  }

  return props.link.name || `#${props.link.id}`;
});

const typeIcon = computed(() => {
  switch (linkType.value) {
    case 'divider':
      return Minus;
    case 'heading':
      return Type;
    default:
      return LinkIcon;
  }
});
</script>
