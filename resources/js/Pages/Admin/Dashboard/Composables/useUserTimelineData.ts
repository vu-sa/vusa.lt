/**
 * Composable for managing user timeline data with related institutions merging.
 * Centralizes the logic for combining user's direct institutions with related institutions.
 */
import { computed, type Ref, type ComputedRef } from 'vue';

import type {
  AtstovavimasGap,
  AtstovavimasInstitution,
  GanttMeeting,
  GanttInstitution,
  GanttDutyMember,
  InactivePeriod,
} from '../types';
import {
  extractCheckInGaps,
  extractDutyMembers,
  calculateInactivePeriods,
  formatInstitutionsForGantt,
  buildInstitutionNamesMap,
  buildInstitutionPublicMeetingsMap,
  buildInstitutionPeriodicityMap,
  mergeRecordMaps,
} from '../utils/ganttHelpers';

interface UseUserTimelineDataOptions {
  /** User's direct institutions */
  institutions: Ref<AtstovavimasInstitution[]> | ComputedRef<AtstovavimasInstitution[]>;
  /** User's direct meetings */
  meetings: Ref<GanttMeeting[]> | ComputedRef<GanttMeeting[]>;
  /** Check-ins of the user's institutions */
  gaps: Ref<AtstovavimasGap[]> | ComputedRef<AtstovavimasGap[]>;
  /** Related institutions (lazy-loaded) */
  relatedInstitutions: Ref<AtstovavimasInstitution[]> | ComputedRef<AtstovavimasInstitution[]>;
  /** Whether to show related institutions */
  showRelatedInstitutions: Ref<boolean>;
  /** Base duty members from user's institutions */
  baseDutyMembers?: Ref<GanttDutyMember[]> | ComputedRef<GanttDutyMember[]>;
  /** Base inactive periods from user's institutions */
  baseInactivePeriods?: Ref<InactivePeriod[]> | ComputedRef<InactivePeriod[]>;
  /** Base institution names map */
  baseInstitutionNames?: Ref<Record<string, string>> | ComputedRef<Record<string, string>>;
  /** Base has public meetings map */
  baseInstitutionHasPublicMeetings?:
    | Ref<Record<string, boolean>>
    | ComputedRef<Record<string, boolean>>;
  /** Base institution periodicity map */
  baseInstitutionPeriodicity?: Ref<Record<string, number>> | ComputedRef<Record<string, number>>;
}

export function useUserTimelineData(options: UseUserTimelineDataOptions) {
  const {
    institutions,
    meetings,
    gaps,
    relatedInstitutions,
    showRelatedInstitutions,
    baseDutyMembers,
    baseInactivePeriods,
    baseInstitutionNames,
    baseInstitutionHasPublicMeetings,
    baseInstitutionPeriodicity,
  } = options;

  const directInstitutionIds = computed(
    () => new Set(institutions.value.map((institution) => String(institution.id))),
  );

  const visibleRelatedInstitutions = computed(() =>
    relatedInstitutions.value.filter((institution) => {
      if (!institution.source_institution_id) {
        return true;
      }

      return directInstitutionIds.value.has(String(institution.source_institution_id));
    }),
  );

  // Merged institutions: user's + related (when enabled)
  const mergedInstitutions = computed<GanttInstitution[]>(() => {
    const userFormatted = formatInstitutionsForGantt(institutions.value, false);

    if (!showRelatedInstitutions.value || !visibleRelatedInstitutions.value.length) {
      return userFormatted;
    }

    const relatedFormatted = formatInstitutionsForGantt(visibleRelatedInstitutions.value, true);
    return [...userFormatted, ...relatedFormatted];
  });

  // Merged meetings: user's + extracted from related institutions
  // Related institutions' meetings arrive through the same windowed store as the user's own.
  const mergedMeetings = computed<GanttMeeting[]>(() => meetings.value);

  const mergedGaps = computed<AtstovavimasGap[]>(() => {
    if (!showRelatedInstitutions.value || !visibleRelatedInstitutions.value.length) {
      return gaps.value;
    }

    return [...gaps.value, ...extractCheckInGaps(visibleRelatedInstitutions.value)];
  });

  // Merged duty members
  const mergedDutyMembers = computed<GanttDutyMember[]>(() => {
    const base = baseDutyMembers?.value ?? [];

    if (!showRelatedInstitutions.value || !visibleRelatedInstitutions.value.length) {
      return base;
    }

    const relatedMembers = extractDutyMembers(visibleRelatedInstitutions.value);
    return [...base, ...relatedMembers];
  });

  // Merged inactive periods
  const mergedInactivePeriods = computed<InactivePeriod[]>(() => {
    const base = baseInactivePeriods?.value ?? [];

    if (!showRelatedInstitutions.value || !visibleRelatedInstitutions.value.length) {
      return base;
    }

    const relatedMembers = extractDutyMembers(visibleRelatedInstitutions.value);
    const relatedPeriods = calculateInactivePeriods(
      visibleRelatedInstitutions.value,
      relatedMembers,
    );
    return [...base, ...relatedPeriods];
  });

  // Merged institution names map
  const mergedInstitutionNames = computed<Record<string, string>>(() => {
    const base = baseInstitutionNames?.value ?? buildInstitutionNamesMap(institutions.value);

    if (!showRelatedInstitutions.value || !visibleRelatedInstitutions.value.length) {
      return base;
    }

    const relatedNames = buildInstitutionNamesMap(visibleRelatedInstitutions.value);
    return mergeRecordMaps(base, relatedNames);
  });

  // Merged has public meetings map
  const mergedInstitutionHasPublicMeetings = computed<Record<string, boolean>>(() => {
    const base =
      baseInstitutionHasPublicMeetings?.value ??
      buildInstitutionPublicMeetingsMap(institutions.value);

    if (!showRelatedInstitutions.value || !visibleRelatedInstitutions.value.length) {
      return base;
    }

    const relatedPublic = buildInstitutionPublicMeetingsMap(visibleRelatedInstitutions.value);
    return mergeRecordMaps(base, relatedPublic);
  });

  // Merged institution periodicity map
  const mergedInstitutionPeriodicity = computed<Record<string, number>>(() => {
    const base =
      baseInstitutionPeriodicity?.value ?? buildInstitutionPeriodicityMap(institutions.value);

    if (!showRelatedInstitutions.value || !visibleRelatedInstitutions.value.length) {
      return base;
    }

    const relatedPeriodicity = buildInstitutionPeriodicityMap(visibleRelatedInstitutions.value);
    return mergeRecordMaps(base, relatedPeriodicity);
  });

  return {
    mergedInstitutions,
    mergedMeetings,
    mergedGaps,
    mergedDutyMembers,
    mergedInactivePeriods,
    mergedInstitutionNames,
    mergedInstitutionHasPublicMeetings,
    mergedInstitutionPeriodicity,
  };
}
