<template>
  <div
    data-tour="tenant-scope"
    data-slot="tenant-scope-selector"
    :class="compact ? 'inline-flex' : 'border-y border-border py-4'"
  >
    <div
      :class="
        compact
          ? 'inline-flex'
          : 'flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between'
      "
    >
      <div v-if="!compact" class="flex items-start gap-3">
        <div
          class="flex size-9 shrink-0 items-center justify-center border border-border text-brand"
        >
          <Building2 class="size-4" />
        </div>
        <div class="space-y-1">
          <h2 class="font-semibold">
            {{ resolvedTitle }}
          </h2>
          <p class="text-sm text-muted-foreground">
            {{ resolvedDescription }}
          </p>
        </div>
      </div>

      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button
            variant="outline"
            voice="sentence"
            class="w-full justify-between gap-3 border-border px-4 font-semibold sm:w-auto sm:min-w-72"
            data-testid="tenant-scope-trigger"
            @click="$emit('engage')"
          >
            <Building2 class="size-4 shrink-0 text-brand" aria-hidden="true" />
            <span class="truncate">
              <span v-if="label" class="font-normal text-muted-foreground">{{ label }}:</span>
              {{ triggerLabel }}
            </span>
            <span class="ml-auto shrink-0 text-xs font-normal text-muted-foreground tabular-nums">
              {{ selectedTenants.length }}/{{ tenants.length }}
            </span>
            <ChevronDown class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-72">
          <DropdownMenuLabel class="flex items-center justify-between gap-3">
            <span>{{ $t('forms.fields.tenants') }}</span>
            <div class="flex gap-1">
              <Button
                size="xs"
                variant="ghost"
                voice="sentence"
                :disabled="selectedTenants.length === tenants.length"
                @click.stop="selectAllTenants"
              >
                {{ $t('Visi') }}
              </Button>
              <Button
                size="xs"
                variant="ghost"
                voice="sentence"
                :disabled="selectedTenants.length <= 1"
                :title="$t('visak.tenant_scope.keep_one_hint')"
                @click.stop="keepOneTenant"
              >
                {{ $t('visak.tenant_scope.keep_one') }}
              </Button>
            </div>
          </DropdownMenuLabel>
          <p v-if="compact && description" class="px-2 pb-2 text-xs text-muted-foreground">
            {{ description }}
          </p>
          <DropdownMenuSeparator />
          <div class="max-h-64 overflow-y-auto">
            <DropdownMenuCheckboxItem
              v-for="tenant in tenants"
              :key="tenant.id"
              :model-value="selectedTenants.includes(String(tenant.id))"
              :disabled="isFinalSelectedTenant(String(tenant.id))"
              @update:model-value="(checked) => toggleTenant(String(tenant.id), checked)"
              @select.prevent
            >
              {{ tenant.shortname }}
            </DropdownMenuCheckboxItem>
          </div>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Building2, ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuCheckboxItem,
  DropdownMenuContent,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { entityText } from '@/Utils/entityText';

import type { AtstovavimasTenant } from '../types';

const props = defineProps<{
  tenants: AtstovavimasTenant[];
  selectedTenants: string[];
  title?: string;
  description?: string;
  compact?: boolean;
  /** Names what the selection drives, e.g. "Rodikliai", when the page has more than one scope. */
  label?: string;
}>();

const emit = defineEmits<{
  'update:selectedTenants': [tenantIds: string[]];
  engage: [];
}>();

const triggerLabel = computed(() => {
  if (props.selectedTenants.length === props.tenants.length) {
    return entityText('all', 'tenant');
  }

  if (props.selectedTenants.length === 1) {
    return (
      props.tenants.find((tenant) => String(tenant.id) === props.selectedTenants[0])?.shortname ??
      $t('forms.fields.tenant')
    );
  }

  return $t('visak.tenant_scope.selected_count', { count: props.selectedTenants.length });
});

const resolvedTitle = computed(() => props.title ?? $t('visak.tenant_scope.title'));
const resolvedDescription = computed(
  () => props.description ?? $t('visak.tenant_scope.description'),
);

function toggleTenant(tenantId: string, checked: boolean): void {
  if (!checked && isFinalSelectedTenant(tenantId)) {
    return;
  }

  const selected = new Set(props.selectedTenants);

  if (checked) {
    selected.add(tenantId);
  } else {
    selected.delete(tenantId);
  }

  emit(
    'update:selectedTenants',
    props.tenants.map((tenant) => String(tenant.id)).filter((id) => selected.has(id)),
  );
  emit('engage');
}

function selectAllTenants(): void {
  emit(
    'update:selectedTenants',
    props.tenants.map((tenant) => String(tenant.id)),
  );
  emit('engage');
}

/** Deselect all but the first currently-selected tenant (at least one must stay selected). */
function keepOneTenant(): void {
  const kept = props.selectedTenants[0] ?? props.tenants[0]?.id;
  if (kept === undefined) {
    return;
  }

  emit('update:selectedTenants', [String(kept)]);
  emit('engage');
}

function isFinalSelectedTenant(tenantId: string): boolean {
  return props.selectedTenants.length === 1 && props.selectedTenants.includes(tenantId);
}
</script>
