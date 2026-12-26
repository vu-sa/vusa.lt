<template>
  <div class="@container/term">
    <div class="flex flex-col gap-3 py-4 @lg/term:flex-row @lg/term:items-center @lg/term:justify-between" data-slot="member-term-row">
      <div class="flex min-w-0 items-start gap-3">
        <UserPopover :user :photo-override="assignmentPhoto" :size="40" class="shrink-0" />
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <component
              :is="href ? Link : 'span'"
              :href
              class="truncate text-sm font-semibold text-foreground"
              :class="href && 'hover:underline'"
            >
              {{ user.name }}
            </component>
            <span v-if="user.pivot?.via_dutiable_id" :class="chipClass">{{ $t('Ex-officio') }}</span>
            <span v-if="user.pivot?.tenant_id" :class="chipClass">{{ quotaTenantName ? `${$t('Deleguota')} · ${quotaTenantName}` : $t('Deleguota') }}</span>
          </div>
          <p v-if="user.pivot?.additional_email || user.email" class="truncate text-xs text-muted-foreground">
            {{ user.pivot?.additional_email || user.email }}
          </p>
          <p class="mt-1 flex items-center gap-1 text-xs text-muted-foreground">
            <Calendar class="size-3 shrink-0" />
            <span>{{ tenure }}</span>
          </p>
          <p v-if="studyScope" class="mt-1 text-xs text-muted-foreground" data-testid="member-term-study-scope">
            {{ studyScope }}
          </p>
          <p v-if="dutyName" class="text-xs text-muted-foreground" data-testid="member-term-duty-name">
            {{ $t('Kaip') }}: <InflectedDutyName :name="dutyName" />
          </p>
        </div>
      </div>

      <div v-if="canManage" class="flex shrink-0 items-center gap-2">
        <Button variant="ghost" size="sm" class="u-touch" data-testid="member-term-edit" @click="emit('edit')">
          <Edit3 class="size-3.5" />
          {{ $t('common.edit') }}
        </Button>
        <Button v-if="canEnd" variant="ghost" size="sm" class="u-touch" @click="emit('end')">
          <CalendarCheck class="size-3.5" />
          {{ $t('Užbaigti pareigas') }}
        </Button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { Calendar, CalendarCheck, Edit3 } from '@lucide/vue';
import { computed } from 'vue';

import UserPopover from '@/Components/Avatars/UserPopover.vue';
import { useUserLink } from '@/Components/Avatars/useUserLink';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { termStatus } from '@/Utils/occupancy';
import { studyScopeLabel } from '@/Utils/studyLevels';

const { formatDateWith } = useDateFormatter();

const props = defineProps<{
  user: {
    id: string | number;
    name: string;
    email?: string | null;
    profile_photo_path?: string | null;
    profile_photo_focal_point?: string | null;
    pivot?: {
      start_date?: string | null;
      end_date?: string | null;
      via_dutiable_id?: string | null;
      tenant_id?: number | null;
      additional_email?: string | null;
      additional_photo?: string | null;
      additional_photo_focal_point?: string | null;
      study_programs?: { name?: string }[];
      study_degrees?: string[];
    };
  };
  canManage: boolean;
  /** The duty's name during this term, when it differs from today's (a former name or a predecessor). */
  dutyName?: string | null;
  /** The padalinys whose quota a delegated seat counts toward. */
  quotaTenantName?: string | null;
}>();

const emit = defineEmits<{
  (e: 'edit'): void;
  (e: 'end'): void;
}>();

const { href } = useUserLink(() => props.user);

const assignmentPhoto = computed(() => {
  const term = props.user.pivot;
  return term?.additional_photo
    ? { path: term.additional_photo, focalPoint: term.additional_photo_focal_point }
    : undefined;
});

const chipClass = 'rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground';

const studyScope = computed(() => studyScopeLabel(props.user.pivot));

const status = computed(() => termStatus(props.user.pivot ?? {}));

// Ex-officio terms follow their source, and a term that is over has nothing left to end.
const canEnd = computed(() => status.value === 'current' && !props.user.pivot?.via_dutiable_id);

const tenure = computed(() => {
  const start = props.user.pivot?.start_date;

  if (!start) {
    return '';
  }

  const label = (value: string) => formatDateWith(value, { year: 'numeric', month: 'short' });
  const end = props.user.pivot?.end_date;

  return `${label(start)} – ${end ? label(end) : $t('dabar')}`;
});
</script>
