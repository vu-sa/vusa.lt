<template>
  <FormPage
    :title="form.fullname || entityText('new', 'tenant')"
    :bar-title="tenant?.fullname ?? entityText('new', 'tenant')"
    :entity-type="ModelEnum.TENANT"
    required-note
    :back-href="route('tenants.index')"
    :back-label="$t('forms.fields.tenants')"
    :processing="form.processing"
    :dirty="form.isDirty"
    :errors="form.errors"
    :field-ids
    :mode="tenant ? 'edit' : 'create'"
    :created-at="tenant?.created_at"
    :updated-at="tenant?.updated_at"
    @submit="emit('submit:form', form)"
  >
    <div class="space-y-6">
      <FormFieldWrapper
        id="tenant-fullname"
        :label="$t('forms.field_model_attributes.fullname')"
        required
        :error="form.errors.fullname"
      >
        <Input
          id="tenant-fullname"
          v-model="form.fullname"
          :placeholder="$t('pvz. Matematikos ir informatikos fakultetas')"
        />
      </FormFieldWrapper>

      <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-4">
        <FormFieldWrapper
          id="tenant-shortname"
          :label="$t('forms.fields.short_name')"
          required
          :hint="$t('forms.tenants.shortname_hint')"
          :error="form.errors.shortname"
        >
          <Input
            id="tenant-shortname"
            v-model="form.shortname"
            :placeholder="$t('pvz. VU SA MIF')"
          />
        </FormFieldWrapper>
        <FormFieldWrapper
          id="tenant-shortname-vu"
          :label="$t('forms.fields.shortname_vu')"
          :hint="$t('forms.tenants.shortname_vu_hint')"
          :error="form.errors.shortname_vu"
        >
          <Input
            id="tenant-shortname-vu"
            v-model="form.shortname_vu"
            :placeholder="$t('pvz. MIF')"
          />
        </FormFieldWrapper>
      </div>

      <FormFieldWrapper
        v-if="tenant"
        id="tenant-primary-institution"
        :label="$t('forms.tenants.primary_institution')"
        :hint="$t('forms.tenants.primary_institution_hint')"
        :error="form.errors.primary_institution_id"
      >
        <CollectionSelectDialog
          v-model:open="picking"
          collection="institutions"
          allow-empty
          :title="$t('forms.tenants.pick_institution')"
          :description="$t('forms.tenants.picker_description')"
          :confirm-label="$t('common.select')"
          :clear-label="$t('common.clear')"
          :base-filter-by="`tenant_ids:[${tenant.id}]`"
          :initial-hits
          :empty-message="$t('forms.tenants.no_institutions')"
          :search-placeholder="$t('Ieškoti institucijos pagal pavadinimą...')"
          @confirm="(hits) => selectInstitution(hits[0])"
        >
          <template #trigger>
            <Button id="tenant-primary-institution" type="button" variant="field" class="w-full">
              <span class="min-w-0 truncate" :class="{ 'text-muted-foreground': !institution }">
                <InstitutionName
                  :name="institution?.name ?? $t('forms.tenants.pick_institution')"
                  :archived="institution?.is_active === false"
                  native-title
                />
                <span v-if="foreignInstitution" class="text-muted-foreground"
                  >· {{ institution?.tenant?.shortname }}</span
                >
              </span>
              <span class="flex shrink-0 items-center gap-2">
                <ChevronsUpDown class="size-4 opacity-50" aria-hidden="true" />
              </span>
            </Button>
          </template>
        </CollectionSelectDialog>
        <p v-if="foreignInstitution" role="alert" class="text-sm text-destructive">
          {{ $t('forms.tenants.cross_tenant_warning') }}
        </p>
      </FormFieldWrapper>
      <div v-else class="overflow-hidden u-panel">
        <FormCheckboxRow
          v-model="form.create_institution"
          :label="$t('forms.tenants.create_institution')"
          :hint="$t('forms.tenants.create_institution_hint')"
          data-testid="tenant-create-institution"
        />
      </div>
    </div>

    <template #aside>
      <FormPanel
        :title="$t('Nustatymai')"
        :icon="Settings2"
        collapsible
        :open="true"
        :summary="form.alias"
        :invalid="Boolean(form.errors.type || form.errors.alias)"
      >
        <FormFieldWrapper
          id="tenant-type"
          :label="$t('forms.fields.type_label')"
          required
          :hint="$t('forms.tenants.type_hint')"
          :error="form.errors.type"
        >
          <NativeSelect
            id="tenant-type"
            v-model="form.type"
            :options="typeOptions"
            required
            :error="form.errors.type"
          />
        </FormFieldWrapper>
        <FormFieldWrapper
          id="tenant-alias"
          :label="$t('forms.tenants.alias')"
          required
          :hint="
            form.type === TenantType.Pkp
              ? $t('forms.tenants.alias_hint_pkp')
              : $t('forms.tenants.alias_hint')
          "
          :error="form.errors.alias"
        >
          <Input id="tenant-alias" v-model="form.alias" placeholder="mif" autocomplete="off" />
        </FormFieldWrapper>
      </FormPanel>

      <div class="overflow-hidden u-panel">
        <FormCheckboxRow
          v-model="form.goals_enabled"
          :label="$t('Įjungti tikslus')"
          :hint="$t('forms.tenants.goals_hint')"
        />
      </div>
    </template>

    <template v-if="canDelete" #danger-zone>
      <FormDangerZone
        entity="tenant"
        :name="form.fullname"
        irreversible
        @confirm="emit('delete')"
      />
    </template>
  </FormPage>
</template>

<script setup lang="ts">
import { useForm, type InertiaForm } from '@inertiajs/vue3';
import { ChevronsUpDown, Settings2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import FormPage from '@/Components/Layouts/FormPage.vue';
import { FormCheckboxRow, FormDangerZone, FormPanel } from '@/Components/Patterns';
import { CollectionSelectDialog, normalizeHit } from '@/Components/Pickers';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import { ModelEnum, TenantType } from '@/Types/enums';
import { entityText } from '@/Utils/entityText';

import FormFieldWrapper from './FormFieldWrapper.vue';

export interface TenantInstitution {
  id: string;
  name: string;
  is_active: boolean;
  tenant: { id: number; shortname: string } | null;
}

export interface TenantFormData {
  fullname: string;
  shortname: string;
  type: string;
  alias: string;
  shortname_vu: string;
  primary_institution_id: string | null;
  goals_enabled: boolean;
  /** Only while creating: also makes the unit's main institution from the same details. */
  create_institution?: boolean;
}

export interface EditableTenant extends Omit<
  TenantFormData,
  'type' | 'shortname_vu' | 'create_institution'
> {
  id: number;
  type: string | null;
  shortname_vu: string | null;
  primary_institution: TenantInstitution | null;
  created_at: string | null;
  updated_at: string | null;
}

const {
  tenant = undefined,
  canDelete,
  rememberKey = undefined,
} = defineProps<{
  /** Absent while creating. */
  tenant?: EditableTenant;
  canDelete?: boolean;
  rememberKey?: 'CreateTenant';
}>();

const emit = defineEmits<{
  'submit:form': [form: InertiaForm<TenantFormData>];
  delete: [];
}>();

const initial: TenantFormData = {
  fullname: tenant?.fullname ?? '',
  shortname: tenant?.shortname ?? '',
  type: tenant?.type ?? TenantType.Padalinys,
  alias: tenant?.alias ?? '',
  shortname_vu: tenant?.shortname_vu ?? '',
  primary_institution_id: tenant?.primary_institution_id ?? null,
  goals_enabled: tenant?.goals_enabled ?? false,
  ...(tenant ? {} : { create_institution: true }),
};
const form = rememberKey ? useForm(rememberKey, initial) : useForm(initial);

const fieldIds = {
  fullname: 'tenant-fullname',
  shortname: 'tenant-shortname',
  shortname_vu: 'tenant-shortname-vu',
  type: 'tenant-type',
  alias: 'tenant-alias',
  primary_institution_id: 'tenant-primary-institution',
};

const typeOptions = computed(() => [
  { label: $t('forms.options.tenant_type_padalinys'), value: TenantType.Padalinys },
  { label: $t('forms.options.tenant_type_pkp'), value: TenantType.Pkp },
  { label: $t('forms.options.tenant_type_pagrindinis'), value: TenantType.Pagrindinis },
]);

const picking = ref(false);
const institution = ref<TenantInstitution | null>(tenant?.primary_institution ?? null);
const foreignInstitution = computed(
  () => institution.value?.tenant != null && institution.value.tenant.id !== tenant?.id,
);
/** Another unit's institution cannot be saved, so the dialog does not offer it as already chosen. */
const initialHits = computed(() =>
  institution.value && !foreignInstitution.value
    ? [
        normalizeHit('institutions', {
          id: institution.value.id,
          name_lt: institution.value.name,
          name_en: institution.value.name,
          tenant_shortname: institution.value.tenant?.shortname,
          is_active: institution.value.is_active,
        }),
      ]
    : [],
);

function selectInstitution(hit?: NormalizedSearchHit): void {
  form.primary_institution_id = hit?.recordId ?? null;
  institution.value =
    hit && tenant
      ? {
          id: hit.recordId,
          name: hit.title,
          is_active: !hit.inactiveInstitution,
          tenant: { id: tenant.id, shortname: tenant.shortname },
        }
      : null;
}
</script>
