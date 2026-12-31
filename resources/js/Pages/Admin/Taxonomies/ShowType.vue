<template>
  <RecordPage
    v-model:section="section"
    section-query-key="tab"
    :title
    :entity-type
    :status="contentType.is_archived ? archivedStatus : undefined"
    :status-detail="archivedOn"
    facts-density="compact"
    :sections
    :primary-action
    :overflow-actions
    @action="handleAction"
  >
    <template v-if="can.unarchive" #alert>
      <ArchivedRecordAlert :entity="resource" :record-id="contentType.id" />
    </template>
    <template #overview>
      <div class="space-y-10">
        <OverviewSection variant="home" :title="$t('Aprašymas')" :icon="FileText">
          <!-- v-html: sanitized on write (DutyType / InstitutionType::sanitizedHtmlTranslations) -->
          <div
            v-if="description?.trim()"
            class="prose prose-sm dark:prose-invert max-w-none text-foreground"
            v-html="description"
          />
          <p v-else class="text-sm text-muted-foreground">
            {{ $t('Aprašymo nėra.') }}
          </p>
          <dl class="grid gap-4 pt-2 sm:grid-cols-2">
            <div v-if="typeKind === 'institutionType'">
              <dt class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                {{ $t('forms.fields.short_name') }}
              </dt>
              <dd class="mt-1 text-sm font-medium">
                {{ localized((contentType as App.Entities.InstitutionType).short_name) || '—' }}
              </dd>
            </div>
            <div v-if="typeKind === 'institutionType'">
              <dt class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                {{ $t('Techninė žymė') }}
              </dt>
              <dd class="mt-1 text-sm font-medium">
                {{ contentType.slug || '—' }}
              </dd>
            </div>
            <div>
              <dt class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                {{ $t('Tėvinis tipas') }}
              </dt>
              <dd class="mt-1 text-sm font-medium">
                {{ localized(contentType.parent?.title) || '—' }}
              </dd>
            </div>
          </dl>
        </OverviewSection>

        <OverviewSection
          v-if="responsibleDuties?.length"
          variant="home"
          :title="$t('responsibilities.label')"
          :icon="Compass"
          content-ruled
          data-slot="type-responsible-duties"
        >
          <CollectionRowList
            :items="responsibleDuties ?? []"
            :item-key="(item) => item.id"
            frame="panel"
          >
            <template #default="{ item }">
              <Link
                :href="route('duties.show', item.duty_id)"
                :class="[ROW_LINK_CLASS, 'flex-col justify-center']"
              >
                <span class="text-sm font-medium"><InflectedDutyName :name="item.duty" /></span>
                <span class="text-xs text-muted-foreground">{{ item.label }}</span>
              </Link>
            </template>
          </CollectionRowList>
        </OverviewSection>
      </div>
    </template>
    <template #models>
      <OverviewSection
        variant="home"
        content-ruled
        :title="$t('Susieti įrašai')"
        :icon="Link2"
        :count="attachedModels.length"
      >
        <template v-if="canManageAssignments && attachedModels.length" #actions>
          <Button variant="outline" size="sm" @click="openModels">
            {{ $t('Tvarkyti susietus įrašus') }}
          </Button>
        </template>
        <CollectionRowList
          v-if="attachedModels.length"
          :items="attachedModels"
          :item-key="(model) => model.id"
          frame="panel"
        >
          <template #default="{ item: model }">
            <CollectionRow :class="[ROW_PADDING_CLASS, 'text-sm font-medium']">
              {{ model.name }}
              <span v-if="model.institution" :class="[ROW_SUB_CLASS, 'block font-normal']">
                {{ model.institution }}
              </span>
            </CollectionRow>
          </template>
        </CollectionRowList>
        <EmptyState
          v-else
          :title="$t('Susietų įrašų nėra.')"
          :action-label="canManageAssignments ? $t('Tvarkyti susietus įrašus') : undefined"
          @action="openModels"
        />
      </OverviewSection>
    </template>
    <template #roles>
      <OverviewSection
        variant="home"
        :title="$t('responsibilities.label')"
        :icon="Shield"
        :count="responsibilityGrants.length"
        content-ruled
        data-testid="type-responsibility-grants"
      >
        <template v-if="can.manageResponsibilities && responsibilityGrants.length" #actions>
          <Button variant="outline" size="sm" voice="sentence" as-child>
            <Link :href="route('responsibilities.index')">
              {{ $t('types.open_responsibilities') }}
            </Link>
          </Button>
        </template>
        <p v-if="responsibilityGrants.length" class="text-xs text-muted-foreground">
          {{ $t('types.grants_hint') }}
        </p>
        <div v-if="responsibilityGrants.length" :class="[PANEL_CLASS, 'px-3 py-3 sm:px-4']">
          <ResponsibilityList :items="responsibilityGrants">
            <template #meta="{ item: grant }">
              <span v-if="grant.inherited_from" data-testid="type-grant-inherited">
                {{ $t('types.grant_inherited_from') }}
                <Link :href="grant.inherited_from.href" class="hover:underline">
                  {{ grant.inherited_from.title }}
                </Link>
              </span>
              <span v-if="grant.scope_type === 'own_tenant'">
                {{ $t('responsibilities.scopes.own_tenant') }}
              </span>
              <span v-else-if="grant.scope_name">
                {{
                  grant.scope_type ? `${$t(`responsibilities.scopes.${grant.scope_type}`)} · ` : ''
                }}{{ grant.scope_name }}
              </span>
              <span
                v-if="grant.needs_scope"
                class="basis-full text-status-attention"
                data-testid="type-grant-needs-scope"
              >
                {{ $t('types.grant_needs_scope') }}
              </span>
            </template>
          </ResponsibilityList>
        </div>
        <EmptyState
          v-else
          :title="$t('types.no_responsibilities')"
          :action-label="can.manageResponsibilities ? $t('types.open_responsibilities') : undefined"
          :action-href="can.manageResponsibilities ? route('responsibilities.index') : undefined"
        />
      </OverviewSection>
    </template>
    <template #relationships>
      <div>
        <RelationshipLinkList
          subject="type"
          :record-id="String(contentType.id)"
          :record-name="title"
          :links="typeLinks ?? []"
          :can-manage="!!can.manageLinks"
          :kinds="relationKinds ?? []"
          :pass-templates
          :type-options="typeOptions ?? []"
        />
      </div>
    </template>
  </RecordPage>
  <SheetForm
    v-model:open="modelsOpen"
    :title="$t('Susieti įrašai')"
    :processing="modelsProcessing"
    :disabled="!modelOptions"
    @submit="saveModels"
  >
    <p v-if="!modelOptions" class="text-sm text-muted-foreground">
      {{ $t('Įkeliama…') }}
    </p>
    <template v-else>
      <SearchField v-model="modelSearch" :placeholder="$t('common.search')" />
      <div class="space-y-1">
        <label
          v-for="model in filteredModelOptions.filter((option) => option.can_change !== false)"
          :key="model.id"
          class="flex min-h-11 items-center gap-3 border-b border-border py-2 text-sm"
        >
          <Checkbox
            :model-value="modelIds.includes(model.id)"
            @update:model-value="(checked) => toggleModel(model.id, Boolean(checked))"
          />
          <span>
            {{ localized(model.name ?? model.title) }}
            <span v-if="model.institution" class="block text-xs text-muted-foreground">
              {{ model.institution }}
            </span>
          </span>
        </label>
        <p
          v-for="model in filteredModelOptions.filter((option) => option.can_change === false)"
          :key="model.id"
          class="py-2 text-sm text-muted-foreground"
        >
          {{ localized(model.name ?? model.title) }} · {{ $t('types.assignment_readonly') }}
          <span v-if="model.institution" class="block text-xs">{{ model.institution }}</span>
        </p>
      </div>
    </template>
  </SheetForm>
  <ArchiveRecordDialog
    v-if="can.update"
    v-model:open="archiveOpen"
    :entity="resource"
    :record-id="contentType.id"
    :name="title"
  />
  <ConfirmDialog
    v-model:open="deleteOpen"
    v-bind="deleteDialog(title)"
    @confirm="router.delete(route(`${resource}.destroy`, contentType.id))"
  />
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Archive, Compass, Edit, FileText, Link2, Shield, Trash2 } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { ArchivedRecordAlert, ArchiveRecordDialog } from '@/Components/Archive';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_PADDING_CLASS, ROW_SUB_CLASS } from '@/Components/Collection/rowList';
import { InflectedDutyName, ResponsibilityList } from '@/Components/Duties';
import RecordPage, {
  type RecordAction,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, OverviewSection, SheetForm } from '@/Components/Patterns';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import {
  RelationshipLinkList,
  type PassTemplateOption,
  type RelationKindOption,
  type RelationshipLinkRow,
  type RelationshipTypeOption,
} from '@/Components/Relationships';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { archivedStatus } from '@/Constants/statusIcons';
import { ModelEnum } from '@/Types/enums';
import { formatDate } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';

type Translation = string | { lt?: string; en?: string } | null | undefined;
const props = withDefaults(
  defineProps<{
    typeKind: 'institutionType' | 'dutyType';
    contentType: (App.Entities.InstitutionType | App.Entities.DutyType) & {
      parent?: { title?: Translation };
    };
    /** `institution` is for duties only: many share a name. */
    attachedModels: Array<{ id: string; name: string; institution?: string | null }>;
    modelOptions?: Array<{
      id: string;
      name?: string;
      title?: Translation;
      institution?: string | null;
      can_change?: boolean;
    }>;
    responsibilityGrants?: Array<{
      id: string;
      title: string;
      description: string | null;
      href: string | null;
      inherited_from?: { title: string; href: string } | null;
      scope_type?: string | null;
      scope_name: string | null;
      needs_scope: boolean;
    }>;
    responsibleDuties?: Array<{ id: string; duty_id: string; duty: string; label: string }>;
    /** Institution types only. */
    typeLinks?: RelationshipLinkRow[];
    relationKinds?: RelationKindOption[];
    passTemplates?: PassTemplateOption[];
    typeOptions?: RelationshipTypeOption[];
    can: {
      update: boolean;
      unarchive?: boolean;
      delete: boolean;
      manageLinks?: boolean;
      manageAssignments?: boolean;
      manageResponsibilities?: boolean;
    };
  }>(),
  {
    responsibilityGrants: () => [],
    modelOptions: undefined,
    responsibleDuties: () => [],
    typeLinks: undefined,
    relationKinds: undefined,
    passTemplates: undefined,
    typeOptions: undefined,
  },
);
const canManageAssignments = computed(() =>
  props.typeKind === 'dutyType' ? props.can.manageAssignments === true : props.can.update,
);
const resource = props.typeKind === 'institutionType' ? 'institutionTypes' : 'dutyTypes';
const entityType =
  props.typeKind === 'institutionType' ? ModelEnum.INSTITUTION_TYPE : ModelEnum.DUTY_TYPE;
const section = ref('overview');
const deleteOpen = ref(false);
const archiveOpen = ref(false);
const archivedOn = computed(() =>
  props.contentType.archived_at
    ? $t('archive.archived_on', {
        date: formatDate(props.contentType.archived_at, { format: 'full' }),
      })
    : null,
);
const modelsOpen = ref(false);
const modelsProcessing = ref(false);
const modelSearch = ref('');
const modelIds = ref(props.attachedModels.map((model) => model.id));
const localized = (value: unknown): string => {
  if (typeof value === 'string') return value;
  if (!value || typeof value !== 'object') return '';
  const map = value as { lt?: string; en?: string };
  return map[getActiveLanguage() as 'lt' | 'en'] ?? map.lt ?? map.en ?? '';
};
const title = computed(() => localized(props.contentType.title));
const description = computed(() => localized(props.contentType.description));
const filteredModelOptions = computed(() =>
  (props.modelOptions ?? []).filter((model) =>
    `${localized(model.name ?? model.title)} ${model.institution ?? ''}`
      .toLocaleLowerCase()
      .includes(modelSearch.value.toLocaleLowerCase()),
  ),
);
function toggleModel(id: string, checked: boolean): void {
  modelIds.value = checked
    ? [...new Set([...modelIds.value, id])]
    : modelIds.value.filter((value) => value !== id);
}
function openModels(): void {
  modelIds.value = props.attachedModels.map((model) => model.id);
  modelsOpen.value = true;
  router.reload({ only: ['modelOptions'] });
}
function saveModels(): void {
  modelsProcessing.value = true;
  router.put(
    route(`${resource}.models.sync`, props.contentType.id),
    { models: modelIds.value },
    {
      preserveScroll: true,
      onSuccess: () => {
        modelsOpen.value = false;
      },
      onFinish: () => {
        modelsProcessing.value = false;
      },
    },
  );
}
const sections = computed<RecordPageSection[]>(() => [
  { value: 'overview', label: $t('Apžvalga') },
  { value: 'models', label: $t('Susieti įrašai'), count: props.attachedModels.length },
  ...(props.typeKind === 'dutyType'
    ? [
        {
          value: 'roles',
          label: $t('responsibilities.label'),
          count: props.responsibilityGrants.length,
        },
      ]
    : []),
  ...(props.typeKind === 'institutionType' && (props.typeLinks?.length || props.can.manageLinks)
    ? [{ value: 'relationships', label: $t('Ryšiai'), count: props.typeLinks?.length ?? 0 }]
    : []),
]);
const primaryAction = computed<RecordAction | undefined>(() =>
  props.can.update ? { key: 'edit', label: $t('common.edit'), icon: Edit } : undefined,
);
const overflowActions = computed<RecordAction[]>(() => [
  ...(props.can.update
    ? [{ key: 'archive', group: 'change' as const, label: $t('archive.archive'), icon: Archive }]
    : []),
  ...(props.can.delete
    ? [
        {
          key: 'delete',
          group: 'delete' as const,
          role: 'delete' as const,
          label: $t('common.delete'),
          icon: Trash2,
          destructive: true,
        },
      ]
    : []),
]);
function handleAction(action: string): void {
  if (action === 'edit') router.visit(route(`${resource}.edit`, props.contentType.id));
  if (action === 'archive') archiveOpen.value = true;
  if (action === 'delete') deleteOpen.value = true;
}
</script>
