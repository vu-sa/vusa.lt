<template>
  <component :is="card.root" v-bind="pressable ? { open } : { openDelay: 300, closeDelay: 100 }" @update:open="onCardOpenChange">
    <component :is="card.trigger" as-child>
      <button
        v-if="pressable"
        type="button"
        v-bind="$attrs"
        class="group relative inline-flex items-center gap-1.5 rounded-sm text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11"
        v-on="triggerListeners"
      >
        <UserAvatar :user="avatarUser" :size="avatarSize" decorative class="shrink-0" />
        <span
          :class="[nameTextClass, 'underline decoration-border underline-offset-4 group-hover:text-brand group-hover:decoration-brand']"
        >{{ user.name }}</span>
      </button>
      <template v-else-if="!showName">
        <Link
          v-if="shouldRenderLink && profileUrl"
          :href="profileUrl"
          v-bind="$attrs"
          class="inline-flex items-center leading-none"
          :class="avatarWrapperClass"
        >
          <UserAvatar
            :user="avatarUser"
            :size="avatarSize"
            interactive
          />
        </Link>
        <div
          v-else
          v-bind="$attrs"
          class="inline-flex items-center leading-none"
          :class="avatarWrapperClass"
        >
          <UserAvatar
            :user="avatarUser"
            :size="avatarSize"
            interactive
          />
        </div>
      </template>
      <template v-else>
        <Link
          v-if="shouldRenderLink && profileUrl"
          :href="profileUrl"
          v-bind="$attrs"
          class="group inline-flex items-center gap-2 px-1 py-0.5 transition-colors hover:bg-accent"
        >
          <UserAvatar :user="avatarUser" :size="avatarSize" interactive decorative />
          <span :class="[nameTextClass, 'font-medium group-hover:text-accent-foreground']">
            {{ user.name }}
          </span>
        </Link>
        <div
          v-else
          v-bind="$attrs"
          class="group inline-flex items-center gap-2 px-1 py-0.5 transition-colors hover:bg-accent"
        >
          <UserAvatar :user="avatarUser" :size="avatarSize" interactive decorative />
          <span :class="[nameTextClass, 'font-medium group-hover:text-accent-foreground']">
            {{ user.name }}
          </span>
        </div>
      </template>
    </component>

    <component :is="card.content" class="w-64 overflow-hidden p-0" v-on="pressable ? contentListeners : {}">
      <!-- User photo / initials fallback -->
      <div v-if="!pressable || (photo && !imageError)" class="relative aspect-[4/3] w-full overflow-hidden">
        <MediaImage
          v-if="photo && !imageError"
          :image="photoOverride ? undefined : preview?.image"
          sizes="256px"
          class="h-full w-full object-cover"
          :src="photo"
          :alt="user.name ?? ''"
          loading="lazy"
          :focal-point
          @error="imageError = true" />
        <div
          v-else
          class="flex h-full w-full items-center justify-center bg-muted"
        >
          <span class="text-2xl font-semibold text-muted-foreground">{{ initials(user.name) }}</span>
        </div>
      </div>

      <!-- User information -->
      <div class="flex flex-col gap-2 p-3">
        <h3 class="truncate text-sm font-semibold leading-tight">
          {{ user.name }}
          <span v-if="user.show_pronouns && pronounsLabel" class="text-xs font-normal text-muted-foreground">
            ({{ pronounsLabel }})
          </span>
        </h3>

        <!-- Contact information -->
        <div class="space-y-1.5 text-xs">
          <a
            v-if="user.email"
            class="flex items-center gap-2 text-muted-foreground transition-colors hover:text-foreground pointer-coarse:min-h-11"
            :href="`mailto:${user.email}`"
          >
            <Mail class="size-3.5 shrink-0" />
            <span class="line-clamp-1 hover:underline">{{ user.email }}</span>
          </a>
          <a
            v-if="user.phone"
            class="flex items-center gap-2 text-muted-foreground transition-colors hover:text-foreground pointer-coarse:min-h-11"
            :href="`tel:${user.phone}`"
          >
            <Phone class="size-3.5 shrink-0" />
            <span class="line-clamp-1 hover:underline">{{ user.phone }}</span>
          </a>
          <a
            v-if="user.facebook_url"
            class="flex items-center gap-2 text-muted-foreground transition-colors hover:text-foreground pointer-coarse:min-h-11"
            :href="safeHref(user.facebook_url)"
            target="_blank"
            rel="noopener noreferrer"
          >
            <ISimpleIconsFacebook width="13" height="13" class="shrink-0" />
            <span class="line-clamp-1 hover:underline">Facebook</span>
          </a>
        </div>

        <!-- Additional information slot -->
        <slot name="additional-info" />
      </div>
    </component>
  </component>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Mail, Phone } from '@lucide/vue';

import MediaImage from '@/Components/Brand/MediaImage.vue';
import { useApi } from '@/Composables/useApi';
import type { ImageData } from '@/Types/media';
import { HoverCard, HoverCardContent, HoverCardTrigger } from '@/Components/ui/hover-card';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { avatarSizeClasses, mapPixelToSize, type AvatarSize } from '@/Components/ui/avatar';
import { safeHref } from '@/Utils/safeHref';
import { initials } from '@/Utils/String';

import UserAvatar, { type AvatarUser } from './UserAvatar.vue';
import { useHoverPopover } from './useHoverPopover';
import { useUserLink } from './useUserLink';

import ISimpleIconsFacebook from '~icons/simple-icons/facebook';

defineOptions({ inheritAttrs: false });

export interface PopoverUser extends AvatarUser {
  email?: string | null;
  phone?: string | null;
  facebook_url?: string | null;
  src?: string | null;
  show_pronouns?: boolean | null;
  pronouns?: unknown;
}

const props = withDefaults(defineProps<{
  showName?: boolean;
  size?: number | AvatarSize;
  user: PopoverUser;
  photoOverride?: { path: string; focalPoint?: string | null };
  /** Explicit opt-out from user profile linking; cannot force links. */
  clickable?: boolean;
  /** Avatar and name open the card on a press too, for contacts someone on a phone needs. */
  pressable?: boolean;
}>(), {
  photoOverride: undefined,
  clickable: undefined,
});

const card = computed(() => (props.pressable
  ? { root: Popover, trigger: PopoverTrigger, content: PopoverContent }
  : { root: HoverCard, trigger: HoverCardTrigger, content: HoverCardContent }));

const open = ref(false);
const { onOpenChange, triggerListeners, contentListeners } = useHoverPopover(open);

function onCardOpenChange(value: boolean): void {
  if (props.pressable) onOpenChange(value);
  else void loadPhoto(value);
}

watch(open, value => loadPhoto(value));

const { canLink: shouldRenderLink, canLinkUsers, href: profileUrl } = useUserLink(
  () => props.user,
  { disabled: () => props.clickable === false },
);

const avatarSize = computed<AvatarSize>(() => {
  if (typeof props.size === 'string') {
    return props.size as AvatarSize;
  }
  return mapPixelToSize(props.size);
});

const nameTextClass = computed(() => {
  const sizeMap: Record<AvatarSize, string> = {
    xxs: 'text-xs',
    xs: 'text-xs',
    sm: 'text-sm',
    default: 'text-base',
    lg: 'text-base',
    xl: 'text-lg',
  };
  return sizeMap[avatarSize.value];
});

const avatarWrapperClass = computed(() => {
  return avatarSizeClasses[avatarSize.value];
});

const avatarUser = computed(() => props.photoOverride
  ? {
      ...props.user,
      profile_photo_path: props.photoOverride.path,
      profile_photo_focal_point: props.photoOverride.focalPoint,
    }
  : props.user);

const photoEndpoint = computed(() => props.user.id ? route('api.v1.admin.users.photo', { user: props.user.id }) : '');
const { data: preview, execute: fetchPhoto, isFetching: photoFetching } = useApi<{ image: ImageData | null }>(photoEndpoint, { immediate: false, showErrorToast: false });
let fetchedPhotoFor: string | number | null = null;
async function loadPhoto(open: boolean) {
  if (!open || props.photoOverride || !canLinkUsers.value || !props.user.id || photoFetching.value || fetchedPhotoFor === props.user.id) return;
  fetchedPhotoFor = props.user.id;
  await fetchPhoto();
}

const photo = computed(() => {
  if (props.photoOverride) return props.photoOverride.path;
  if (props.user.src) return props.user.src;
  if (props.user.profile_photo_path) return props.user.profile_photo_path;
  return null;
});

// Fall back to initials when the photo path is set but fails to load (broken image).
const imageError = ref(false);
watch(() => photo.value, () => {
  imageError.value = false;
});

// Keep the face in frame for the taller photo (mirrors ContactWithPhoto.vue).
const focalPoint = computed(() => avatarUser.value.profile_photo_focal_point ?? '50% 30%');

const pronounsLabel = computed(() => {
  const p = props.user.pronouns;
  if (Array.isArray(p)) return p.filter(Boolean).join('/');
  return typeof p === 'string' ? p : '';
});
</script>
