<template>
  <FormPanel
    :title="$t('forms.fields.assignable_tenants')"
    :icon="Users"
    :collapsible="canEditDuty"
    :open="true"
    :summary="visibleRows.map(shortnameOf).join(', ')"
    data-testid="assignable-tenants-section"
  >
    <div class="space-y-3">
      <MultiSelect
        v-if="canEditDuty"
        id="assignable-tenants"
        v-model="selectedTenants"
        :aria-label="$t('forms.fields.assignable_tenants')"
        :options="tenants"
        label-field="shortname"
        value-field="id"
        :placeholder="$t('forms.placeholders.select_tenants')"
      />
      <div
        v-if="visibleRows.length > 0"
        class="divide-y divide-border rounded-md border border-border"
      >
        <div
          v-for="row in visibleRows"
          :key="row.tenant_id"
          class="flex min-h-11 flex-wrap items-center gap-x-3 gap-y-1 px-3 py-1"
        >
          <span class="text-sm font-medium text-foreground">{{ shortnameOf(row) }}</span>
          <span
            class="rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-xs font-semibold text-muted-foreground"
            :data-testid="`tenant-occupancy-${row.tenant_id}`"
          >
            {{ occupancyOf(row) }} / {{ row.quota ?? '∞' }}
          </span>
          <DutyHoldersPopover :holders="holdersOf(row)" avatars-only new-tab />
          <div v-if="canEditDuty" class="ml-auto flex items-center gap-2">
            <Label :for="`quota-${row.tenant_id}`" class="text-xs text-muted-foreground">{{
              $t('Kvota')
            }}</Label>
            <NumberField
              :id="`quota-${row.tenant_id}`"
              v-model="row.quota"
              size="sm"
              :min="1"
              placeholder="∞"
              class="w-32"
            />
            <Button
              type="button"
              variant="ghost"
              size="icon-sm"
              class="text-destructive u-touch"
              :aria-label="`${entityText('remove', 'tenant')}: ${shortnameOf(row)}`"
              @click="removeRow(row.tenant_id)"
            >
              <Trash2 class="size-3.5" />
            </Button>
          </div>
        </div>
      </div>
      <Button
        v-if="!canEditDuty && manageHref"
        as-child
        variant="brand"
        data-testid="assignable-tenants-manage"
      >
        <Link :href="manageHref">
          {{ $t('forms.fields.manage_unit_representatives') }}
          <ArrowRight class="size-4" aria-hidden="true" />
        </Link>
      </Button>
      <Button
        v-if="canEditDuty"
        type="button"
        variant="ghost"
        size="sm"
        voice="sentence"
        class="text-muted-foreground u-touch"
        data-testid="assignable-tenants-clear"
        @click="emit('clear')"
      >
        {{ $t('Nebeleisti kitiems padaliniams skirti atstovų') }}
      </Button>
    </div>
  </FormPanel>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Trash2, Users } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import DutyHoldersPopover from '@/Components/Duties/DutyHoldersPopover.vue';
import { FormPanel } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Label } from '@/Components/ui/label';
import { MultiSelect } from '@/Components/ui/multi-select';
import { NumberField } from '@/Components/ui/number-field';
import type { UserWithPivot } from '@/Types/DutyAssignment';
import { entityText } from '@/Utils/entityText';

import { visibleAssignableTenantRows, type AssignableTenantRow } from './dutyFormRows';

/** Delegated seats: units allowed to name representatives to this duty, each with an optional quota. */
const props = defineProps<{
  tenants: { id: number; shortname: string }[];
  canEditDuty: boolean;
  actingTenantIds: number[];
  /** Members each unit already picked, by tenant id. */
  pickedUsers: Record<number, string[]>;
  exOfficioMembers: { tenant_id?: number | null }[];
  /** Current members; each row shows those who take its unit's seats. */
  holders?: UserWithPivot[];
  /** The duty's own page, where a unit that cannot edit the duty manages its representatives. */
  manageHref?: string;
}>();

const rows = defineModel<AssignableTenantRow[]>('rows', { required: true });

const emit = defineEmits<{ clear: [] }>();

const selectedTenants = computed({
  get: () => {
    const ids = new Set(rows.value.map((row) => row.tenant_id));
    return props.tenants.filter((tenant) => ids.has(tenant.id));
  },
  set: (tenants: { id: number; shortname: string }[]) => {
    const quotas = new Map(rows.value.map((row) => [row.tenant_id, row.quota]));
    rows.value = tenants.map((tenant) => ({
      tenant_id: tenant.id,
      quota: quotas.get(tenant.id) ?? null,
    }));
  },
});

const visibleRows = computed(() =>
  visibleAssignableTenantRows(rows.value, props.canEditDuty, props.actingTenantIds),
);

const shortnameOf = (row: AssignableTenantRow) =>
  props.tenants.find((tenant) => tenant.id === row.tenant_id)?.shortname ?? String(row.tenant_id);

const occupancyOf = (row: AssignableTenantRow) =>
  (props.pickedUsers[row.tenant_id] ?? []).length +
  props.exOfficioMembers.filter((member) => member.tenant_id === row.tenant_id).length;

const holdersOf = (row: AssignableTenantRow) =>
  (props.holders ?? []).filter((holder) => holder.pivot?.tenant_id === row.tenant_id);

function removeRow(tenantId: number): void {
  rows.value = rows.value.filter((row) => row.tenant_id !== tenantId);
}
</script>
