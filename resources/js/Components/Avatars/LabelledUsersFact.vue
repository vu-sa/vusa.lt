<template>
  <span
    v-if="users.length === 1"
    class="flex min-w-0 items-center gap-2"
    data-slot="labelled-users-fact"
  >
    <span class="shrink-0 font-normal text-muted-foreground">{{ label }}</span>
    <UserAvatar :user="users[0]!" size="xs" class="shrink-0" />
    <span class="min-w-0">{{ users[0]!.name }}</span>
  </span>
  <UsersAvatarGroup
    v-else
    :users
    :max="4"
    size="xs"
    expandable
    compact
    :popover-title
    :trigger-label="`${label}: ${users.map((user) => user.name).join(', ')}`"
  >
    <template #trigger-prefix>
      <span class="text-[13px] whitespace-nowrap">{{ label }}</span>
    </template>
  </UsersAvatarGroup>
</template>

<script setup lang="ts">
import UserAvatar, { type AvatarUser } from './UserAvatar.vue';
import UsersAvatarGroup from './UsersAvatarGroup.vue';

/** People in a compact record fact, after the verb saying what they do: one by name, several as a stack that expands. */
defineProps<{
  label: string;
  popoverTitle: string;
  users: AvatarUser[];
}>();
</script>
