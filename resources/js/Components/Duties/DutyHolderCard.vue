<template>
  <component
    :is="href ? Link : 'div'"
    :href
    :class="[
      'flex items-center gap-2.5 u-panel px-2.5 py-2 text-left',
      href && interactiveCardClass,
    ]"
  >
    <UserPopover :user="member" size="xxs" :clickable="false" class="shrink-0" />

    <div class="min-w-0 flex-1 leading-tight">
      <div class="flex min-w-0 items-center gap-1.5">
        <span class="truncate text-sm font-medium text-foreground">{{ member.name }}</span>
        <Badge v-if="isDelegated" variant="outline" class="shrink-0">
          {{ $t('Deleguota') }}
        </Badge>
      </div>
      <div class="mt-0.5 flex min-w-0 items-center gap-1 text-xs text-muted-foreground">
        <Calendar class="h-3 w-3 shrink-0" />
        <span class="truncate">{{ tenureLabel }}</span>
      </div>
    </div>
  </component>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calendar } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import UserPopover from '@/Components/Avatars/UserPopover.vue';
import { useUserLink } from '@/Components/Avatars/useUserLink';
import { Badge } from '@/Components/ui/badge';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { interactiveCardClass } from '@/Utils/interactiveCard';

const { formatDateWith } = useDateFormatter();

const props = defineProps<{
  member: App.Entities.User;
}>();

const { href } = useUserLink(() => props.member);

/** Cross-tenant representatives carry a non-null pivot tenant_id. */
const isDelegated = computed(() => props.member.pivot?.tenant_id != null);

const tenureLabel = computed(() => {
  const start = props.member.pivot?.start_date;
  if (!start) {
    return '';
  }
  const startLabel = formatDateWith(start, { year: 'numeric', month: 'short' });
  const end = props.member.pivot?.end_date;
  if (!end || new Date(end) >= new Date()) {
    return `${startLabel} – ${$t('dabar')}`;
  }
  return `${startLabel} – ${formatDateWith(end, { year: 'numeric', month: 'short' })}`;
});
</script>
