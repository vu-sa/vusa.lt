<template>
  <CollectionPage
    :create-action="
      canCreate && !isTrash
        ? { label: entityText('new', 'studyProgram'), href: route('studyPrograms.create') }
        : undefined
    "
    :row-actions="(item) => actionsFor(item)"
    :source
    collection="study-programs"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="$t('Studijų programos')"
    :lead="
      isTrash
        ? undefined
        : $t('Studijų programos, kurias gali nurodyti nariai ir studentų atstovai.')
    "
    default-view="table"
    :item-key="(program) => String(program.id)"
    :columns
    record-dates
    table-fixed
    :row-muted="(program) => Boolean(program.is_archived)"
    :selectable="mergeMode"
    :trash="{ resource: 'studyPrograms', count: deletedCount, active: isTrash }"
    :search-placeholder="entityText('search', 'studyProgram')"
    @row-action="(item, key) => actions.select(key, item.force_delete_blocked_reason)"
  >
    <template #actions>
      <Button v-if="canImport && !isTrash && !mergeMode" as-child variant="outline">
        <Link :href="route('studyPrograms.import.show')">
          <RefreshCw aria-hidden="true" />
          {{ $t('Atnaujinti sąrašą') }}
        </Link>
      </Button>
      <Button
        v-if="canMerge && !isTrash"
        variant="outline"
        :aria-pressed="mergeMode"
        @click="mergeMode = !mergeMode"
      >
        <Merge aria-hidden="true" />
        {{ mergeMode ? $t('Atšaukti sujungimą') : $t('Sujungti programas') }}
      </Button>
    </template>

    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        class="px-3 py-2.5 sm:px-4"
        @select="(key) => actions.select(key, item.force_delete_blocked_reason)"
      >
        <div class="min-w-0 flex-1">
          <CollectionPrimaryCell
            :title="item.name"
            :href="
              isTrash || !rowAbilities.can(item.id, 'update')
                ? undefined
                : route('studyPrograms.edit', item.id)
            "
          >
            <span class="inline-flex max-w-full items-baseline gap-1.5">
              <ArchivedMark v-if="item.is_archived" />
              <span class="truncate">{{ item.name }}</span>
            </span>
          </CollectionPrimaryCell>
          <p class="mt-2 text-xs text-muted-foreground">
            {{
              [
                item.tenant?.shortname,
                degreeLabel(item.degree),
                item.languages?.length ? studyLanguagesLabel(item.languages) : null,
                item.state_code,
              ]
                .filter(Boolean)
                .join(' · ')
            }}
          </p>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'name'"
        :title="item.name"
        :href="
          isTrash || !rowAbilities.can(item.id, 'update')
            ? undefined
            : route('studyPrograms.edit', item.id)
        "
      >
        <span class="inline-flex max-w-full items-baseline gap-1.5">
          <ArchivedMark v-if="item.is_archived" />
          <span class="truncate">{{ item.name }}</span>
        </span>
      </CollectionPrimaryCell>
      <span v-else-if="column.key === 'state_code'" class="text-muted-foreground tabular-nums">{{
        item.state_code ?? '—'
      }}</span>
      <span v-else-if="column.key === 'degree'" class="text-muted-foreground">{{
        degreeLabel(item.degree)
      }}</span>
      <span v-else-if="column.key === 'languages'" class="text-muted-foreground">{{
        item.languages?.length ? studyLanguagesLabel(item.languages) : '—'
      }}</span>
      <span v-else-if="column.key === 'tenant'" class="text-muted-foreground">{{
        item.tenant?.shortname ?? '—'
      }}</span>
      <span v-else-if="column.key === 'committees'" class="line-clamp-2 break-words">
        <template v-for="(committee, index) in linksOf(item).committees" :key="committee.id">
          <template v-if="index">, </template>
          <Link
            :href="route('institutions.show', committee.id)"
            class="hover:text-brand hover:underline"
            >{{ committee.name }}</Link
          >
        </template>
        <span v-if="!linksOf(item).committees.length" class="text-muted-foreground">—</span>
      </span>
      <span
        v-else-if="column.key === 'curators'"
        class="line-clamp-2 break-words"
        :title="linksOf(item).curators.join(', ')"
      >
        {{ linksOf(item).curators.join(', ') || '—' }}
      </span>
    </template>

    <template #bulk-actions="{ selected }">
      <Button
        variant="brand"
        size="sm"
        :disabled="selected.length < 2"
        @click="mergeRecords = toMergeRecords(selected)"
      >
        <Merge aria-hidden="true" />
        {{ $t('common.merge') }}
      </Button>
    </template>
  </CollectionPage>

  <MergeRecordsDialog
    :open="mergeRecords.length > 0"
    type="study-programs"
    :records="mergeRecords"
    :submit-url="route('studyPrograms.mergeStudyPrograms')"
    target-field="target_study_program_id"
    source-field="source_study_program_ids"
    @close="mergeRecords = []"
    @merged="merged"
  />
  <ArchiveRecordDialog
    v-if="actions.archiving.value"
    v-model:open="actions.archiveOpen.value"
    entity="studyPrograms"
    :record-id="actions.archiving.value.id"
    :name="actions.archiving.value.name"
    @archived="actions.archived(actions.archiving.value.id)"
  />
  <CollectionConfirmAction
    :dialog="actions.dialog.value"
    @confirm="actions.confirm"
    @cancel="actions.pending.value = null"
  />
</template>

<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Merge, RefreshCw } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toRef } from 'vue';

import { ArchivedMark, ArchiveRecordDialog } from '@/Components/Archive';
import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import { useCollectionRecordActions } from '@/Components/Collection/useCollectionRecordActions';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import MergeRecordsDialog, { type MergeRecord } from '@/Components/Merge/MergeRecordsDialog.vue';
import { Button } from '@/Components/ui/button';
import { useAdminNavigation } from '@/Composables/useAdminNavigation';
import { isTrashView, useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { useRowAbilities } from '@/Composables/useRowAbilities';
import { archivedStatus } from '@/Constants/statusIcons';
import { entityText } from '@/Utils/entityText';
import { choiceToLanguages, languagesToChoice, studyLanguagesLabel } from '@/Utils/studyLanguages';

type StudyProgramRow = App.Entities.StudyProgram & {
  tenant?: { id: number; shortname: string } | null;
  force_delete_blocked_reason?: string | null;
};

interface ProgramLinks {
  committees: { id: string; name: string }[];
  curators: string[];
}

const props = defineProps<{
  studyPrograms: StudyProgramRow[];
  /** Keyed by programme id. */
  links: Record<string, ProgramLinks>;
  deletedCount: number;
  degreeOptions: { label: string; value: string }[];
}>();

const page = usePage();
const isTrash = isTrashView();
const canCreate = computed(() => Boolean(page.props.auth?.can?.create?.studyProgram));
const canForceDelete = computed(() => Boolean(page.props.auth?.can?.forceDelete?.studyProgram));
const { hasCollectionAction } = useAdminNavigation();
const canImport = computed(() => hasCollectionAction('studyPrograms.index', 'import'));
const canMerge = computed(() => hasCollectionAction('studyPrograms.index', 'merge'));

// `?merge=1` is the palette's "Sujungti studijų programas" entry point.
const mergeMode = ref(!isTrash && new URLSearchParams(window.location.search).get('merge') === '1');
const mergeRecords = ref<MergeRecord[]>([]);

const degreeLabel = (value: string) =>
  props.degreeOptions.find((option) => option.value === value)?.label ?? value;

const NO_LINKS: ProgramLinks = { committees: [], curators: [] };
const linksOf = (program: StudyProgramRow) => props.links[program.id] ?? NO_LINKS;

const source = useLocalCollectionSource<StudyProgramRow>({
  items: toRef(props, 'studyPrograms'),
  searchText: (program) => [
    program.name,
    program.state_code,
    program.degree,
    program.tenant?.shortname,
    ...linksOf(program).committees.map(({ name }) => name),
    ...linksOf(program).curators,
  ],
  defaultSort: 'name:asc',
  defaultFilters: isTrash || mergeMode.value ? undefined : { is_archived: ['false'] },
  sortOptions: () => [
    { value: 'name:asc', label: $t('Pagal pavadinimą (A–Z)'), by: (program) => program.name },
    { value: 'name:desc', label: $t('Pagal pavadinimą (Z–A)'), by: (program) => program.name },
    {
      value: 'degree:asc',
      label: $t('Pagal laipsnį (A–Z)'),
      by: (program) => degreeLabel(program.degree),
    },
    {
      value: 'degree:desc',
      label: $t('Pagal laipsnį (Z–A)'),
      by: (program) => degreeLabel(program.degree),
    },
    {
      value: 'tenant:asc',
      label: $t('Pagal padalinį (A–Z)'),
      by: (program) => program.tenant?.shortname ?? '',
    },
    {
      value: 'tenant:desc',
      label: $t('Pagal padalinį (Z–A)'),
      by: (program) => program.tenant?.shortname ?? '',
    },
    {
      value: 'created_at:asc',
      label: `${$t('Sukurta')} · ↑`,
      by: (program) => (program.created_at ? new Date(program.created_at).getTime() : 0),
    },
    {
      value: 'created_at:desc',
      label: `${$t('Sukurta')} · ↓`,
      by: (program) => (program.created_at ? new Date(program.created_at).getTime() : 0),
    },
    {
      value: 'updated_at:asc',
      label: `${$t('Atnaujinta')} · ↑`,
      by: (program) => (program.updated_at ? new Date(program.updated_at).getTime() : 0),
    },
    {
      value: 'updated_at:desc',
      label: `${$t('Atnaujinta')} · ↓`,
      by: (program) => (program.updated_at ? new Date(program.updated_at).getTime() : 0),
    },
  ],
  facets: [
    {
      field: 'degree',
      label: $t('Laipsnis'),
      get: (program) => program.degree,
      valueLabel: degreeLabel,
    },
    {
      field: 'languages',
      label: $t('Dėstymo kalba'),
      get: (program) => languagesToChoice(program.languages) || 'none',
      valueLabel: (value) =>
        studyLanguagesLabel(value === 'none' ? null : choiceToLanguages(value)),
    },
    {
      field: 'is_archived',
      label: $t('Būsena'),
      get: (program) => String(Boolean(program.is_archived)),
      valueLabel: (value) => $t(value === 'true' ? archivedStatus.label : 'archive.live'),
    },
    {
      field: 'committee',
      label: $t('Komitetas'),
      get: (program) => (linksOf(program).committees.length ? 'yes' : 'no'),
      valueLabel: (value) => (value === 'no' ? $t('Be komiteto') : $t('Su komitetu')),
    },
    {
      field: 'curator',
      label: $t('Kuratorius'),
      get: (program) => (linksOf(program).curators.length ? 'yes' : 'no'),
      valueLabel: (value) => (value === 'no' ? $t('Be kuratoriaus') : $t('Su kuratoriumi')),
    },
    {
      field: 'tenant',
      label: $t('forms.fields.tenant'),
      get: (program) => program.tenant?.shortname,
    },
  ],
});

const rowAbilities = useRowAbilities('studyPrograms', () =>
  isTrash ? [] : source.items.value.map((item) => item.id),
);

const actions = useCollectionRecordActions<StudyProgramRow>({
  source,
  canEdit: (item) => rowAbilities.can(item.id, 'update'),
  routePrefix: 'studyPrograms',
  canArchive: (item) => rowAbilities.can(item.id, 'update'),
  canUnarchive: (item) => rowAbilities.can(item.id, 'unarchive'),
  onMutated: (id) => rowAbilities.invalidate([id]),
  canDelete: (item) => !item.is_archived && canCreate.value,
  canRestore: () => canCreate.value,
  canForceDelete: () => canForceDelete.value,
});
const actionsFor = (program: StudyProgramRow) => actions.rowActions(program, program.name, isTrash);

const toMergeRecords = (programs: StudyProgramRow[]): MergeRecord[] =>
  programs.map((program) => ({
    id: program.id,
    label: program.name,
    context: program.tenant?.shortname,
  }));

function merged(): void {
  mergeRecords.value = [];
  mergeMode.value = false;
  router.reload({ only: ['studyPrograms', 'links'] });
}

const columns = computed<CollectionColumn[]>(() => [
  { key: 'name', label: $t('Studijų programa'), sortField: 'name' },
  { key: 'state_code', label: $t('Valstybinis kodas'), class: 'w-36' },
  { key: 'degree', label: $t('Laipsnis'), class: 'w-40', sortField: 'degree' },
  { key: 'languages', label: $t('Dėstymo kalba'), class: 'w-40' },
  { key: 'tenant', label: $t('forms.fields.tenant'), class: 'w-32', sortField: 'tenant' },
  { key: 'committees', label: $t('Komitetas'), class: 'w-64', defaultHidden: true },
  { key: 'curators', label: $t('Kuratorius'), class: 'w-52', defaultHidden: true },
]);
</script>
