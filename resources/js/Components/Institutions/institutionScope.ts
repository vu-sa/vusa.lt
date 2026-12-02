import { InstitutionScope } from '@/Types/enums';

/** VU SA's own bodies read in brand, the bodies it delegates into in VU burgundy. */
export const institutionScopeTextClass = (scope: InstitutionScope | string) => (scope === InstitutionScope.Vusa
  ? 'text-brand'
  : 'text-[#78003F] dark:text-[#B46A7A]');
