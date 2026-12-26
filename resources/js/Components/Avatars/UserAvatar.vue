<template>
  <div class="relative inline-flex leading-none" :class="containerClass">
    <Avatar
      :size="avatarSize"
      :interactive
      :class="[
        'transition-all duration-200',
        border ? 'ring-1 ring-border' : ''
      ]"
    >
      <AvatarImage
        v-if="user?.profile_photo_path"
        :src="user.profile_photo_path"
        :alt="decorative ? '' : user.name ?? 'Profile photo'"
        :role="decorative ? 'presentation' : 'img'"
        class="object-cover"
        :style="focalPointStyle"
      />
      <AvatarFallback
        v-if="user"
        :class="[
          'font-medium transition-colors',
          textSizeClass
        ]"
      >
        {{ initials(user.name) }}
      </AvatarFallback>
    </Avatar>
    <SeasonAvatarBadge v-if="showBadge" :user-id="String(user?.id)" :size="pixelSize" />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { Avatar, AvatarImage, AvatarFallback, mapPixelToSize, avatarTextSizes, type AvatarSize } from '@/Components/ui/avatar';
import { SeasonAvatarBadge, useSeason } from '@/Features/Admin/Seasons';
import { initials } from '@/Utils/String';

import { useInAvatarStack } from './avatarStack';

export interface AvatarUser {
  id?: string | number | null;
  name?: string | null;
  profile_photo_path?: string | null;
  profile_photo_focal_point?: string | null;
}

const props = defineProps<{
  user?: AvatarUser;
  size?: number | AvatarSize;
  interactive?: boolean;
  border?: boolean;
  /** The name is written beside it, so a screen reader should not hear it twice. */
  decorative?: boolean;
  class?: string;
}>();

const containerClass = computed(() => props.class || '');

/** Keeps the subject in frame on portraits cropped to a circle. */
const focalPointStyle = computed(() =>
  props.user?.profile_photo_focal_point
    ? { objectPosition: props.user.profile_photo_focal_point }
    : undefined);

// Support both pixel values (backward compat) and size variant names
const avatarSize = computed<AvatarSize>(() => {
  if (typeof props.size === 'string') {
    return props.size as AvatarSize;
  }
  return mapPixelToSize(props.size);
});

const textSizeClass = computed(() => {
  return avatarTextSizes[avatarSize.value];
});

const PIXELS: Record<AvatarSize, number> = { xxs: 20, xs: 24, sm: 32, default: 40, lg: 48, xl: 56 };
const pixelSize = computed(() => PIXELS[avatarSize.value]);

const { decorationsOn } = useSeason();
const inStack = useInAvatarStack();
/** In season only, on single avatars big enough for an ornament to read as one. */
const showBadge = computed(() => decorationsOn.value && !inStack && Boolean(props.user?.id) && pixelSize.value >= 32);

</script>
