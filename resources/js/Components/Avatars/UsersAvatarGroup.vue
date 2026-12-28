<template>
  <Popover
    v-if="clickable !== false && expandable && (users.length || showWhenEmpty)"
    :open
    @update:open="onOpenChange"
  >
    <PopoverTrigger as-child>
      <button
        type="button"
        :data-slot="triggerSlot"
        :class="[
          'relative inline-flex min-w-0 shrink-0 items-center gap-2 rounded-md text-left text-sm text-muted-foreground transition-colors',
          'hover:bg-foreground/[0.07] hover:text-foreground data-[state=open]:bg-foreground/[0.07] data-[state=open]:text-foreground',
          'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
          compact
            ? '-mx-1 -my-0.5 px-1 py-0.5 before:absolute before:inset-x-0 before:-inset-y-3'
            : 'px-1.5 py-1 pointer-coarse:min-h-11',
        ]"
        v-on="triggerListeners"
      >
        <!-- Text, not an aria-label: a label must repeat all visible text, and avatar initials are visible text. -->
        <span class="sr-only">{{ triggerLabel ?? $t('Rodyti visus') }}</span>
        <span class="contents" aria-hidden="true">
          <slot name="trigger-prefix" />
          <span
            v-if="users.length"
            :class="['items-center', hideAvatarsOnMobile ? 'hidden sm:flex' : 'flex']"
          >
            <UserAvatar
              v-for="(user, index) in visibleUsers"
              :key="user.id || index"
              :user
              :size="avatarSize"
              :class="
                index > 0
                  ? '-ml-2 [&_[data-slot=avatar]]:bg-background [&_[data-slot=avatar]]:ring-2 [&_[data-slot=avatar]]:ring-background'
                  : undefined
              "
            />
            <Avatar
              v-if="hasMoreUsers"
              :size="avatarSize"
              class="-ml-2 bg-background ring-2 ring-background"
            >
              <AvatarFallback :class="textSizeClass"> +{{ remainingCount }} </AvatarFallback>
            </Avatar>
          </span>
          <slot v-else name="trigger-empty" />
          <slot name="trigger-suffix" />
          <ChevronDown class="size-3.5 shrink-0" />
        </span>
      </button>
    </PopoverTrigger>
    <PopoverContent
      class="w-fit max-w-[min(24rem,calc(100vw-2rem))] min-w-52 overflow-hidden p-0"
      align="end"
      :data-slot="popoverSlot"
      v-on="contentListeners"
    >
      <p class="border-b border-border px-3 py-2 text-2xs u-caps text-muted-foreground">
        <slot name="popover-title" :count="users.length">
          {{ popoverTitle ?? $t('Naudotojai') }} · {{ users.length }}
        </slot>
      </p>
      <ul
        v-if="users.length"
        class="max-h-72 divide-y divide-border/60 overflow-y-auto overscroll-contain"
      >
        <li
          v-for="(user, index) in users"
          :key="user.id || user.name || index"
          :class="[
            'flex min-h-11 items-center gap-2 py-1.5 hover:bg-secondary/40',
            $slots['user-actions'] ? 'pr-1 pl-3' : 'px-3',
          ]"
        >
          <component
            :is="hrefFor(user) ? (newTab ? 'a' : Link) : 'div'"
            :href="hrefFor(user)"
            v-bind="newTab && hrefFor(user) ? { target: '_blank', rel: 'noopener noreferrer' } : {}"
            :class="['flex min-w-0 flex-1 items-center gap-2', hrefFor(user) && 'hover:text-brand']"
          >
            <UserAvatar :user :size="popoverAvatarSize" />
            <span class="min-w-0">
              <span class="block truncate text-sm font-medium">{{ user.name }}</span>
              <slot name="user-additional-info" :user />
            </span>
          </component>
          <slot name="user-actions" :user />
        </li>
      </ul>
      <slot v-else name="popover-empty" />
      <slot name="popover-footer" />
    </PopoverContent>
  </Popover>

  <div
    v-else
    data-slot="users-avatar-group"
    class="inline-flex flex-row items-center py-1"
    role="group"
    :aria-label="$t('Naudotojai')"
  >
    <div
      v-for="(user, index) in visibleUsers"
      :key="user.id || index"
      class="relative flex items-center"
      :class="[
        avatarWrapperClass,
        index > 0
          ? '-ml-2 [&_[data-slot=avatar]]:bg-background [&_[data-slot=avatar]]:ring-2 [&_[data-slot=avatar]]:ring-background'
          : '',
      ]"
      :style="{ zIndex: visibleUsers.length - index }"
    >
      <UserAvatar v-if="clickable === false" :user :size="avatarSize" />
      <UserPopover v-else :user :size="avatarSize">
        <template v-if="$slots['user-additional-info']" #additional-info>
          <slot name="user-additional-info" :user />
        </template>
      </UserPopover>
    </div>

    <div
      v-if="hasMoreUsers && clickable !== false"
      class="relative z-0 -ml-2 flex items-center pointer-coarse:ml-0"
    >
      <Popover :open @update:open="onOpenChange">
        <PopoverTrigger as-child>
          <button
            type="button"
            data-slot="users-avatar-group-overflow"
            class="inline-flex items-center justify-center rounded-md leading-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring pointer-coarse:min-h-11 pointer-coarse:min-w-11"
            :aria-label="`${$t('Other users')} (+${remainingCount})`"
            v-on="triggerListeners"
          >
            <Avatar :size="avatarSize" interactive class="bg-background ring-2 ring-background">
              <AvatarFallback class="font-medium" :class="textSizeClass">
                +{{ remainingCount }}
              </AvatarFallback>
            </Avatar>
          </button>
        </PopoverTrigger>
        <PopoverContent
          class="w-fit max-w-[min(24rem,calc(100vw-2rem))] min-w-52 overflow-hidden p-0"
          align="end"
          :data-slot="popoverSlot"
          v-on="contentListeners"
        >
          <p class="border-b border-border px-3 py-2 text-2xs u-caps text-muted-foreground">
            <slot name="popover-title" :count="hiddenUsers.length">
              {{ popoverTitle ?? $t('Other users') }} · {{ hiddenUsers.length }}
            </slot>
          </p>
          <ul class="max-h-72 divide-y divide-border/60 overflow-y-auto overscroll-contain">
            <li
              v-for="(user, index) in hiddenUsers"
              :key="user.id || user.name || index"
              class="flex min-h-11 items-center gap-2 px-3 py-1.5 hover:bg-secondary/40"
            >
              <component
                :is="hrefFor(user) ? (newTab ? 'a' : Link) : 'div'"
                :href="hrefFor(user)"
                v-bind="
                  newTab && hrefFor(user) ? { target: '_blank', rel: 'noopener noreferrer' } : {}
                "
                :class="[
                  'flex min-w-0 flex-1 items-center gap-2',
                  hrefFor(user) && 'hover:text-brand',
                ]"
              >
                <UserAvatar :user :size="popoverAvatarSize" />
                <span class="min-w-0">
                  <span class="block truncate text-sm font-medium">{{ user.name }}</span>
                  <slot name="user-additional-info" :user />
                </span>
              </component>
            </li>
          </ul>
        </PopoverContent>
      </Popover>
    </div>
    <Avatar
      v-else-if="hasMoreUsers"
      :size="avatarSize"
      class="-ml-2 bg-background ring-2 ring-background"
    >
      <AvatarFallback class="font-medium" :class="textSizeClass">
        +{{ remainingCount }}
      </AvatarFallback>
    </Avatar>
  </div>
</template>

<script setup lang="ts" generic="T extends AvatarUser = AvatarUser">
import { Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';

import {
  Avatar,
  AvatarFallback,
  avatarSizeClasses,
  mapPixelToSize,
  avatarTextSizes,
  type AvatarSize,
} from '@/Components/ui/avatar';
import { Popover, PopoverContent, PopoverTrigger } from '@/Components/ui/popover';
import { useBelow } from '@/Composables/useAtLeast';

import { provideAvatarStack } from './avatarStack';
import { useHoverPopover } from './useHoverPopover';
import type { AvatarUser } from './UserAvatar.vue';
import UserAvatar from './UserAvatar.vue';
import UserPopover from './UserPopover.vue';
import { useUserLink } from './useUserLink';

const props = withDefaults(
  defineProps<{
    users: T[];
    max?: number;
    size?: number | AvatarSize;
    limitByScreen?: boolean;
    /** Render the whole group as a click trigger listing every user. */
    expandable?: boolean;
    /** Set to false to render a static group. */
    clickable?: boolean;
    showWhenEmpty?: boolean;
    hideAvatarsOnMobile?: boolean;
    /** No taller than a line of text, e.g. in a fact row; the touch area reaches past it. */
    compact?: boolean;
    /** Listed people open in a new tab, e.g. from a form with unsaved edits. */
    newTab?: boolean;
    popoverTitle?: string;
    triggerLabel?: string;
    triggerSlot?: string;
    popoverSlot?: string;
  }>(),
  {
    clickable: undefined,
    triggerSlot: 'users-avatar-group',
    popoverSlot: 'users-avatar-group-popover',
  },
);

defineSlots<{
  'trigger-prefix'?: () => unknown;
  'trigger-empty'?: () => unknown;
  'trigger-suffix'?: () => unknown;
  'user-additional-info'?: (props: { user: T }) => unknown;
  'user-actions'?: (props: { user: T }) => unknown;
  /** Replaces the popover's heading; `count` is the number listed below it. */
  'popover-title'?: (props: { count: number }) => unknown;
  'popover-empty'?: () => unknown;
  'popover-footer'?: () => unknown;
}>();

const open = defineModel<boolean>('open', { default: false });
const { onOpenChange, triggerListeners, contentListeners } = useHoverPopover(open);

const { hrefFor } = useUserLink();

const isSmallerThanSm = useBelow('sm');
const isSmallerThanMd = useBelow('md');

const maxVisibleUsers = computed(() => {
  const defaultMax = props.max ?? 4;

  if (!props.limitByScreen) return defaultMax;

  if (isSmallerThanSm.value) return Math.min(defaultMax, 2);
  if (isSmallerThanMd.value) return Math.min(defaultMax, 3);

  return defaultMax;
});

const visibleUsers = computed(() => props.users.slice(0, maxVisibleUsers.value));
const hiddenUsers = computed(() => props.users.slice(maxVisibleUsers.value));
const hasMoreUsers = computed(() => props.users.length > maxVisibleUsers.value);
const remainingCount = computed(() => props.users.length - maxVisibleUsers.value);

const avatarSize = computed<AvatarSize>(() => {
  if (typeof props.size === 'string') {
    return props.size as AvatarSize;
  }
  return mapPixelToSize(props.size);
});

const textSizeClass = computed(() => avatarTextSizes[avatarSize.value]);
const avatarWrapperClass = computed(() => avatarSizeClasses[avatarSize.value]);

const popoverAvatarSize = computed<AvatarSize>(() => {
  const sizeOrder: AvatarSize[] = ['xxs', 'xs', 'sm', 'default', 'lg', 'xl'];
  const currentIndex = sizeOrder.indexOf(avatarSize.value);
  // Popup rows stay at least 24px to keep names readable.
  return sizeOrder[Math.max(1, currentIndex - 1)] ?? 'xs';
});

provideAvatarStack();
</script>
