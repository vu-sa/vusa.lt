<template>
  <CollectionPage
    :create-action="
      canCreate ? { label: entityText('new', 'tenant'), href: route('tenants.create') } : undefined
    "
    :row-actions="(item) => rowActions(item)"
    :source
    collection="tenants"
    :eyebrow="$t('shell.workspaces.organizacija.title')"
    :title="$t('forms.fields.tenants')"
    :lead="$t('VU SA padaliniai: kiekvienas turi savo svetainės dalį, narius ir pareigybes.')"
    default-view="table"
    :item-key="(tenant) => String(tenant.id)"
    :columns
    record-dates
    table-fixed
    :search-placeholder="entityText('search', 'tenant')"
    @row-action="(item, key) => selectRowAction(key, item)"
  >
    <template #row="{ item, actions: recordActions }">
      <CollectionRow
        :actions="recordActions"
        class="px-3 py-2.5 sm:px-4"
        @select="(key) => selectRowAction(key, item)"
      >
        <div class="min-w-0 flex-1">
          <CollectionPrimaryCell
            :title="item.fullname"
            :href="editHref(item)"
            :sub="item.alias"
            mono
          />
          <p class="mt-2 text-xs text-muted-foreground">
            {{ item.shortname }} · {{ typeLabel(item.type) }}
          </p>
          <p class="mt-2 text-sm text-muted-foreground">
            {{ $t('forms.tenants.primary_institution') }}:
            <InstitutionName
              :name="item.primary_institution?.name ?? $t('forms.tenants.not_assigned')"
              :archived="item.primary_institution?.is_active === false"
              :href="institutionHref(item)"
              external
            />
          </p>
        </div>
      </CollectionRow>
    </template>

    <template #cell="{ item, column }">
      <CollectionPrimaryCell
        v-if="column.key === 'fullname'"
        :title="item.fullname"
        :href="editHref(item)"
        :sub="item.alias"
        mono
      />
      <span v-else-if="column.key === 'shortname'">{{ item.shortname }}</span>
      <span v-else-if="column.key === 'type'" class="text-muted-foreground">{{
        typeLabel(item.type)
      }}</span>
      <span v-else-if="column.key === 'primary_institution'" class="text-sm">
        <InstitutionName
          :name="item.primary_institution?.name ?? $t('forms.tenants.not_assigned')"
          :archived="item.primary_institution?.is_active === false"
          :href="institutionHref(item)"
          external
        />
      </span>
    </template>
  </CollectionPage>

  <ConfirmDialog
    :open="targetToDelete !== null"
    v-bind="deleteDialog(targetToDelete?.fullname, { entity: 'tenant', irreversible: true })"
    @update:open="!$event && (targetToDelete = null)"
    @confirm="deleteTenant"
  />
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, toRef } from 'vue';

import type { TenantInstitution } from '@/Components/AdminForms/TenantForm.vue';
import CollectionPrimaryCell from '@/Components/Collection/CollectionPrimaryCell.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import type { CollectionRowAction } from '@/Components/Collection/CollectionRowActions.vue';
import type { CollectionColumn } from '@/Components/Collection/types';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import CollectionPage from '@/Components/Layouts/CollectionPage.vue';
import { ConfirmDialog } from '@/Components/Patterns';
import { useLocalCollectionSource } from '@/Composables/useCollectionSource';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';

type TenantRow = Pick<
  App.Entities.Tenant,
  'id' | 'fullname' | 'shortname' | 'alias' | 'type' | 'created_at' | 'updated_at'
> & {
  can: { update: boolean; delete: boolean };
  can_view_primary_institution: boolean;
  primary_institution?: TenantInstitution | null;
};

const props = defineProps<{
  tenants: TenantRow[];
}>();

const canCreate = computed(() => Boolean(usePage().props.auth?.can?.create?.tenant));
const editHref = (item: TenantRow) =>
  item.can.update ? route('tenants.edit', item.id) : undefined;
const institutionHref = (item: TenantRow) =>
  item.can_view_primary_institution && item.primary_institution
    ? route('institutions.show', item.primary_institution.id)
    : undefined;
const rowActions = (item: TenantRow): CollectionRowAction[] => [
  ...(item.can.update
    ? [
        {
          key: 'edit',
          role: 'edit' as const,
          primary: true,
          label: $t('common.edit'),
          icon: Pencil,
          href: editHref(item),
        },
      ]
    : []),
  ...(item.can.delete
    ? [{ key: 'delete', label: $t('common.delete'), icon: Trash2, destructive: true }]
    : []),
];

function selectRowAction(key: string, item: TenantRow): void {
  if (key === 'delete') targetToDelete.value = item;
}

const targetToDelete = ref<TenantRow | null>(null);

const typeLabel = (type: string | null | undefined) =>
  type ? $t(`forms.options.tenant_type_${type}`) : '—';

const source = useLocalCollectionSource<TenantRow>({
  items: toRef(props, 'tenants'),
  searchText: (tenant) => [tenant.fullname, tenant.shortname, tenant.alias],
  defaultSort: 'fullname:asc',
  sortOptions: () => [
    { value: 'fullname:asc', label: $t('Pagal pavadinimą (A–Z)'), by: (tenant) => tenant.fullname },
    {
      value: 'fullname:desc',
      label: $t('Pagal pavadinimą (Z–A)'),
      by: (tenant) => tenant.fullname,
    },
    { value: 'shortname:asc', label: $t('Pagal trumpinį (A–Z)'), by: (tenant) => tenant.shortname },
    {
      value: 'shortname:desc',
      label: $t('Pagal trumpinį (Z–A)'),
      by: (tenant) => tenant.shortname,
    },
    { value: 'type:asc', label: $t('Pagal tipą (A–Z)'), by: (tenant) => tenant.type ?? '' },
    { value: 'type:desc', label: $t('Pagal tipą (Z–A)'), by: (tenant) => tenant.type ?? '' },
    {
      value: 'created_at:asc',
      label: `${$t('Sukurta')} · ↑`,
      by: (tenant) => (tenant.created_at ? new Date(tenant.created_at).getTime() : 0),
    },
    {
      value: 'created_at:desc',
      label: `${$t('Sukurta')} · ↓`,
      by: (tenant) => (tenant.created_at ? new Date(tenant.created_at).getTime() : 0),
    },
    {
      value: 'updated_at:asc',
      label: `${$t('Atnaujinta')} · ↑`,
      by: (tenant) => (tenant.updated_at ? new Date(tenant.updated_at).getTime() : 0),
    },
    {
      value: 'updated_at:desc',
      label: `${$t('Atnaujinta')} · ↓`,
      by: (tenant) => (tenant.updated_at ? new Date(tenant.updated_at).getTime() : 0),
    },
  ],
  facets: [
    { field: 'type', label: $t('Tipas'), get: (tenant) => tenant.type, valueLabel: typeLabel },
  ],
});

const columns = computed<CollectionColumn[]>(() => [
  { key: 'fullname', label: $t('forms.fields.tenant'), sortField: 'fullname' },
  { key: 'shortname', label: $t('Trumpinys'), class: 'w-40', sortField: 'shortname' },
  { key: 'type', label: $t('Tipas'), class: 'w-40', sortField: 'type' },
  { key: 'primary_institution', label: $t('forms.tenants.primary_institution'), class: 'w-64' },
]);

function deleteTenant(): void {
  if (!targetToDelete.value) return;

  const { id } = targetToDelete.value;
  targetToDelete.value = null;

  router.delete(route('tenants.destroy', id), {
    preserveScroll: true,
    onSuccess: () => {
      router.reload({ only: ['tenants'] });
    },
  });
}
</script>
