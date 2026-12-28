import { usePage } from '@inertiajs/vue3';
import { computed, inject, type ComputedRef, type InjectionKey } from 'vue';

/** What the server lets this editor offer; form rights are separate from page rights. */
export interface FormBlockAccess {
  canPick: boolean;
  canCreate: boolean;
  /** Create pages only: tenants a new form may belong to, `null` for all. */
  createTenantIds?: number[] | null;
}

/** Tenant of the content being edited; a quick-created form belongs to it. */
export const CONTENT_TENANT_ID: InjectionKey<ComputedRef<number | null>> =
  Symbol('content-tenant-id');

export function useFormBlockAccess() {
  const page = usePage();
  const tenantId = inject(
    CONTENT_TENANT_ID,
    computed(() => null),
  );
  const access = computed(() => page.props.formBlock as FormBlockAccess | undefined);

  const canPick = computed(() => access.value?.canPick === true);
  const canCreate = computed(() => {
    // Embedding needs view rights, so creating alone would end in a refused save.
    if (!canPick.value || !access.value?.canCreate || tenantId.value === null) return false;
    const { createTenantIds } = access.value;

    return !createTenantIds || createTenantIds.includes(tenantId.value);
  });

  return { tenantId, canPick, canCreate };
}
