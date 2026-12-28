import type { InstitutionCardData } from '@/Components/Public/Institutions/useInstitutionCard';
import type { RawInstitutionDocument } from '@/Search/public/InstitutionSearchService';

// Institution search interfaces - adapted from DocumentSearchTypes

// Core search interfaces
// A type, not an interface: only a type satisfies BaseSearchFilters' index signature without loosening its keys.
export type InstitutionSearchFilters = {
  query: string;
  tenants: string[];
  types: string[]; // Institution type slugs for filtering
  hasContacts: boolean | null; // Filter by whether institution has active contacts
};

export interface InstitutionFacet {
  field: string;
  label: string;
  values: Array<{
    value: string;
    label: string;
    count: number | null;
    highlighted?: string;
    isSelected?: boolean;
    level?: number;
  }>;
}

export type { SearchError } from './DocumentSearchTypes';

// Institution-specific preferences
export interface InstitutionSearchPreferences {
  viewMode: 'grid' | 'list';
  recentSearches: string[];
}

export interface InstitutionSearchHit extends InstitutionCardData {
  id: string;
  is_student_representation?: boolean;
  type_slugs?: string[];
  short_name?: string | null;
  contacts?: RawInstitutionDocument['contacts'];
  duties?: RawInstitutionDocument['duties'];
}
