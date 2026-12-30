<template>
  <OverviewSection
    variant="home"
    content-ruled
    :title="$t('Pareigybės')"
    :icon="Briefcase"
    :count="showsTrashed ? trashedDuties.length : (totalCount ?? duties.length)"
    data-slot="institution-duties-section"
    :data-dirty="reordering || undefined"
  >
    <template v-if="canManage || canCreate || canMerge || preview || trashedDuties.length" #actions>
      <SectionHeaderAction
        v-if="preview"
        :label="
          remainingCount
            ? `${entityText('all', 'duty')} · +${remainingCount}`
            : entityText('all', 'duty')
        "
        trailing-chevron
        @click="$emit('view-all')"
      />
      <template v-if="reordering">
        <SectionHeaderAction
          tone="muted"
          :label="$t('common.cancel')"
          :disabled="saving"
          @click="cancelReorder"
        />
        <SectionHeaderAction
          :icon="Save"
          :label="$t('Išsaugoti tvarką')"
          :disabled="saving || !changed"
          @click="saveOrder"
        />
      </template>
      <template v-else-if="merging">
        <SectionHeaderAction tone="muted" :label="$t('common.cancel')" @click="stopMerging" />
        <SectionHeaderAction
          :icon="Merge"
          :label="`${$t('common.merge')} · ${mergeIds.length}`"
          :disabled="mergeIds.length < 2"
          data-slot="duties-merge-selected"
          @click="mergeOpen = true"
        />
      </template>
      <SectionHeaderAction
        v-else-if="showsTrashed"
        tone="muted"
        :label="$t('trash.live_duties')"
        data-slot="duties-trash-toggle"
        @click="trashOpen = false"
      />
      <template v-else-if="!preview">
        <SectionHeaderAction
          v-if="trashedDuties.length"
          tone="muted"
          :icon="Trash2"
          :label="$t('trash.deleted_duties', { count: String(trashedDuties.length) })"
          data-slot="duties-trash-toggle"
          @click="trashOpen = true"
        />
        <SectionHeaderAction
          v-if="canManage && duties.length > 1"
          ref="reorderAction"
          tone="muted"
          :icon="ArrowDownUp"
          :label="$t('Keisti tvarką')"
          :attention="pointToReorder"
          @click="startReorder"
        />
        <SectionHeaderAction
          v-if="canMerge && mergeable.length > 1"
          tone="muted"
          :icon="Merge"
          :label="$t('Sujungti pareigybes')"
          @click="merging = true"
        />
        <SectionHeaderAction
          v-if="canCreate"
          :icon="Plus"
          :label="entityText('new', 'duty')"
          :href="route('duties.create', { institution_id: institutionId })"
        />
      </template>
    </template>

    <CollectionRowList
      v-if="showsTrashed"
      :items="trashedDuties"
      frame="panel"
      :item-key="(duty: TrashedDuty) => duty.id"
    >
      <template #default="{ item: duty }">
        <CollectionRow
          :actions="[restoreAction]"
          :class="ROW_PADDING_CLASS"
          data-slot="institution-trashed-duty-row"
          @select="restore(duty)"
        >
          <CollectionPrimaryCell
            :title="duty.name || $t('Be pavadinimo')"
            title-lines="wrap"
            :sub="
              duty.deleted_at
                ? $t('trash.deleted_on', { date: formatDate(duty.deleted_at) })
                : undefined
            "
          />
          <TrashedHolders :holders="duty.holders" />
        </CollectionRow>
      </template>
    </CollectionRowList>

    <EmptyState
      v-else-if="duties.length === 0"
      :title="entityText('none', 'duty')"
      :description="$t('Šiai institucijai dar nėra priskirta pareigybių.')"
      :icon="preview ? Briefcase : undefined"
      :action-label="canCreate ? $t('Sukurti pirmą pareigybę') : undefined"
      :action-href="
        canCreate ? route('duties.create', { institution_id: institutionId }) : undefined
      "
    />

    <component
      :is="reordering ? SortableRowList : CollectionRowList"
      v-else
      v-bind="reordering ? { disabled: saving, itemLabel: dutyName } : {}"
      :items="reordering ? draft : duties"
      frame="panel"
      :item-key="(duty: DutyWithUsers) => String(duty.id)"
      :row-muted="(duty: DutyWithUsers) => duty.is_active === false"
      @update:items="draft = $event"
    >
      <template #default="{ item: duty }">
        <CollectionRow
          :actions="reordering || merging ? [] : rowActions(duty)"
          :class="ROW_PADDING_CLASS"
          data-slot="institution-duty-row"
          @select="(key) => selectRowAction(key, duty)"
        >
          <template v-if="merging" #lead>
            <label class="flex size-4 items-center justify-center pointer-coarse:size-11">
              <Checkbox
                v-if="(duty as DutyWithUsers).is_active !== false"
                :model-value="mergeIds.includes(String((duty as DutyWithUsers).id))"
                :aria-label="dutyName(duty as DutyWithUsers)"
                @update:model-value="(value) => toggleMerge(duty as DutyWithUsers, value === true)"
              />
            </label>
          </template>
          <div class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:flex-nowrap">
            <CollectionPrimaryCell
              :title="dutyName(duty)"
              title-lines="wrap"
              :href="route('duties.show', duty.id)"
              class="min-w-0 flex-1"
            >
              <InflectedDutyName
                :name="dutyName(duty)"
                :use-original-duty-name="fixedDutyNames.has(duty.id)"
              />
              <template #sub>
                <template v-for="(part, index) in rowFacts(duty)" :key="part.text">
                  <span v-if="index > 0" aria-hidden="true"> · </span>
                  <span :class="part.attention && 'text-status-attention'">{{ part.text }}</span>
                </template>
              </template>
            </CollectionPrimaryCell>
            <LastDutyMembers
              v-if="(duty as DutyWithUsers).last_members?.length"
              :members="(duty as DutyWithUsers).last_members!"
              class="order-last basis-full sm:order-none sm:max-w-1/2 sm:basis-auto"
            />
            <!-- Term editing used to sit beside each person; the first row says where it went. -->
            <SpotlightPopover
              v-if="canManage && !reordering && !merging && duty === duties[0]"
              :title="$t('dutiables.holders_spotlight.title')"
              :description="$t('dutiables.holders_spotlight.description')"
              :is-dismissed="holdersSpotlight.isDismissed.value"
              align="end"
              @dismiss="holdersSpotlight.dismiss()"
            >
              <DutyHoldersPopover
                :holders="duty.current_users ?? []"
                can-manage
                @opened="holdersSpotlight.dismiss()"
                @assign="$emit('assign', duty)"
                @edit-term="(user) => $emit('edit-term', duty, user)"
              />
            </SpotlightPopover>
            <DutyHoldersPopover
              v-else
              :holders="duty.current_users ?? []"
              :can-manage="canManage && !reordering && !merging"
              @assign="$emit('assign', duty)"
              @edit-term="(user) => $emit('edit-term', duty, user)"
            />
          </div>
        </CollectionRow>
      </template>
    </component>
    <RestoreRelatedDialog v-if="trashedDuties.length" />
    <MergeRecordsDialog
      v-if="canMerge"
      :open="mergeOpen"
      type="duties"
      :records="mergeRecords"
      :submit-url="route('duties.mergeDuties')"
      target-field="target_duty_id"
      source-field="source_duty_ids"
      :extra-payload="{ stay: true }"
      @close="mergeOpen = false"
      @merged="stopMerging"
    />
  </OverviewSection>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
  ArrowDownUp,
  Briefcase,
  Merge,
  Pencil,
  Plus,
  RotateCcw,
  Save,
  Trash2,
  UserPlus,
} from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, onMounted, ref, useTemplateRef } from 'vue';

import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import RestoreRelatedDialog from '@/Components/Collection/RestoreRelatedDialog.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import SortableRowList from '@/Components/Collection/SortableRowList.vue';
import { useRestoreWithRelated } from '@/Components/Collection/useRestoreWithRelated';
import DutyHoldersPopover from '@/Components/Duties/DutyHoldersPopover.vue';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import LastDutyMembers from '@/Components/Duties/LastDutyMembers.vue';
import TrashedHolders, { type TrashedHolder } from '@/Components/Institutions/TrashedHolders.vue';
import { EmptyState, OverviewSection, SectionHeaderAction } from '@/Components/Patterns';
import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { Checkbox } from '@/Components/ui/checkbox';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type { DutyWithUsers, UserWithPivot } from '@/Types/DutyAssignment';
import { formatDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import {
  changeDutyNameEndings,
  getDutyNameGenderVariants,
  resolveDutyNameGender,
} from '@/Utils/String';

const MergeRecordsDialog = defineAsyncComponent(
  () => import('@/Components/Merge/MergeRecordsDialog.vue'),
);

export interface TrashedDuty {
  id: string;
  name: string;
  deleted_at: string | null;
  holders: TrashedHolder[];
}

const props = withDefaults(
  defineProps<{
    duties: DutyWithUsers[];
    institutionId: string | number;
    /** `institutions.update` on this record: reordering and assigning both hang off it. */
    canManage?: boolean;
    canCreate?: boolean;
    canMerge?: boolean;
    preview?: boolean;
    totalCount?: number;
    /** The reader came here to reorder: scroll to "Keisti tvarką" and point it out. */
    highlightReorder?: boolean;
    /** Deleted duties the reader may restore. */
    trashedDuties?: TrashedDuty[];
  }>(),
  { trashedDuties: () => [] },
);

const emit = defineEmits<{
  'view-all': [];
  assign: [duty: DutyWithUsers];
  'edit-term': [duty: DutyWithUsers, user: UserWithPivot];
}>();

const remainingCount = computed(() =>
  Math.max(0, (props.totalCount ?? props.duties.length) - props.duties.length),
);

const holdersSpotlight = useFeatureSpotlight('duty-holders-popover-v1');

const page = usePage();
const baseDutyName = (duty: DutyWithUsers) =>
  getTranslatedValue(duty.name, page.props.app.locale, '—');

const fixedDutyNames = computed(() => {
  const names = new Map<DutyWithUsers['id'], string>();
  if (page.props.app.locale !== 'lt') return names;

  for (const duty of props.duties) {
    const holders = duty.current_users ?? [];
    const first = holders[0];
    const name = baseDutyName(duty);
    if (!first || !getDutyNameGenderVariants(name)) continue;

    const genderOf = (holder: UserWithPivot) =>
      holder.pivot?.use_original_duty_name
        ? null
        : resolveDutyNameGender(holder, 'lt', holder.duty_pronouns);
    const gender = genderOf(first);
    if (
      (gender === 'feminine' || gender === 'masculine') &&
      holders.every((holder) => genderOf(holder) === gender)
    ) {
      names.set(duty.id, changeDutyNameEndings(first, name, 'lt', first.duty_pronouns));
    }
  }

  return names;
});

const dutyName = (duty: DutyWithUsers) => fixedDutyNames.value.get(duty.id) ?? baseDutyName(duty);

/** Whoever starts next; people starting on a later date wait for their turn. */
const nextHolders = (duty: DutyWithUsers) => {
  const upcoming = duty.upcoming_users ?? [];
  const start = upcoming[0]?.pivot?.start_date;
  if (!start) return null;

  const names = upcoming
    .filter((user) => user.pivot?.start_date === start)
    .map((user) => user.name);
  const shown = names.slice(0, 2).join(', ') + (names.length > 2 ? ` +${names.length - 2}` : '');

  return {
    text: $t('dutiables.next_holders', { date: formatDate(start), names: shown }),
    attention: false,
  };
};

/** The institution is the page itself, so a row says only how full the duty is and where to write. */
const rowFacts = (duty: DutyWithUsers) => {
  const holders = duty.current_users?.length ?? 0;
  const occupancy =
    holders === 0
      ? duty.is_active === false
        ? null
        : { text: $t('Neužimta'), attention: true }
      : duty.places_to_occupy
        ? {
            text: $t('Užimta :count iš :places', {
              count: String(holders),
              places: String(duty.places_to_occupy),
            }),
            attention: false,
          }
        : null;

  return [
    occupancy,
    nextHolders(duty),
    duty.email ? { text: duty.email, attention: false } : null,
  ].filter((part): part is { text: string; attention: boolean } => part !== null);
};

// The same set as a duty's row in the collection, with assigning as the step a manager takes here.
const rowActions = (duty: DutyWithUsers): AdminRecordAction[] =>
  props.canManage
    ? [
        { key: 'assign', label: $t('Pridėti asmenį'), icon: UserPlus, primary: true },
        {
          key: 'edit',
          label: $t('common.edit'),
          icon: Pencil,
          role: 'edit',
          menuOnly: true,
          href: route('duties.edit', duty.id),
        },
      ]
    : [];

const selectRowAction = (key: string, duty: DutyWithUsers) => {
  if (key === 'assign') {
    emit('assign', duty);
  }
};

const trashOpen = ref(false);
/** Closes by itself once the last one is restored. */
const showsTrashed = computed(() => trashOpen.value && props.trashedDuties.length > 0);
const restoreAction: AdminRecordAction = {
  key: 'restore',
  label: $t('common.restore'),
  icon: RotateCcw,
  primary: true,
};
const { restoreWithRelated } = useRestoreWithRelated();

const restore = (duty: TrashedDuty) =>
  restoreWithRelated({
    collection: 'duties',
    ids: [duty.id],
    name: duty.name,
    restore: (related) =>
      router.patch(
        related ? route('trash.bulkRestore', 'duties') : route('duties.restore', duty.id),
        related ? { ids: [duty.id], related } : {},
        { preserveScroll: true },
      ),
  });

const merging = ref(false);
const mergeOpen = ref(false);
const mergeIds = ref<string[]>([]);
/** The server refuses archived duties. */
const mergeable = computed(() => props.duties.filter((duty) => duty.is_active !== false));
/** Duplicates often share a name, so holders and the address tell them apart. */
const mergeRecords = computed(() =>
  mergeable.value
    .filter((duty) => mergeIds.value.includes(String(duty.id)))
    .map((duty) => ({
      id: String(duty.id),
      label: dutyName(duty),
      context: [
        duty.current_users?.map((user) => user.name).join(', ') || $t('Neužimta'),
        duty.email,
      ]
        .filter(Boolean)
        .join(' · '),
    })),
);

const toggleMerge = (duty: DutyWithUsers, selected: boolean) => {
  const others = mergeIds.value.filter((id) => id !== String(duty.id));
  mergeIds.value = selected ? [...others, String(duty.id)] : others;
};

const stopMerging = () => {
  merging.value = false;
  mergeOpen.value = false;
  mergeIds.value = [];
};

const reordering = ref(false);
const saving = ref(false);
const draft = ref<DutyWithUsers[]>([]);

const changed = computed(() =>
  draft.value.some((duty, index) => String(duty.id) !== String(props.duties[index]?.id)),
);

const reorderAction = useTemplateRef<{ $el: HTMLElement }>('reorderAction');
const pointToReorder = ref(props.highlightReorder);

onMounted(() => {
  if (pointToReorder.value) {
    reorderAction.value?.$el.scrollIntoView?.({ block: 'center' });
  }
});

const startReorder = () => {
  pointToReorder.value = false;
  draft.value = props.duties.map((duty) => ({ ...duty }));
  reordering.value = true;
};

const cancelReorder = () => {
  reordering.value = false;
  draft.value = [];
};

const saveOrder = () => {
  saving.value = true;

  router.post(
    route('institutions.reorderDuties'),
    { duties: draft.value.map((duty, order) => ({ id: duty.id, order })) },
    {
      preserveScroll: true,
      onSuccess: () => cancelReorder(),
      onFinish: () => {
        saving.value = false;
      },
    },
  );
};
</script>
