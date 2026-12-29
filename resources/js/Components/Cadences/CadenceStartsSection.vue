<template>
  <div data-slot="cadence-starts-section" class="space-y-6">
    <div class="space-y-3">
      <p class="text-sm" data-slot="cadence-summary">
        <template v-if="source">
          {{ $t('cadences.institution.follows') }}
          <Link
            :href="route('institutions.show', source.id)"
            class="font-semibold underline-offset-4 hover:underline"
            >{{ source.name }}</Link
          >
        </template>
        <template v-else-if="starts.length === 0">
          {{ $t('cadences.institution.shared_dates') }}
          <span v-if="current" class="text-muted-foreground tabular-nums">
            · {{ current.label }}
          </span>
        </template>
      </p>

      <ul v-if="rows.length" :class="ROW_LIST_BOX_CLASS">
        <li v-for="row in rows" :key="row.start.id" :class="ROW_ITEM_CLASS">
          <CollectionRow
            :actions="ROW_ACTIONS"
            :class="['min-w-0 flex-1', ROW_PADDING_CLASS]"
            data-slot="cadence-start-row"
            @select="(key) => (key === 'edit' ? openForm(row.start) : (toDelete = row))"
          >
            <template #lead>
              <DateBadge :date="row.start.date" />
            </template>
            <p class="truncate font-semibold text-foreground">{{ row.label }}</p>
            <Link
              v-if="row.start.start_meeting"
              :href="route('meetings.show', row.start.start_meeting.id)"
              class="mt-0.5 flex min-w-0 items-center gap-1 text-xs text-muted-foreground hover:underline"
            >
              <CalendarClock class="size-3 shrink-0" />
              <span class="truncate">{{ row.start.start_meeting.title }}</span>
            </Link>
          </CollectionRow>
        </li>
      </ul>

      <FillActionButton
        v-if="freeCadences.length"
        :label="$t('cadences.institution.add_start')"
        @click="openForm(null)"
      />
    </div>

    <div class="space-y-2" data-slot="cadence-followers">
      <div class="flex items-center gap-1.5">
        <h3 class="text-sm font-semibold">{{ $t('cadences.institution.followers') }}</h3>
        <InfoHint :title="$t('cadences.institution.followers')">
          {{ $t('cadences.institution.followers_hint') }}
        </InfoHint>
      </div>
      <ul v-if="allFollowers.length" class="flex flex-wrap gap-1.5">
        <li v-for="follower in allFollowers" :key="follower.id">
          <Link :href="follower.href" class="max-w-full">
            <Badge variant="secondary" class="max-w-full">
              <span class="truncate">{{ follower.name }}</span>
              <span v-if="follower.context" class="truncate font-normal text-muted-foreground">
                {{ follower.context }}
              </span>
            </Badge>
          </Link>
        </li>
      </ul>
      <MultiCollectionSelectDialog
        v-model:open="pickingFollowers"
        multiple
        allow-empty
        :collections="['institutions', 'duties']"
        :title="$t('cadences.institution.followers')"
        :confirm-label="$t('common.save')"
        :initial-hits="followerHits"
        :disabled-ids="new Set([institutionId])"
        @confirm="saveFollowers"
      >
        <template #trigger>
          <FillActionButton
            :icon="allFollowers.length ? Pencil : undefined"
            :label="
              allFollowers.length ? $t('common.change') : $t('cadences.institution.pick_followers')
            "
            :disabled="savingFollowers"
          />
        </template>
      </MultiCollectionSelectDialog>
    </div>

    <CadenceStartSheet
      v-model:open="formOpen"
      :institution-id
      :start="editing"
      :cadences="editing ? cadences : freeCadences"
      :reload-only
    />
    <ConfirmDialog
      :open="toDelete !== null"
      v-bind="
        deleteDialog(toDelete?.label, {
          entity: 'cadence',
          irreversible: true,
          note: $t('cadences.institution.delete_start_note'),
        })
      "
      @update:open="(open) => !open && (toDelete = null)"
      @confirm="destroyStart"
    />
  </div>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CalendarClock, Pencil, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import {
  ROW_ITEM_CLASS,
  ROW_LIST_BOX_CLASS,
  ROW_PADDING_CLASS,
} from '@/Components/Collection/rowList';
import { ConfirmDialog, DateBadge, FillActionButton, InfoHint } from '@/Components/Patterns';
import {
  MultiCollectionSelectDialog,
  normalizeHit,
  type NormalizedSearchHit,
} from '@/Components/Pickers';
import { Badge } from '@/Components/ui/badge';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import type {
  CadenceFollower,
  InstitutionCadence,
  InstitutionCadenceStart,
} from '@/Types/ShowInstitutionPage';
import { todayIso } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';

import CadenceStartSheet from './CadenceStartSheet.vue';

const props = defineProps<{
  institutionId: string;
  starts: InstitutionCadenceStart[];
  /** The shared list of years. */
  cadences: InstitutionCadence[];
  followers: { institutions: CadenceFollower[]; duties: CadenceFollower[] };
  /** The institution whose beginnings apply here instead of its own. */
  source: { id: string; name: string } | null;
  reloadOnly?: string[];
}>();

const ROW_ACTIONS: AdminRecordAction[] = [
  { key: 'edit', label: $t('common.edit'), icon: Pencil, role: 'edit' },
  { key: 'delete', label: $t('common.delete'), icon: Trash2, destructive: true },
];

const current = computed(() => {
  const today = todayIso();

  return props.cadences.find((cadence) => cadence.start_date <= today && cadence.end_date >= today);
});

const rows = computed(() =>
  props.starts
    .map((start) => ({
      start,
      label: props.cadences.find((cadence) => cadence.id === start.cadence_id)?.label ?? '',
    }))
    .sort((a, b) => b.start.date.localeCompare(a.start.date)),
);
const freeCadences = computed(() =>
  props.cadences.filter(
    (cadence) => !props.starts.some((start) => start.cadence_id === cadence.id),
  ),
);

const formOpen = ref(false);
const editing = ref<InstitutionCadenceStart | null>(null);
const toDelete = ref<{ start: InstitutionCadenceStart; label: string } | null>(null);

function openForm(start: InstitutionCadenceStart | null): void {
  editing.value = start;
  formOpen.value = true;
}

const visitOptions = computed(() => ({
  preserveScroll: true,
  preserveState: true,
  only: props.reloadOnly,
}));

function destroyStart(): void {
  if (!toDelete.value) return;
  router.delete(
    route('institutions.cadenceStarts.destroy', [props.institutionId, toDelete.value.start.id]),
    visitOptions.value,
  );
  toDelete.value = null;
}

const allFollowers = computed(() => [
  ...props.followers.institutions.map((follower) => ({
    ...follower,
    href: route('institutions.show', follower.id),
  })),
  ...props.followers.duties.map((follower) => ({
    ...follower,
    href: route('duties.show', follower.id),
  })),
]);

/** Only the ones this person may change; the server keeps the rest as they are. */
const followerHits = computed(() => [
  ...props.followers.institutions
    .filter((follower) => follower.can_update)
    .map((follower) =>
      normalizeHit('institutions', {
        id: follower.id,
        name_lt: follower.name,
        tenant_shortname: follower.context,
      }),
    ),
  ...props.followers.duties
    .filter((follower) => follower.can_update)
    .map((follower) =>
      normalizeHit('duties', {
        id: follower.id,
        name_lt: follower.name,
        institution_name_lt: follower.context,
      }),
    ),
]);

const pickingFollowers = ref(false);
const savingFollowers = ref(false);

function saveFollowers(hits: NormalizedSearchHit[]): void {
  const idsOf = (collection: string) =>
    hits.filter((hit) => hit.collection === collection).map((hit) => hit.recordId);

  router.put(
    route('institutions.cadenceFollowers.update', props.institutionId),
    { institution_ids: idsOf('institutions'), duty_ids: idsOf('duties') },
    {
      ...visitOptions.value,
      onStart: () => {
        savingFollowers.value = true;
      },
      onFinish: () => {
        savingFollowers.value = false;
      },
    },
  );
}
</script>
