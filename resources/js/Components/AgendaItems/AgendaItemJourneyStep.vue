<template>
  <li class="group/step relative flex gap-3" :data-step="step">
    <span class="flex shrink-0 flex-col items-center" aria-hidden="true">
      <component :is="icon" :class="['mt-0.5 size-5 shrink-0', iconClass]" />
      <span class="mt-1.5 w-px flex-1 bg-border group-last/step:hidden" />
    </span>
    <div class="min-w-0 flex-1 space-y-3 pb-6 group-last/step:pb-0">
      <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
          <Link
            v-if="href"
            :href
            class="relative min-w-0 font-semibold wrap-anywhere text-foreground underline decoration-foreground/40 underline-offset-4 before:absolute before:inset-x-0 before:-inset-y-2.5 hover:decoration-foreground"
          >
            {{ institution }}
          </Link>
          <span
            v-else
            :class="[
              'min-w-0 wrap-anywhere',
              upcoming ? 'text-muted-foreground' : 'font-semibold text-foreground',
            ]"
            >{{ institution }}</span
          >
          <UsersAvatarGroup
            v-if="members.length"
            :users="members"
            :max="4"
            size="xs"
            expandable
            compact
            :popover-title="$t('pending_agenda.members')"
            :trigger-label="`${$t('pending_agenda.members')}, ${institution}: ${members.map(({ name }) => name).join(', ')}`"
            trigger-slot="journey-members"
          />
        </div>
        <!-- The step's own icon already shows the status. -->
        <span
          class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-sm text-muted-foreground [&>[data-slot=status-text]>svg]:hidden"
        >
          <slot name="state" />
        </span>
      </div>
      <slot />
    </div>
  </li>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import type { Component } from 'vue';

import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import type { ConfirmationPerson } from '@/Types/PendingAgendaItem';

/** One institution on the item's way. */
defineProps<{
  step: 'from' | 'here' | 'to' | 'next';
  institution: string;
  members: ConfirmationPerson[];
  icon: Component;
  iconClass?: string;
  href?: string | null;
  /** Not there yet: the item goes on only once this one is confirmed. */
  upcoming?: boolean;
}>();
</script>
