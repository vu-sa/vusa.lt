<template>
  <span
    class="inline-flex max-w-full min-w-0 items-center gap-1.5 text-xs text-muted-foreground"
    data-slot="last-duty-members"
  >
    <span class="sr-only">{{ $t('dutiables.last_member') }}:</span>
    <UserAvatar
      v-for="member in shown"
      :key="member.id"
      :user="member"
      size="xxs"
      decorative
      class="shrink-0 [&_img]:opacity-50 [&_img]:grayscale"
    />
    <span class="min-w-0" :class="stacked ? 'flex flex-col' : 'break-words'">
      <span :class="stacked && 'truncate'">{{ names }}</span>
      <span v-if="!stacked" aria-hidden="true"> · </span>
      <span class="whitespace-nowrap tabular-nums">{{
        $t('organizacija.overview.ends_on', { date: formatDate(members[0]!.end_date) })
      }}</span>
    </span>
  </span>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import type { LastDutyMember } from '@/Types/DutyAssignment';
import { formatDate } from '@/Utils/dateTime';

const NAMED_LIMIT = 2;

/** Who held a duty last and until when, for a duty nobody holds now. Pass at least one member; they all left the same day. */
const props = defineProps<{
  members: LastDutyMember[];
  /** The date under the name, for a narrow table cell. */
  stacked?: boolean;
}>();

const shown = computed(() => props.members.slice(0, NAMED_LIMIT));
const names = computed(
  () =>
    shown.value.map((member) => member.name).join(', ') +
    (props.members.length > NAMED_LIMIT ? ` +${props.members.length - NAMED_LIMIT}` : ''),
);
</script>
