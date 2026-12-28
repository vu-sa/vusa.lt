<template>
  <div class="space-y-10" data-slot="responsibility-grants">
    <p v-if="!isSuperAdmin" class="max-w-3xl text-sm text-muted-foreground">
      {{ $t('responsibilities.grants.intro') }}
    </p>

    <OverviewSection
      v-for="group in groups"
      :key="group.key"
      variant="home"
      content-ruled
      :title="$t(group.title)"
      :icon="group.icon"
      :count="group.items.length"
      :data-testid="group.key === 'user' ? 'grant-users' : undefined"
    >
      <template v-if="group.add && canUpdate" #actions>
        <SectionHeaderAction
          :icon="Plus"
          :label="$t(group.add.label)"
          :data-testid="group.add.kind === DUTY ? 'grant-add' : undefined"
          @click="group.add && openSheet(group.add.kind)"
        />
      </template>
      <p v-if="group.hint" class="text-xs text-muted-foreground">
        {{ $t(group.hint) }}
      </p>
      <CollectionRowList
        v-if="group.items.length"
        :items="group.items"
        :item-key="(row) => row.id"
        frame="panel"
      >
        <template #default="{ item: row }">
          <CollectionRow :class="ROW_PADDING_CLASS" :data-testid="`grant-${group.key}`">
            <template v-if="row.user" #lead>
              <UserAvatar :user="row.user" :size="32" />
            </template>
            <Link
              :href="row.href"
              class="flex min-h-11 min-w-0 flex-col justify-center rounded-xs focus-visible:outline-2 focus-visible:outline-ring"
            >
              <span class="text-sm font-medium hover:underline">
                <InflectedDutyName
                  v-if="group.key === 'duty' || group.key === 'exemption'"
                  :name="row.label"
                />
                <template v-else>{{ row.label }}</template>
              </span>
              <span
                v-if="row.detail || row.scope"
                class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground"
              >
                {{ row.detail }}
                <Badge v-if="row.scope" variant="outline" class="sm:hidden">{{ row.scope }}</Badge>
              </span>
            </Link>
            <span
              v-if="row.warning"
              class="flex items-start gap-1.5 text-xs text-status-attention"
              :data-testid="row.needsScope ? 'grant-needs-scope' : undefined"
            >
              <TriangleAlert class="mt-px size-3.5 shrink-0" aria-hidden="true" />
              {{ row.warning }}
            </span>
            <template #trailing>
              <Badge v-if="row.scope" variant="outline" class="hidden sm:inline-flex">
                {{ row.scope }}
              </Badge>
              <Button
                v-if="row.canReapply"
                variant="ghost"
                size="sm"
                voice="sentence"
                class="shrink-0 u-touch"
                @click="reapply(row.id)"
              >
                {{ $t('responsibilities.duty.unexempt') }}
              </Button>
              <Button
                v-else-if="
                  group.key !== 'exemption' &&
                  (group.key === 'user' ? canRemoveUsers && !isSuperAdmin : canUpdate)
                "
                variant="ghost"
                size="sm"
                voice="sentence"
                class="shrink-0 u-touch"
                @click="
                  removeTarget = {
                    kind: group.key === 'user' ? 'user' : 'grant',
                    id: row.id,
                    label: row.label,
                  }
                "
              >
                {{ $t('responsibilities.grants.remove') }}
              </Button>
            </template>
          </CollectionRow>
        </template>
      </CollectionRowList>
      <EmptyState v-else-if="group.empty" compact :title="$t(group.empty)" />
    </OverviewSection>

    <SheetForm
      v-model:open="sheetOpen"
      :title="$t('responsibilities.grants.sheet_title')"
      :description="$t('responsibilities.grants.sheet_description')"
      :save-label="$t('responsibilities.grants.submit')"
      :processing="form.processing"
      :disabled="
        !form.grantee_id ||
        (scopes.length > 0 && form.scope_type !== OWN_TENANT && !form.scope_id) ||
        (form.grantee_type === DUTY_TYPE && typeGrantBlockedBy.length > 0)
      "
      :dirty="form.isDirty"
      @submit="submit"
    >
      <div class="space-y-6">
        <FormFieldWrapper id="grantee_type" :label="$t('responsibilities.grants.to')">
          <FormSegmentedControl
            v-model="form.grantee_type"
            :options="granteeOptions"
            :label="$t('responsibilities.grants.to')"
            test-id-prefix="grantee"
          />
        </FormFieldWrapper>

        <DutySearchField
          v-if="form.grantee_type === DUTY"
          v-model="selectedDuty"
          include-inactive
          :error="form.errors.grantee_id"
        />

        <template v-else-if="form.grantee_type === DUTY_TYPE">
          <p
            v-if="typeGrantBlockedBy.length"
            class="text-sm text-status-attention"
            data-testid="type-grant-blocked"
          >
            {{
              $t('responsibilities.validation.not_type_grantable', {
                permissions: typeGrantBlockedBy.join(', '),
              })
            }}
          </p>
          <FormFieldWrapper
            v-else
            id="grant_type"
            :label="$t('responsibilities.grants.duty_type')"
            :hint="$t('responsibilities.grants.duty_type_hint')"
            :error="form.errors.grantee_id"
            required
          >
            <TypeTreeSelect
              id="grant_type"
              v-model="form.grantee_id"
              :types="dutyTypeOptions"
              as-string
              :placeholder="$t('mailing_lists.sheet.pick')"
            />
          </FormFieldWrapper>
        </template>

        <FormFieldWrapper
          v-else
          id="grant_institution"
          :label="$t('responsibilities.grants.institution')"
          :hint="$t('responsibilities.grants.institutions_hint')"
          :error="form.errors.grantee_id"
          required
        >
          <p v-if="!options" class="text-sm text-muted-foreground">
            {{ $t('Įkeliama…') }}
          </p>
          <SingleSelect
            v-else
            v-model="selectedInstitution"
            :options="options.institutions"
            label-field="name"
            value-field="id"
            :placeholder="$t('mailing_lists.sheet.pick')"
          />
        </FormFieldWrapper>

        <template v-if="scopes.length">
          <FormFieldWrapper
            v-if="scopeOptions.length > 1"
            id="grant_scope_type"
            :label="$t('responsibilities.sheet.scope')"
            :hint="$t('responsibilities.grants.scope_hint')"
            :error="form.errors.scope_type"
          >
            <FormSegmentedControl
              v-model="form.scope_type"
              :options="scopeOptions"
              :label="$t('responsibilities.sheet.scope')"
              test-id-prefix="grant-scope"
            />
          </FormFieldWrapper>
          <p
            v-if="form.scope_type === OWN_TENANT"
            class="text-sm text-muted-foreground"
            data-testid="grant-own-tenant-hint"
          >
            {{
              $t(
                form.grantee_type === INSTITUTION
                  ? 'responsibilities.grants.institution_tenant_hint'
                  : 'responsibilities.grants.own_tenant_hint',
              )
            }}
          </p>
          <FormFieldWrapper
            v-else
            id="grant_scope_id"
            :label="$t(`responsibilities.sheet.${form.scope_type}`)"
            :error="form.errors.scope_id"
            required
          >
            <p v-if="!options" class="text-sm text-muted-foreground">
              {{ $t('Įkeliama…') }}
            </p>
            <TypeTreeSelect
              v-else-if="form.scope_type === 'institution_type'"
              id="grant_scope_id"
              v-model="form.scope_id"
              :types="options.institutionTypes"
              as-string
              :placeholder="$t('mailing_lists.sheet.pick')"
            />
            <SingleSelect
              v-else
              v-model="selectedScope"
              :options="scopeTargets"
              label-field="label"
              value-field="id"
              :placeholder="$t('mailing_lists.sheet.pick')"
            />
          </FormFieldWrapper>
        </template>
      </div>
    </SheetForm>

    <ConfirmDialog
      :open="removeTarget !== null"
      :title="$t('responsibilities.grants.remove_confirm', { name: removeTarget?.label ?? '' })"
      :description="$t('responsibilities.grants.remove_description')"
      :confirm-label="$t('responsibilities.grants.remove')"
      destructive
      @update:open="!$event && (removeTarget = null)"
      @confirm="remove"
    />

    <AccessChangeWarningDialog
      :open="accessWarningOpen"
      :report="accessWarningReport"
      @update:open="accessWarningOpen = $event"
      @confirm="accessWarningConfirm"
      @cancel="accessWarningCancel"
    />
  </div>
</template>

<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { Ban, Briefcase, Landmark, Plus, Tags, TriangleAlert, UserRound } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import AccessChangeWarningDialog from '@/Components/AdminForms/AccessChangeWarningDialog.vue';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { TypeTreeSelect } from '@/Components/AdminForms/TypeTree';
import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import InflectedDutyName from '@/Components/Duties/InflectedDutyName.vue';
import {
  ConfirmDialog,
  EmptyState,
  FormSegmentedControl,
  OverviewSection,
  SectionHeaderAction,
  SheetForm,
  type FormSegmentOption,
} from '@/Components/Patterns';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { SingleSelect } from '@/Components/ui/single-select';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';
import DutySearchField, { type DutyHit } from '@/Features/Admin/Occupancy/DutySearchField.vue';
import { permissionLabel } from '@/Features/Admin/PermissionMatrix/permissionLabels';

import type {
  GrantScopeValue,
  ResponsibilityGrantOptions,
  ResponsibilityGrantsPayload,
  ResponsibilityScopeValue,
} from './types';

const DUTY = 'duty';
const DUTY_TYPE = 'duty_type';
const INSTITUTION = 'institution';
const OWN_TENANT = 'own_tenant';
type Grantee = typeof DUTY | typeof DUTY_TYPE | typeof INSTITUTION;

const props = withDefaults(
  defineProps<{
    roleId: string;
    grants: ResponsibilityGrantsPayload;
    /** Levels the responsibility's purpose may cover; empty for most responsibilities. */
    scopes: ResponsibilityScopeValue[];
    canUpdate: boolean;
    /** Only a super admin may take away a responsibility someone holds directly. */
    canRemoveUsers?: boolean;
    isSuperAdmin?: boolean;
    dutyTypeOptions: { id: number; title: string; parent_id: number | null }[];
    /** Permissions that keep this responsibility from being given to a duty type. */
    typeGrantBlockedBy?: string[];
    /** Optional prop: loaded when the sheet opens. */
    options?: ResponsibilityGrantOptions;
  }>(),
  {
    typeGrantBlockedBy: () => [],
    options: undefined,
  },
);

interface GrantRow {
  id: string;
  label: string;
  href: string;
  detail: string;
  scope?: string | null;
  warning?: string;
  needsScope?: boolean;
  canReapply?: boolean;
  user?: App.Entities.User;
}

const groups = computed(() => {
  const { grants, isSuperAdmin } = props;

  return [
    {
      key: 'user',
      title: 'responsibilities.grants.users',
      icon: UserRound,
      visible: isSuperAdmin || grants.users.length,
      hint: isSuperAdmin
        ? 'responsibilities.grants.users_super_admin_hint'
        : 'responsibilities.grants.users_hint',
      items: grants.users.map((holder): GrantRow => ({
        id: holder.id,
        label: holder.name,
        href: route('users.show', holder.id),
        detail: isSuperAdmin
          ? ''
          : holder.tenants.length
            ? `${$t('responsibilities.grants.applies_in')} ${holder.tenants.join(', ')}`
            : $t('responsibilities.grants.no_current_duties'),
        user: holder as unknown as App.Entities.User,
      })),
    },
    {
      key: 'duty',
      title: 'responsibilities.grants.duties',
      icon: Briefcase,
      visible: !isSuperAdmin,
      add: { kind: DUTY, label: 'responsibilities.grants.add' } as const,
      empty: 'responsibilities.grants.duties_empty',
      items: grants.duties.map((grant): GrantRow => ({
        id: grant.id,
        label: grant.duty.name,
        href: route('duties.show', grant.duty.id),
        detail: [
          grant.institution?.name,
          grant.tenant,
          $tChoice('responsibilities.grants.holders', grant.holders_count, {
            count: grant.holders_count,
          }),
        ]
          .filter(Boolean)
          .join(' · '),
        scope: grant.scope_name
          ? `${$t(`responsibilities.scopes.${grant.scope_type}`)} · ${grant.scope_name}`
          : null,
        warning: grant.missing_permissions.length
          ? $t('responsibilities.grants.missing', {
              permissions: grant.missing_permissions.map(permissionLabel).join(', '),
            })
          : undefined,
      })),
    },
    {
      key: 'duty-type',
      title: 'responsibilities.grants.duty_types',
      icon: Tags,
      visible: !isSuperAdmin,
      add: { kind: DUTY_TYPE, label: 'responsibilities.grants.add_type' } as const,
      empty: 'responsibilities.grants.duty_types_empty',
      hint: 'responsibilities.grants.duty_types_hint',
      items: grants.dutyTypes.map((grant): GrantRow => ({
        id: grant.id,
        label: grant.type.title,
        href: route('dutyTypes.show', grant.type.id),
        detail: $tChoice('responsibilities.grants.reaches', grant.duties_count, {
          count: grant.duties_count,
        }),
        scope: scopeLabel(grant),
        needsScope: grant.needs_scope,
        warning: grant.needs_scope ? $t('types.grant_needs_scope') : undefined,
      })),
    },
    {
      key: 'institution',
      title: 'responsibilities.grants.institutions',
      icon: Landmark,
      visible: !isSuperAdmin && (grants.institutions.length || props.canUpdate),
      add: { kind: INSTITUTION, label: 'responsibilities.grants.add_institution' } as const,
      empty: 'responsibilities.grants.institutions_empty',
      hint: 'responsibilities.grants.institutions_hint',
      items: grants.institutions.map((grant): GrantRow => ({
        id: grant.id,
        label: grant.institution.name,
        href: route('institutions.show', grant.institution.id),
        detail: $tChoice('responsibilities.grants.reaches', grant.duties_count, {
          count: grant.duties_count,
        }),
        scope: scopeLabel(grant),
      })),
    },
    {
      key: 'exemption',
      title: 'responsibilities.grants.exemptions',
      icon: Ban,
      visible: !isSuperAdmin && grants.exemptions.length,
      hint: 'responsibilities.grants.exemptions_hint',
      items: grants.exemptions.map((exemption): GrantRow => ({
        id: exemption.duty.id,
        label: exemption.duty.name,
        href: route('duties.show', { duty: exemption.duty.id, tab: 'responsibilities' }),
        detail: [
          exemption.institution,
          exemption.tenant,
          ...exemption.sources.map(({ source, name }) =>
            $t(`responsibilities.duty.via_${source}`, { name: name ?? '' }),
          ),
        ]
          .filter(Boolean)
          .join(' · '),
        canReapply: exemption.can_reapply,
      })),
    },
  ].filter((group) => group.visible);
});

const {
  report: accessWarningReport,
  open: accessWarningOpen,
  guardedSubmit,
  confirm: accessWarningConfirm,
  cancel: accessWarningCancel,
} = useAccessChangeGuard();
const sheetOpen = ref(false);
const removeTarget = ref<{ kind: 'grant' | 'user'; id: string; label: string } | null>(null);
let dutyHit: DutyHit | null = null;

const form = useForm({
  grantee_type: DUTY as Grantee,
  grantee_id: '',
  scope_type: (props.scopes[0] ?? null) as GrantScopeValue | null,
  scope_id: '',
});

const granteeOptions: FormSegmentOption<Grantee>[] = [
  { value: DUTY, label: $t('responsibilities.grants.to_duty') },
  { value: DUTY_TYPE, label: $t('responsibilities.grants.to_duty_type') },
  { value: INSTITUTION, label: $t('responsibilities.grants.to_institution') },
];

// A type reaches duties in every padalinys, so it may cover each duty's own one; an institution's
// duties all share its padalinys, so that is the only padalinys it can cover.
const scopeOptions = computed<FormSegmentOption<GrantScopeValue>[]>(() => {
  const hasTenant = props.scopes.includes('tenant');
  const values: GrantScopeValue[] = {
    [DUTY]: [...props.scopes],
    [DUTY_TYPE]: hasTenant ? [OWN_TENANT, ...props.scopes] : [...props.scopes],
    [INSTITUTION]: props.scopes.map((scope): GrantScopeValue =>
      scope === 'tenant' ? OWN_TENANT : scope,
    ),
  }[form.grantee_type];

  return values.map((scope) => ({ value: scope, label: $t(`responsibilities.scopes.${scope}`) }));
});

function scopeLabel(grant: {
  scope_type: GrantScopeValue | null;
  scope_name: string | null;
}): string | null {
  return grant.scope_type === OWN_TENANT
    ? $t('responsibilities.scopes.own_tenant')
    : grant.scope_name;
}

// Pickers work on whole objects; the form stores ids.
const selectedDuty = computed<DutyHit | null>({
  get: () => (form.grantee_id ? dutyHit : null),
  set: (duty) => {
    dutyHit = duty;
    form.grantee_id = duty?.id ?? '';
  },
});
const selectedInstitution = computed({
  get: () =>
    props.options?.institutions.find((institution) => institution.id === form.grantee_id) ?? null,
  set: (institution: { id: string } | null) => {
    form.grantee_id = institution?.id ?? '';
  },
});

const scopeTargets = computed(() => {
  if (!props.options) {
    return [];
  }

  return {
    tenant: props.options.tenants.map((tenant) => ({ id: tenant.id, label: tenant.shortname })),
    institution_type: props.options.institutionTypes.map((type) => ({
      id: type.id,
      label: type.title,
    })),
    institution: props.options.institutions.map((institution) => ({
      id: institution.id,
      label: institution.name,
    })),
  }[form.scope_type === OWN_TENANT || !form.scope_type ? 'tenant' : form.scope_type];
});
const selectedScope = computed({
  get: () => scopeTargets.value.find((target) => target.id === form.scope_id) ?? null,
  set: (target: { id: string } | null) => {
    form.scope_id = target?.id ?? '';
  },
});

watch(
  () => form.grantee_type,
  () => {
    form.grantee_id = '';
    dutyHit = null;
    form.scope_type = scopeOptions.value[0]?.value ?? null;
  },
);
watch(
  () => form.scope_type,
  () => {
    form.scope_id = '';
  },
);

// A full visit drops the deferred grants and swaps the list for its skeleton, which resets the scroll.
const GRANT_CHANGE_PROPS = ['grants', 'people', 'facts', 'can', 'flash'];

function openSheet(grantee: Grantee): void {
  form.reset();
  form.clearErrors();
  form.grantee_type = grantee;
  form.scope_type = scopeOptions.value[0]?.value ?? null;
  sheetOpen.value = true;
  router.reload({ only: ['grantOptions'] });
}

function submit(): void {
  form
    .transform((data) => {
      if (!props.scopes.length) {
        return { grantee_type: data.grantee_type, grantee_id: data.grantee_id };
      }

      return data.scope_type === OWN_TENANT
        ? {
            grantee_type: data.grantee_type,
            grantee_id: data.grantee_id,
            scope_type: data.scope_type,
          }
        : data;
    })
    .post(route('responsibilities.grants.store', props.roleId), {
      preserveScroll: true,
      only: GRANT_CHANGE_PROPS,
      onSuccess: () => {
        form.defaults();
        sheetOpen.value = false;
      },
    });
}

function reapply(dutyId: string): void {
  router.delete(route('duties.responsibilities.unexempt', dutyId), {
    data: { role_id: props.roleId },
    preserveScroll: true,
    only: GRANT_CHANGE_PROPS,
  });
}

function remove(): void {
  const target = removeTarget.value;
  removeTarget.value = null;

  if (target) {
    guardedSubmit((acknowledge) => {
      const url =
        target.kind === 'user'
          ? route('responsibilities.users.destroy', { role: props.roleId, user: target.id })
          : route('responsibilities.grants.destroy', { role: props.roleId, grant: target.id });

      router.delete(url, {
        data: { acknowledge_access_change: acknowledge },
        preserveScroll: true,
        only: GRANT_CHANGE_PROPS,
      });
    });
  }
}
</script>
