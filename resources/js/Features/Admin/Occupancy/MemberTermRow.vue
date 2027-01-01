<template>
  <CollectionRow
    :actions="rowActions"
    :class="ROW_PADDING_CLASS"
    data-slot="member-term-row"
    @select="onSelect"
  >
    <template #lead>
      <UserPopover
        v-if="user.id"
        :user
        :photo-override="assignmentPhoto"
        :size="40"
        class="shrink-0"
      />
      <UserAvatar v-else :user :size="40" decorative class="shrink-0" />
    </template>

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
        <Link
          v-for="mark in nestedMarks"
          :key="mark.duty_id"
          :href="route('duties.show', mark.duty_id)"
          class="relative rounded-sm border border-border bg-card px-1.5 py-0.5 text-xs font-semibold text-foreground hover:underline"
          data-testid="member-term-nested-duty"
        >
          <InflectedDutyName
            :name="mark.name"
            :holder="{ name: user.name, pronouns: mark.duty_pronouns }"
            :use-original-duty-name="mark.use_original_duty_name"
          />
        </Link>
        <span v-if="user.pivot?.via_dutiable_id" :class="chipClass">{{ $t('Ex-officio') }}</span>
        <span v-if="user.pivot?.tenant_id" :class="chipClass">{{
          quotaTenantName ? `${$t('Deleguota')} · ${quotaTenantName}` : $t('Deleguota')
        }}</span>
      </div>
      <p v-if="contactEmail" class="truncate text-xs text-muted-foreground">
        {{ contactEmail }}
      </p>
      <p
        class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground tabular-nums"
      >
        <span class="flex items-center gap-1"
          ><Calendar class="size-3 shrink-0" aria-hidden="true" />{{ tenure }}</span
        >
        <span
          v-if="ordinalLabel"
          class="font-medium text-foreground"
          data-testid="member-term-cadence"
          >{{ ordinalLabel }}</span
        >
      </p>
      <p
        v-if="studyScope"
        class="mt-1 text-xs text-muted-foreground"
        data-testid="member-term-study-scope"
      >
        {{ studyScope }}
      </p>
      <slot name="detail" />
      <p v-if="dutyName" class="text-xs text-muted-foreground" data-testid="member-term-duty-name">
        {{ $t('Kaip') }}: <InflectedDutyName :name="dutyName" />
      </p>
    </div>
  </CollectionRow>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calendar, CalendarCheck, Edit3 } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import UserPopover from '@/Components/Avatars/UserPopover.vue';
import { useUserLink } from '@/Components/Avatars/useUserLink';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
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
      study_program_note?: string | { lt?: string | null; en?: string | null } | null;
    };
  };
  canManage: boolean;
  cadenceOrdinal?: number;
  /** Duties chosen from this one that the person holds now. */
  nestedMarks?: {
    duty_id: string;
    name: string;
    use_original_duty_name: boolean;
    duty_pronouns: { lt: string; en: string };
  }[];
  /** The duty's name during this term, when it differs from today's (a former name or a predecessor). */
  dutyName?: string | null;
  /** The padalinys whose quota a delegated seat counts toward. */
  quotaTenantName?: string | null;
  /** Ended terms never display contacts in the list, even when the editor payload carries them. */
  hideContacts?: boolean;
}>();

defineSlots<{
  /** What the list is about besides the person, e.g. which duty the term is in. */
  detail?: () => unknown;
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

const chipClass =
  'rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground';

const studyScope = computed(() => studyScopeLabel(props.user.pivot));

const status = computed(() => termStatus(props.user.pivot ?? {}));

const contactEmail = computed(() =>
  props.hideContacts || status.value === 'ended'
    ? null
    : props.user.pivot?.additional_email || props.user.email || null,
);

// Ex-officio terms follow their source, and a term that is over has nothing left to end.
const canEnd = computed(() => status.value === 'current' && !props.user.pivot?.via_dutiable_id);

const rowActions = computed<CollectionRowAction[]>(() => {
  if (!props.canManage) {
    return [];
  }

  return [
    { key: 'edit', label: $t('common.edit'), icon: Edit3, role: 'edit' },
    ...(canEnd.value
      ? [{ key: 'end', label: $t('Užbaigti pareigas'), icon: CalendarCheck, menuOnly: true }]
      : []),
  ];
});

const onSelect = (key: string) => {
  if (key === 'end') {
    emit('end');
    return;
  }

  if (key === 'edit') {
    emit('edit');
  }
};

const englishOrdinals = new Intl.PluralRules('en', { type: 'ordinal' });
const ordinalLabel = computed(() => {
  const number = props.cadenceOrdinal ?? 0;
  if (number < 2) {
    return null;
  }

  const ending =
    getActiveLanguage() === 'lt'
      ? number % 10 === 3 && number % 100 !== 13
        ? 'ioji'
        : 'oji'
      : { one: 'st', two: 'nd', few: 'rd', other: 'th', many: 'th', zero: 'th' }[
          englishOrdinals.select(number)
        ];

  return $t('dutiables.cadence_ordinal', { number: String(number), ending });
});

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
