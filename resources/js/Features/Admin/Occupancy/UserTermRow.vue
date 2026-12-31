<template>
  <CollectionRow
    :actions="rowActions"
    :class="[ROW_PADDING_CLASS, nested && 'ml-3 border-l border-border pl-3 sm:ml-6 sm:pl-4']"
    data-slot="user-term-row"
    :data-nested="nested || undefined"
    @select="onSelect"
  >
    <div class="min-w-0 space-y-1">
      <div class="flex flex-wrap items-center gap-2">
        <Link :href="route('duties.show', duty.id)" class="max-w-full min-w-0 hover:underline">
          <DutyLabel
            :duty="{ name: nameDuringTerm, institution: duty.institution }"
            :holder
            :use-original-duty-name="Boolean(term.use_original_duty_name)"
          />
        </Link>
        <span v-if="term.via_dutiable_id" :class="chipClass">{{ $t('Ex-officio') }}</span>
        <span v-if="term.tenant_id" :class="chipClass">{{ $t('Deleguota') }}</span>
        <span v-if="status === 'upcoming'" :class="chipClass">{{ $t('Būsima') }}</span>
      </div>
      <p v-if="sourceLabel" class="text-xs text-muted-foreground" data-testid="seat-source">
        {{ $t('users.terms.via_duty', { duty: sourceLabel }) }}
      </p>
      <p class="flex items-center gap-1 text-xs text-muted-foreground tabular-nums">
        <Calendar class="size-3 shrink-0" aria-hidden="true" />
        {{ tenure }}
      </p>
      <p
        v-if="studyScope"
        class="text-xs text-muted-foreground"
        data-testid="user-term-study-scope"
      >
        {{ studyScope }}
      </p>
      <p v-if="term.additional_email" class="truncate text-xs text-muted-foreground">
        {{ $t('Kontaktinis') }}: <span class="text-foreground">{{ term.additional_email }}</span>
      </p>
      <p
        v-if="missingStudyProgram"
        class="flex items-center gap-1 text-xs text-status-attention"
        data-testid="missing-study-program"
      >
        <TriangleAlert class="size-3 shrink-0" aria-hidden="true" />
        {{
          $t(
            'Ši pareigybė grupuoja kontaktus pagal studijų programą, bet priskyrimui ji nenurodyta.',
          )
        }}
      </p>
    </div>
  </CollectionRow>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calendar, CalendarCheck, Edit3, TriangleAlert } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import DutyLabel, { type DutyLabelHolder } from '@/Components/Duties/DutyLabel.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { dutyNameOn, termStatus, type FormerDutyName } from '@/Utils/occupancy';
import { studyScopeLabel } from '@/Utils/studyLevels';

const { formatDateWith } = useDateFormatter();

interface Term {
  id?: string;
  start_date?: string | null;
  end_date?: string | null;
  additional_email?: string | null;
  use_original_duty_name?: boolean | null;
  via_dutiable_id?: string | null;
  tenant_id?: number | null;
  study_programs?: { id: string; name?: string }[];
  study_degrees?: string[];
  study_program_note?: string | { lt?: string | null; en?: string | null } | null;
}

const props = defineProps<{
  /** A duty of the person, with its institution and the term (`pivot`) they hold it in. */
  duty: {
    id: string | number;
    name: string;
    contacts_grouping?: string | null;
    former_names?: FormerDutyName[] | null;
    institution?: {
      name: string;
      is_active?: boolean | number;
      tenant?: { shortname?: string | null } | null;
    } | null;
    pivot?: Term | null;
  };
  /** Whose duty it is: the name ending follows their pronouns. */
  holder?: DutyLabelHolder | null;
  canManage: boolean;
  nested?: boolean;
  sourceLabel?: string;
}>();

const emit = defineEmits<{
  (e: 'edit'): void;
  (e: 'end'): void;
}>();

const chipClass =
  'rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-medium text-muted-foreground';

const term = computed<Term>(() => props.duty.pivot ?? {});
const status = computed(() => termStatus(term.value));
const nameDuringTerm = computed(() =>
  dutyNameOn(props.duty.name, props.duty.former_names, term.value.start_date),
);

// Ex-officio terms follow their source, and a term that is over has nothing left to end.
const canEnd = computed(() => status.value === 'current' && !term.value.via_dutiable_id);

const rowActions = computed<CollectionRowAction[]>(() => {
  if (!props.canManage) {
    return [];
  }

  return [
    { key: 'edit', label: $t('common.edit'), icon: Edit3, role: 'edit', menuOnly: true },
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

// A duty that groups its public contacts by programme has nothing to group this term under.
const missingStudyProgram = computed(
  () =>
    props.duty.contacts_grouping === 'study_program' &&
    !term.value.study_programs?.length &&
    !term.value.study_degrees?.length &&
    status.value !== 'ended',
);

const studyScope = computed(() => studyScopeLabel(term.value));

const tenure = computed(() => {
  const start = term.value.start_date;

  if (!start) {
    return '';
  }

  const label = (value: string) => formatDateWith(value, { year: 'numeric', month: 'short' });
  const end = term.value.end_date;

  return `${label(start)} – ${end ? label(end) : $t('dabar')}`;
});
</script>
