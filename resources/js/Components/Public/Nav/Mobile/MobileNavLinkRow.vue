<template>
  <div v-if="link.type === 'divider'" class="my-3 border-t border-border" />

  <div
    v-else-if="link.type === 'heading' && (!link.url || link.url === '#')"
    class="u-eyebrow flex items-center gap-3 px-4 pt-4 pb-1 first:pt-3"
  >
    <Icon
      v-if="link.icon"
      :icon="`fluent:${link.icon}`"
      class="size-5 shrink-0 text-muted-foreground"
    />
    {{ link.name }}
  </div>

  <SmartLink
    v-else
    prefetch
    :href="safeHref(link.url)"
    :target="link.new_tab ? '_blank' : undefined"
    :rel="link.new_tab ? 'noopener' : undefined"
    class="flex min-h-11 items-center gap-3 border-t border-border/50 px-4 py-3 transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
    :class="[
      link.type === 'heading' ? 'u-eyebrow border-t-0 pt-4 pb-1' : 'text-sm hover:text-brand',
      link.featured && 'border-l-2 border-l-brand',
    ]"
    @click="$emit('close')"
  >
    <MediaImage
      v-if="link.type === 'card' && link.image"
      :src="link.image"
      sizes="56px"
      alt=""
      class="size-14 shrink-0 object-cover"
      :style="{ objectPosition: link.image_focal ?? '50% 50%' }"
    />
    <Icon
      v-else-if="link.icon"
      :icon="`fluent:${link.icon}`"
      class="size-5 shrink-0 text-muted-foreground"
    />

    <div class="min-w-0 flex-1">
      <div class="inline-flex items-center gap-2">
        <span :class="link.type !== 'heading' && 'font-bold text-foreground'">{{ link.name }}</span>
        <IFluentOpen16Regular v-if="link.new_tab" class="size-3.5 opacity-60" aria-hidden="true" />
        <Badge v-if="link.small_text" :variant="link.badge_variant ?? 'rose'">
          {{ link.small_text }}
        </Badge>
      </div>
      <p
        v-if="link.description"
        class="mt-0.5 line-clamp-2 text-xs leading-snug text-muted-foreground"
      >
        {{ link.description }}
      </p>
    </div>
  </SmartLink>
</template>

<script setup lang="ts">
import { Icon } from '@iconify/vue';
import IFluentOpen16Regular from '~icons/fluent/open-16-regular';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import { Badge } from '@/Components/ui/badge';
import { safeHref } from '@/Utils/safeHref';

import SmartLink from '../../SmartLink.vue';
import type { NavLink } from '../types';

defineProps<{
  link: NavLink;
}>();

defineEmits<{
  close: [];
}>();
</script>
