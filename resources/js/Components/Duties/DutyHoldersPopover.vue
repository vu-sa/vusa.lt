<template>
  <UsersAvatarGroup
    v-if="holders.length || canManage"
    v-model:open="open"
    :users="holders"
    :max
    size="xs"
    expandable
    show-when-empty
    limit-by-screen
    :new-tab
    :popover-title="$t('Užima')"
    :trigger-label
    trigger-slot="duty-holders-trigger"
    popover-slot="duty-holders-popover"
  >
    <template v-if="!avatarsOnly" #trigger-prefix>
      <span class="whitespace-nowrap">{{ visibleLabel }}</span>
    </template>
    <template #trigger-empty>
      <span
        class="flex size-6 items-center justify-center border border-dashed border-muted-foreground/50"
      >
        <UserPlus class="size-3.5" aria-hidden="true" />
      </span>
    </template>
    <template v-if="!avatarsOnly" #trigger-suffix>
      <span v-if="holders.length === 1" class="hidden max-w-40 truncate sm:inline">{{
        holders[0]!.name
      }}</span>
    </template>

    <template #user-additional-info="{ user }">
      <span v-if="user.pivot?.start_date" class="block text-xs text-muted-foreground tabular-nums">
        {{ $t('nuo') }} {{ formatDate(user.pivot.start_date) }}
      </span>
    </template>

    <template #user-actions="{ user }">
      <Button
        v-if="canManage && user.pivot?.id"
        type="button"
        variant="ghost"
        size="sm"
        class="shrink-0"
        :aria-label="`${entityText('edit', 'dutiable')}: ${user.name}`"
        :title="entityText('edit', 'dutiable')"
        @click="editTerm(user)"
      >
        <CalendarCog class="size-4 text-muted-foreground" aria-hidden="true" />
        {{ $t('Keisti laikotarpį') }}
      </Button>
    </template>

    <template #popover-empty>
      <p class="px-3 py-3 text-sm text-status-attention">
        {{ $t('Neužimta') }}
      </p>
    </template>

    <template #popover-footer>
      <PopoverFooterAction
        v-if="canManage"
        voice="sentence"
        class="border-t border-border"
        data-slot="duty-holders-assign"
        @click="assign"
      >
        <UserPlus class="size-4" aria-hidden="true" />
        {{ $t('Pridėti asmenį') }}
      </PopoverFooterAction>
    </template>
  </UsersAvatarGroup>
</template>

<script setup lang="ts">
import { CalendarCog, UserPlus } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import { Button } from '@/Components/ui/button';
import { PopoverFooterAction } from '@/Components/ui/popover';
import type { UserWithPivot } from '@/Types/DutyAssignment';
import { formatDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';

/** Who holds a duty, behind its avatars: each holder's term can be edited from here. */
const props = withDefaults(
  defineProps<{
    holders: UserWithPivot[];
    canManage?: boolean;
    max?: number;
    /** Without the "Užima" label and name, for narrow rows. */
    avatarsOnly?: boolean;
    newTab?: boolean;
  }>(),
  {
    max: 4,
  },
);

const emit = defineEmits<{
  assign: [];
  'edit-term': [user: UserWithPivot];
  opened: [];
}>();

const open = ref(false);
watch(open, (value) => {
  if (value) {
    emit('opened');
  }
});

const visibleLabel = computed(() =>
  props.holders.length > 2 ? `${$t('Užima')} ${props.holders.length}` : $t('Užima'),
);

const triggerLabel = computed(
  () =>
    `${visibleLabel.value}: ${
      props.holders.length ? props.holders.map((user) => user.name).join(', ') : $t('Neužimta')
    }`,
);

const editTerm = (user: UserWithPivot) => {
  open.value = false;
  emit('edit-term', user);
};

const assign = () => {
  open.value = false;
  emit('assign');
};
</script>
