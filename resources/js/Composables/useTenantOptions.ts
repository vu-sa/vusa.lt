import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { TenantType } from '@/Types/enums';

export interface TenantOption {
  label: string;
  key: string;
  primary_institution?: {
    short_name?: string;
    image_url?: string;
    image_focal_point?: string;
  };
  isMainOffice?: boolean;
}

/**
 * Shared logic behind the "Padalinys" (tenant) switcher — used by the desktop
 * `PadalinysSelector` popover and the mobile drill-down tenant panel, so both stay in sync.
 *
 * Switching tenants is a full page load to a different subdomain, not an Inertia visit,
 * because each tenant is served from its own subdomain. Each Inertia page declares whether
 * its equivalent exists on every tenant or should fall back to the selected tenant's home page.
 */
export function useTenantOptions(prependOptions?: TenantOption[]) {
  const page = usePage();

  const options = computed<TenantOption[]>(() => {
    // Representation units only: PKP tenants are student initiatives and have no public
    // subdomain of their own to switch to. This used to also carry an unexplained
    // `tenant.id <= 17` cut-off, which would have silently hidden the 18th padalinys.
    const tenantOptions = page.props.tenants
      .filter(
        (tenant) => tenant.type === TenantType.Padalinys || tenant.type === TenantType.Pagrindinis,
      )
      .map((tenant): TenantOption => ({
        // The unit's name is whatever follows "atstovybė " in its full name — but the main
        // tenant *is* "Vilniaus universiteto Studentų atstovybė", so nothing follows and the
        // label came out empty. Falling back to the shortname gives it "VU SA" instead of a
        // blank row.
        label: $t(tenant.fullname.split('atstovybė ')[1] || tenant.shortname),
        key: tenant.alias,
        primary_institution: tenant.primary_institution
          ? {
              short_name: Array.isArray(tenant.primary_institution.short_name)
                ? tenant.primary_institution.short_name[0]
                : tenant.primary_institution.short_name || undefined,
              image_url: tenant.primary_institution.image_url || undefined,
              image_focal_point: tenant.primary_institution.image_focal_point || undefined,
            }
          : undefined,
        isMainOffice: tenant.type === TenantType.Pagrindinis,
      }));

    return prependOptions ? [...prependOptions, ...tenantOptions] : tenantOptions;
  });

  const isActive = (key: string): boolean => page.props.tenant?.alias === key;

  /** The other tenant's subdomain URL, at the destination declared by the current page. */
  const tenantSwitchUrl = (key: string | string[]): string => {
    let alias: string = Array.isArray(key) ? (key[0] ?? '') : key;

    const hostWithoutSubdomain = window.location.host.split('.').slice(1).join('.');

    if (alias === 'vusa') {
      alias = 'www';
    }

    const path =
      page.props.tenantSwitchTarget === 'same-page' ? page.url : `/${page.props.app.locale}`;

    return `${window.location.protocol}//${alias}.${hostWithoutSubdomain}${path}`;
  };

  const switchTenant = (key: string | string[]) => {
    window.location.href = tenantSwitchUrl(key);
  };

  const currentLabel = (mainTenantLabel?: string) =>
    computed(() => {
      if (page.props.tenant?.alias === 'vusa') {
        return $t(mainTenantLabel ?? 'Padaliniai');
      }
      return $t(page.props.tenant?.shortname?.split(' ').pop() ?? 'Padaliniai');
    });

  return {
    options,
    isActive,
    tenantSwitchUrl,
    switchTenant,
    currentLabel,
  };
}
