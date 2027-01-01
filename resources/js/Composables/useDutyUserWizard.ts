import type { Errors, Page } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { ref, reactive, computed, readonly, toRaw, type DeepReadonly } from 'vue';

import type { ImageData } from '@/Types/media';
import { addDaysIso, formatDate, todayIso } from '@/Utils/dateTime';
import {
  inheritedLanguages,
  languagesToChoice,
  MENTORING_LANGUAGES,
  type StudyLanguage,
} from '@/Utils/studyLanguages';

export interface TermNote {
  lt: string;
  en: string;
}

/** What a kuratorius covers; copied to a successor and editable without ending the term. */
export interface StudyDetails {
  studyProgramIds: string[];
  studyDegrees: string[];
  languages: StudyLanguage[] | null;
  note: TermNote;
}

/** As the server allows. */
const NOTE_LENGTH = 100;

export type StudyDetailsPatch = Partial<StudyDetails>;

export const emptyStudyDetails = (): StudyDetails => ({
  studyProgramIds: [],
  studyDegrees: [],
  languages: null,
  note: { lt: '', en: '' },
});

export interface UserChange {
  /** Unique client key for this row; defaults to `userId` and differs for concurrent additions. */
  id?: string;
  userId: string;
  userName: string;
  userEmail?: string | null;
  userPhoto?: string | null;
  action: 'add' | 'remove';
  startDate?: string;
  startDateEdited?: boolean;
  endDate?: string | null;
  endDateEdited?: boolean;
  /** Present once the person has study details to save; absent leaves the term's own alone. */
  details?: StudyDetails;
  isNewUser?: boolean;
  photo?: ImageData | null;
  /** On an addition: the holders this person takes over from; they share one term. */
  replacesUserIds?: string[];
  /** Already holds this duty: their running term gains what they take over, and its dates stay. */
  continues?: boolean;
  nextTerm?: boolean;
  /** Concurrent term for someone already on this study-programme-grouped duty or added again. */
  concurrent?: boolean;
  /** Added on their own before any handover, so undoing one keeps them. */
  standsAlone?: boolean;
  /** On a removal: it exists only because of a handover, so undoing the handover undoes it. */
  fromHandover?: boolean;
}

/** One row of the holder list as `DutyUserWizardPresenter` sends it. */
export interface HolderTerm {
  id: string;
  start_date: string;
  end_date?: string | null;
  via_dutiable_id?: string | null;
  tenant_id?: number | string | null;
  study_programs?: {
    id: string;
    name: string;
    degree?: string | null;
    languages?: string[] | null;
  }[];
  study_degrees?: string[];
  languages?: string[] | null;
  study_program_note?: TermNote | null;
  description?: TermNote | null;
  additional_email?: string | null;
  additional_photo?: string | null;
}

export interface NewUserData {
  name: string;
  email?: string;
  phone?: string;
  profile_photo_path?: string | null;
  temp_id?: string; // For backend correlation with user_changes
}

export interface DutyUserWizardState {
  currentStep: number;
  maxCompletedStep: number;

  // Step 1: Institution
  institution?: App.Entities.Institution;

  // Step 2: Duty
  duty?: App.Entities.Duty;

  // Step 3: User changes
  userChanges: UserChange[];
  newUsersToCreate: NewUserData[];
  /** Dates every addition follows until its own are changed. */
  sharedDates: {
    startDate: string;
    endDate: string | null;
    endDateEdited: boolean;
    startDateEdited?: boolean;
  };

  // Loading and errors
  loading: {
    submission: boolean;
    institutions: boolean;
    duties: boolean;
    /** Lazily-loaded data for step 3. Members are searched on demand, not preloaded. */
  };
  errors: Record<string, string[]>;

  // Validation per step
  validation: {
    institution: boolean;
    duty: boolean;
    users: boolean;
    canProceed: boolean;
  };
}

export interface UseDutyUserWizardOptions {
  assignmentQuotas?: DutyAssignmentQuota[];
  /** State kept from before Back or Forward remounted the page. */
  draft?: DutyUserWizardState;
  /** Set when saving should return to the list of kuratorius duties. */
  returnTo?: () => 'curators' | undefined;
  preSelectedInstitution?: App.Entities.Institution;
  preSelectedDuty?: App.Entities.Duty;
  /** Replaces the plain submit, e.g. to ask before the user loses their own access. */
  submit?: () => void;
  /** Runs before the next page is shown, so a kept draft can be dropped in time. */
  onSaved?: () => void;
  onError?: (errors: Errors) => void;
}

export interface DutyCadenceDates {
  start_date: string;
  end_date: string;
}

export interface DutyAssignmentQuota {
  duty_id: string;
  tenant_id: number;
  limit: number | null;
  seats: DutyQuotaSeat[];
}

interface QuotaPeriod {
  start_date: string;
  end_date: string | null;
}

interface DutyQuotaSeat extends QuotaPeriod {
  user_id: string;
  ex_officio: boolean;
}

function peakSeats(seats: DutyQuotaSeat[], windows: QuotaPeriod[], today: string): number {
  const covers = (period: QuotaPeriod, day: string) =>
    period.start_date <= day && (period.end_date === null || period.end_date >= day);
  const starts = new Set([
    today,
    ...seats.map((seat) => seat.start_date),
    ...windows.map((window) => window.start_date),
  ]);
  let peak = 0;
  for (const day of starts) {
    if (day < today || !windows.some((window) => covers(window, day))) continue;
    const people = new Set(seats.filter((seat) => covers(seat, day)).map((seat) => seat.user_id));
    peak = Math.max(peak, people.size);
  }
  return peak;
}

/**
 * Format date for display in localized format
 */
export function formatDateForDisplay(dateString: string): string {
  return formatDate(dateString, { format: 'full', locale: getActiveLanguage() });
}

/** A holder as the wizard shows them: one per person, however many term rows they have. */
export interface DutyHolderFacts {
  /** Earliest start of a term that has not ended; later than today for an upcoming holder. */
  startDate: string | null;
  /** Every row is an ex officio seat; it follows its root duty and has no manual term to end. */
  exOfficioOnly: boolean;
  /** No term here is this user's to change. */
  readOnly: boolean;
}

interface HolderPivot {
  start_date?: string | null;
  via_dutiable_id?: string | null;
  tenant_id?: number | string | null;
}

export function useDutyUserWizard(options: UseDutyUserWizardOptions = {}) {
  const sharedDefaults = () => ({ startDate: todayIso(), endDate: null, endDateEdited: false });
  const state = (options.draft ??
    reactive<DutyUserWizardState>({
      currentStep: options.preSelectedDuty ? 3 : options.preSelectedInstitution ? 2 : 1,
      maxCompletedStep: options.preSelectedDuty ? 2 : options.preSelectedInstitution ? 1 : 0,

      institution: options.preSelectedInstitution,
      duty: options.preSelectedDuty,

      userChanges: [],
      newUsersToCreate: [],
      sharedDates: sharedDefaults(),

      loading: {
        submission: false,
        institutions: false,
        duties: false,
      },
      errors: {},
      validation: {
        institution: !!options.preSelectedInstitution,
        duty: !!options.preSelectedDuty,
        users: false,
        canProceed: false,
      },
    })) as DutyUserWizardState;

  const cadences = ref<DutyCadenceDates[]>([]);
  let changeSeq = 0;
  const changeKey = (change: Pick<UserChange, 'id' | 'userId'>) => change.id ?? change.userId;
  const findChangeIndex = (idOrUserId: string) => {
    const byId = state.userChanges.findIndex((c) => changeKey(c) === idOrUserId);

    return byId !== -1 ? byId : state.userChanges.findIndex((c) => c.userId === idOrUserId);
  };
  const allowsConcurrentTerms = computed(() => state.duty?.contacts_grouping === 'study_program');
  const quota = computed(() =>
    options.assignmentQuotas?.find((item) => item.duty_id === state.duty?.id),
  );
  const holderRows = computed(() =>
    (state.duty?.current_or_upcoming_users ?? []).filter(
      (user) =>
        !quota.value ||
        Number((user as { pivot?: HolderPivot }).pivot?.tenant_id) === quota.value.tenant_id,
    ),
  );
  const holderFacts = computed(() => {
    const facts = new Map<string, DutyHolderFacts>();
    for (const row of holderRows.value) {
      const { pivot } = row as { pivot?: HolderPivot };
      const start = pivot?.start_date?.slice(0, 10) ?? null;
      const known = facts.get(row.id);
      facts.set(row.id, {
        startDate:
          known?.startDate && (!start || known.startDate < start) ? known.startDate : start,
        exOfficioOnly: (known?.exOfficioOnly ?? true) && Boolean(pivot?.via_dutiable_id),
        readOnly: (known?.readOnly ?? true) && !isManageable(pivot),
      });
    }

    return facts;
  });
  const currentUsers = computed(() =>
    holderRows.value.filter(
      (row, index, rows) => rows.findIndex((other) => other.id === row.id) === index,
    ),
  );
  /** Without a quota the user acts for the duty's own padalinys, so seats another padalinys filled are not theirs to change. */
  const isManageable = (pivot?: HolderPivot) =>
    !pivot?.via_dutiable_id && (Boolean(quota.value) || pivot?.tenant_id == null);
  /** All manageable terms of a holder, earliest first. */
  const holderTerms = (userId: string): HolderTerm[] =>
    holderRows.value
      .filter((row) => row.id === userId)
      .map((row) => (row as unknown as { pivot: HolderTerm }).pivot)
      .sort((a, b) => a.start_date.localeCompare(b.start_date));

  /** The manual term a holder's row describes: the running one, else the next to start. */
  const holderTerm = (userId: string): HolderTerm | undefined => {
    const terms = holderTerms(userId);

    return terms.find(isManageable) ?? terms.find((term) => !term.via_dutiable_id) ?? terms[0];
  };
  const studyScopeKey = (details?: StudyDetails | null): string =>
    JSON.stringify({
      programs: [...new Set((details?.studyProgramIds ?? []).map((id) => id.toLowerCase()))].sort(),
      degrees: [...new Set(details?.studyDegrees ?? [])].sort(),
      note: { lt: (details?.note.lt ?? '').trim(), en: (details?.note.en ?? '').trim() },
    });
  const periodsOverlap = (
    aStart: string,
    aEnd: string | null | undefined,
    bStart: string,
    bEnd: string | null | undefined,
  ): boolean => (!bEnd || aStart <= bEnd) && (!aEnd || bStart <= aEnd);
  const detailsOfTerm = (term?: HolderTerm): StudyDetails => ({
    studyProgramIds: (term?.study_programs ?? []).map((program) => program.id),
    studyDegrees: [...(term?.study_degrees ?? [])],
    languages: term?.languages?.length ? ([...term.languages] as StudyLanguage[]) : null,
    note: { lt: term?.study_program_note?.lt ?? '', en: term?.study_program_note?.en ?? '' },
  });
  const duplicateScopeIds = computed(() => {
    const duplicates = new Set<string>();
    if (!allowsConcurrentTerms.value) return duplicates;

    const removals = new Map(
      state.userChanges
        .filter((change) => change.action === 'remove')
        .map((change) => [change.userId, change.endDate ?? addDaysIso(todayIso(), -1)]),
    );
    const additions = state.userChanges.filter(
      (change) => change.action === 'add' && !change.continues,
    );

    for (let i = 0; i < additions.length; i++) {
      const current = additions[i]!;
      const start = current.startDate ?? state.sharedDates.startDate;
      const end = current.endDate ?? null;
      const key = studyScopeKey(current.details);

      const existingMatch = holderTerms(current.userId)
        .filter(isManageable)
        .some((term) => {
          const termStart = term.start_date.slice(0, 10);
          const removedEnd = removals.get(current.userId);
          const rawEnd = term.end_date?.slice(0, 10) ?? null;
          const termEnd = removedEnd && (!rawEnd || removedEnd < rawEnd) ? removedEnd : rawEnd;
          if (termEnd !== null && termEnd < termStart) return false;

          return (
            periodsOverlap(start, end, termStart, termEnd) &&
            studyScopeKey(detailsOfTerm(term)) === key
          );
        });

      if (existingMatch) {
        duplicates.add(changeKey(current));
      }

      for (let j = i + 1; j < additions.length; j++) {
        const other = additions[j]!;
        if (other.userId !== current.userId) continue;
        const otherStart = other.startDate ?? state.sharedDates.startDate;
        const otherEnd = other.endDate ?? null;
        if (
          periodsOverlap(start, end, otherStart, otherEnd) &&
          studyScopeKey(other.details) === key
        ) {
          duplicates.add(changeKey(current));
          duplicates.add(changeKey(other));
        }
      }
    }

    return duplicates;
  });
  const holderIds = computed(() => new Set(currentUsers.value.map((user) => user.id)));
  const hasHolderChange = (userId: string) =>
    state.userChanges.some(
      (change) => change.userId === userId || change.replacesUserIds?.includes(userId),
    );
  const canContinue = (userId: string) =>
    !holderFacts.value.get(userId)?.readOnly &&
    !state.userChanges.some(
      (change) =>
        (change.userId === userId && (change.action === 'remove' || change.nextTerm)) ||
        change.replacesUserIds?.includes(userId),
    );
  const canBookNextTerm = (userId: string) =>
    !hasHolderChange(userId) && plannedEnd(userId) !== null;

  const quotaProjection = computed(() => {
    const today = todayIso();
    const removals = new Map(
      state.userChanges
        .filter((change) => change.action === 'remove')
        .map((change) => [change.userId, change.endDate ?? addDaysIso(today, -1)]),
    );
    const remaining = (quota.value?.seats ?? []).flatMap((seat) => {
      const lastDay = seat.ex_officio ? undefined : removals.get(seat.user_id);
      if (!lastDay) return [seat];
      if (lastDay < seat.start_date) return [];
      return [
        { ...seat, end_date: seat.end_date && seat.end_date < lastDay ? seat.end_date : lastDay },
      ];
    });
    const additions = state.userChanges
      .filter((change) => change.action === 'add' && !change.continues)
      .map((change) => ({
        user_id: change.userId,
        start_date: change.startDate ?? state.sharedDates.startDate,
        end_date: change.endDate ?? null,
        ex_officio: false,
      }));
    const seats = [...remaining, ...additions];

    const { startDate, endDate } = state.sharedDates;
    const sharedCoversFuture = endDate === null || (endDate >= today && endDate >= startDate);
    return {
      seats,
      sharedPeak: sharedCoversFuture
        ? peakSeats(seats, [{ start_date: startDate, end_date: endDate }], today)
        : null,
      addedPeak: peakSeats(seats, additions, today),
    };
  });
  const quotaReached = computed(() => {
    const peak = quotaProjection.value.sharedPeak;
    return quota.value?.limit != null && peak !== null && peak >= quota.value.limit;
  });
  /** The first later start for which the quota has room, if the terms now on file ever leave any. */
  const seatFreeFrom = computed(() => {
    const limit = quota.value?.limit;
    if (limit == null || !quotaReached.value) return null;
    const { startDate, endDate, endDateEdited } = state.sharedDates;
    const { seats } = quotaProjection.value;
    const starts = seats
      .flatMap((seat) =>
        seat.end_date && seat.end_date >= startDate ? [addDaysIso(seat.end_date, 1)] : [],
      )
      .sort();
    return (
      starts.find((start) => {
        const end = endDateEdited ? endDate : (suggestedEndDate(start) ?? null);
        return (
          (end === null || end >= start) &&
          peakSeats(seats, [{ start_date: start, end_date: end }], todayIso()) < limit
        );
      }) ?? null
    );
  });
  const quotaExceeded = computed(
    () => quota.value?.limit != null && quotaProjection.value.addedPeak > quota.value.limit,
  );

  const suggestedEndDate = (startDate?: string) =>
    startDate
      ? cadences.value.find(
          (cadence) => cadence.start_date <= startDate && startDate <= cadence.end_date,
        )?.end_date
      : undefined;

  const setCadences = (dates: DutyCadenceDates[]) => {
    cadences.value = [...dates].sort((a, b) => a.start_date.localeCompare(b.start_date));
    if (!state.sharedDates.endDateEdited) {
      state.sharedDates.endDate = suggestedEndDate(state.sharedDates.startDate) ?? null;
    }
    for (const change of state.userChanges) {
      if (change.action === 'add' && !change.continues && !change.endDateEdited) {
        change.endDate = additionEndDate(change);
      }
    }
    validateUsers();
  };

  const defaultEndDate = (startDate?: string) =>
    state.sharedDates.endDateEdited ? state.sharedDates.endDate : suggestedEndDate(startDate);

  const additionEndDate = (change: Pick<UserChange, 'nextTerm' | 'startDate'>) =>
    change.nextTerm ? suggestedEndDate(change.startDate) : defaultEndDate(change.startDate);

  const nextTermStart = (userId: string) => {
    const shared = state.sharedDates.startDate;
    const end = plannedEnd(userId);
    return end && shared <= end ? addDaysIso(end, 1) : shared;
  };

  const setSharedDates = (dates: { startDate?: string; endDate?: string | null }) => {
    const shared = state.sharedDates;
    if (dates.startDate) {
      shared.startDate = dates.startDate;
      shared.startDateEdited = true;
      if (!shared.endDateEdited) {
        shared.endDate = suggestedEndDate(shared.startDate) ?? null;
      }
    }
    if (dates.endDate !== undefined) {
      shared.endDate = dates.endDate;
      shared.endDateEdited = true;
    }
    for (const change of state.userChanges) {
      if (change.action !== 'add') continue;
      if (!change.continues && !change.startDateEdited) {
        change.startDate = change.nextTerm ? nextTermStart(change.userId) : shared.startDate;
      }
      if (!change.continues && !change.endDateEdited) change.endDate = additionEndDate(change);
      syncHandover(change);
    }
    validateUsers();
  };

  // Computed properties
  const totalSteps = computed(() => 4);

  const currentStepValid = computed(() => {
    switch (state.currentStep) {
      case 1:
        return state.validation.institution;
      case 2:
        return state.validation.duty;
      case 3:
        return state.validation.users;
      case 4:
        return true; // Review step
      default:
        return false;
    }
  });

  const canProceedToNext = computed(() => {
    return (
      currentStepValid.value &&
      !state.loading.submission &&
      (state.currentStep < 3 || (!quotaExceeded.value && hasChanges.value))
    );
  });

  const canGoToPrevious = computed(() => {
    return state.currentStep > 1 && !state.loading.submission;
  });

  const currentUserCount = computed(() => {
    return currentUsers.value.length;
  });

  const projectedUserCount = computed(() => {
    const people = new Set(holderIds.value);
    for (const change of state.userChanges) {
      if (change.action === 'add') people.add(change.userId);
      else if (
        !holderRows.value.some(
          (row) =>
            row.id === change.userId &&
            Boolean((row as { pivot?: HolderPivot }).pivot?.via_dutiable_id),
        )
      )
        people.delete(change.userId);
    }
    return people.size;
  });

  const hasChanges = computed(
    () => state.userChanges.length > 0 || state.newUsersToCreate.length > 0,
  );

  // Track if lazy data has been loaded
  const lazyDataLoaded = ref({
    dutyTypes: false,
  });

  // Load duty types for duty creation modal
  const loadDutyTypes = () => {
    if (!lazyDataLoaded.value.dutyTypes) {
      router.reload({
        only: ['dutyTypes'],
        onSuccess: () => {
          lazyDataLoaded.value.dutyTypes = true;
        },
      });
    }
  };

  /** Shows an earlier step as it is, without the checks that guard moving forward. */
  const showStep = (step: number) => {
    state.currentStep = step;
  };

  // Step management
  const goToStep = (step: number) => {
    if (step < 1 || step > totalSteps.value) return;
    if (step > state.maxCompletedStep + 1) return;
    if (step === 4 && (!hasChanges.value || quotaExceeded.value || !validateUsers())) return;

    state.currentStep = step;
    clearStepErrors(step);
  };

  const nextStep = () => {
    if (!canProceedToNext.value) return;

    if (state.currentStep > state.maxCompletedStep) {
      state.maxCompletedStep = state.currentStep;
    }

    if (state.currentStep < totalSteps.value) {
      state.currentStep++;
    } else if (options.submit) {
      options.submit();
    } else {
      submitChanges();
    }
  };

  const previousStep = () => {
    if (canGoToPrevious.value) {
      state.currentStep--;
    }
  };

  // Validation methods
  const validateInstitution = (institutionId: string): boolean => {
    clearStepErrors(1);

    if (!institutionId) {
      setStepError(1, 'institution_id', [$t('Institucija yra privaloma')]);
      state.validation.institution = false;
      return false;
    }

    state.validation.institution = true;
    return true;
  };

  const validateDuty = (dutyId: string): boolean => {
    clearStepErrors(2);

    if (!dutyId) {
      setStepError(2, 'duty_id', [$t('Pareigybė yra privaloma')]);
      state.validation.duty = false;
      return false;
    }

    state.validation.duty = true;
    return true;
  };

  const validateUsers = (): boolean => {
    clearStepErrors(3);

    // Check that all additions have start dates
    const missingStartDates = state.userChanges.filter(
      (c) => c.action === 'add' && !c.continues && !c.startDate,
    );

    if (missingStartDates.length > 0) {
      setStepError(3, 'start_date', [$t('Visi nauji nariai turi turėti pradžios datą')]);
      state.validation.users = false;
      return false;
    }

    // Check that all removals have end dates
    const missingEndDates = state.userChanges.filter((c) => c.action === 'remove' && !c.endDate);

    if (missingEndDates.length > 0) {
      setStepError(3, 'end_date', [$t('Visi šalinami nariai turi turėti pabaigos datą')]);
      state.validation.users = false;
      return false;
    }

    // Check that end_date is not before start_date for additions
    const invalidAdditionDates = state.userChanges
      .filter((c) => c.action === 'add' && c.startDate && c.endDate)
      .filter((c) => new Date(c.endDate!) < new Date(c.startDate!));

    if (invalidAdditionDates.length > 0) {
      setStepError(3, 'date_range', [$t('Pabaigos data negali būti ankstesnė nei pradžios data')]);
      state.validation.users = false;
      return false;
    }

    // Check new users have required fields
    const invalidNewUsers = state.newUsersToCreate.filter((u) => !u.name);
    if (invalidNewUsers.length > 0) {
      setStepError(3, 'new_users', [$t('Naujas narys turi turėti vardą')]);
      state.validation.users = false;
      return false;
    }

    if (duplicateScopeIds.value.size > 0) {
      setStepError(3, 'duplicate_scope', [$t('dutiables.assign.duplicate_scope')]);
      state.validation.users = false;
      return false;
    }

    state.validation.users = true;
    return true;
  };

  // Error management
  const clearStepErrors = (step: number) => {
    const stepKeys: Record<number, string[]> = {
      1: ['institution_id'],
      2: ['duty_id'],
      3: ['start_date', 'end_date', 'date_range', 'new_users', 'users', 'duplicate_scope'],
      4: [],
    };

    const keysToReset = stepKeys[step] || [];
    keysToReset.forEach((key) => {
      delete state.errors[key];
    });
  };

  const setStepError = (step: number, field: string, errors: string[]) => {
    state.errors[field] = errors;
  };

  const clearAllErrors = () => {
    state.errors = {};
  };

  const clearChanges = () => {
    state.userChanges = [];
    state.newUsersToCreate = [];
    state.sharedDates = sharedDefaults();
  };

  // Data update methods
  const setInstitution = (institution: App.Entities.Institution) => {
    // Reset duty and users if institution changes
    if (state.institution?.id !== institution.id) {
      cadences.value = [];
      state.duty = undefined;
      clearChanges();
      state.validation.duty = false;
      state.validation.users = false;
      state.maxCompletedStep = 0;
    }

    state.institution = institution;

    if (validateInstitution(institution.id)) {
      if (state.maxCompletedStep < 1) {
        state.maxCompletedStep = 1;
      }
    }
  };

  const clearDuty = () => {
    state.duty = undefined;
    clearChanges();
    state.validation.duty = false;
    state.validation.users = false;
    state.maxCompletedStep = Math.min(state.maxCompletedStep, 1);
  };

  const setDuty = (duty: App.Entities.Duty | DeepReadonly<App.Entities.Duty>) => {
    // Reset users if duty changes
    if (state.duty?.id !== duty.id) {
      cadences.value = [];
      clearChanges();
      state.validation.users = false;
      state.maxCompletedStep = Math.min(state.maxCompletedStep, 1);
    }

    // Callers pass duties read from the readonly `state`; store the raw object, not the proxy.
    state.duty = toRaw(duty) as App.Entities.Duty;

    if (validateDuty(duty.id)) {
      if (state.maxCompletedStep < 2) {
        state.maxCompletedStep = 2;
      }
    }
  };

  // User change methods
  const addUserToAdd = (
    user: App.Entities.User,
    options: {
      startDate?: string;
      endDate?: string | null;
      details?: StudyDetails;
      replacesUserIds?: string[];
      isNewUser?: boolean;
      photo?: ImageData | null;
    } = {},
  ) => {
    // A successor takes the seat being freed, so a full quota does not stop a handover.
    if (quotaReached.value && !options.replacesUserIds?.length) return;

    const isHandover = Boolean(options.replacesUserIds?.length);
    const concurrentMode = allowsConcurrentTerms.value && !isHandover;
    const nextTerm = !concurrentMode && holderIds.value.has(user.id) && !isHandover;
    if (nextTerm && !canBookNextTerm(user.id)) return;

    const startDate =
      options.startDate || (nextTerm ? nextTermStart(user.id) : state.sharedDates.startDate);
    const { details, replacesUserIds, isNewUser, photo } = options;
    const alreadyPresent =
      holderIds.value.has(user.id) ||
      state.userChanges.some((change) => change.userId === user.id && change.action === 'add');
    const dates = {
      startDate,
      startDateEdited: Boolean(options.startDate),
      endDate:
        options.endDate === undefined ? additionEndDate({ startDate, nextTerm }) : options.endDate,
      nextTerm,
      concurrent: concurrentMode && alreadyPresent,
      endDateEdited: options.endDate !== undefined,
      details,
      replacesUserIds,
      standsAlone: !isHandover,
      isNewUser,
      photo,
    };
    const existing = concurrentMode
      ? undefined
      : state.userChanges.find((change) => change.userId === user.id);
    if (existing) {
      Object.assign(existing, { action: 'add', ...dates });
    } else {
      const hasSameId = state.userChanges.some((change) => changeKey(change) === user.id);
      state.userChanges.push({
        id: hasSameId ? `${user.id}#${++changeSeq}` : user.id,
        userId: user.id,
        userName: user.name,
        userEmail: user.email,
        userPhoto: user.profile_photo_path,
        action: 'add',
        ...dates,
      });
    }

    validateUsers();
  };

  /** The day a holder's own terms already run out; null while one is open-ended. */
  const plannedEnd = (userId: string): string | null => {
    const ends = holderRows.value
      .filter((row) => row.id === userId)
      .map((row) => (row as { pivot?: HolderPivot & { end_date?: string | null } }).pivot)
      .filter(isManageable)
      .map((pivot) => pivot?.end_date?.slice(0, 10) ?? null);

    return ends.length && ends.every((end) => end !== null) ? ends.sort().at(-1)! : null;
  };

  /** Ending never prolongs a term, so a later day falls back to the planned one. */
  const cappedEnd = (userId: string, endDate: string) => {
    const planned = plannedEnd(userId);

    return planned && planned < endDate ? planned : endDate;
  };

  /** The last day of a holder whose successor starts on `startDate`; undefined when their term already ends by then. */
  const handoverEndDate = (userId: string, startDate: string): string | undefined => {
    const lastDay = addDaysIso(startDate, -1);
    const planned = plannedEnd(userId);

    return planned && planned <= lastDay ? undefined : lastDay;
  };

  /** Keeps the outgoing holder's last day next to the successor's first, until it is changed by hand. */
  function syncHandover(addition: UserChange) {
    const startDate = addition.continues ? state.sharedDates.startDate : addition.startDate;
    if (startDate)
      addition.replacesUserIds?.forEach((outgoingId) => syncOutgoing(outgoingId, startDate));
  }

  function syncOutgoing(outgoingId: string, startDate: string) {
    const endDate = handoverEndDate(outgoingId, startDate);
    const index = state.userChanges.findIndex((change) => change.userId === outgoingId);
    const removal = state.userChanges[index];

    if (removal && (removal.action !== 'remove' || !removal.fromHandover || removal.endDateEdited))
      return;
    if (!endDate) {
      if (removal) state.userChanges.splice(index, 1);
      return;
    }
    if (removal) {
      removal.endDate = endDate;
      return;
    }

    const outgoing = currentUsers.value.find((user) => user.id === outgoingId);
    if (outgoing) {
      state.userChanges.push({
        userId: outgoing.id,
        userName: outgoing.name,
        userEmail: outgoing.email,
        userPhoto: outgoing.profile_photo_path,
        action: 'remove',
        endDate,
        fromHandover: true,
      });
    }
  }

  const termDetails = (userId: string): StudyDetails => detailsOfTerm(holderTerm(userId));

  /** What the outgoing holders leave together, which is what their one successor starts with. */
  const combinedDetails = (parts: StudyDetails[]): StudyDetails => {
    const known = currentUsers.value.flatMap((user) => holderTerm(user.id)?.study_programs ?? []);
    const programsOf = (ids: string[]) => known.filter((program) => ids.includes(program.id));
    const joined = (locale: keyof TermNote) =>
      [...new Set(parts.map((part) => part.note[locale].trim()).filter(Boolean))]
        .join(', ')
        .slice(0, NOTE_LENGTH);
    const studyProgramIds = [...new Set(parts.flatMap((part) => part.studyProgramIds))];
    const spoken = parts.flatMap(
      (part) => part.languages ?? inheritedLanguages(programsOf(part.studyProgramIds)),
    );
    const languages = MENTORING_LANGUAGES.filter((language) => spoken.includes(language));
    const followsProgrammes =
      parts.every((part) => !part.languages) ||
      languagesToChoice(languages) ===
        languagesToChoice(inheritedLanguages(programsOf(studyProgramIds)));

    return {
      studyProgramIds,
      studyDegrees: [...new Set(parts.flatMap((part) => part.studyDegrees))],
      languages: followsProgrammes ? null : languages,
      note: { lt: joined('lt'), en: joined('en') },
    };
  };

  /** The added person to bring into view, e.g. when they are picked a second time. */
  const openedPerson = ref<{ userId: string } | null>(null);
  const openPerson = (userId: string) => {
    openedPerson.value = { userId };
  };

  /** Whose terms the person's own is made of: their running one, if any, and those they take over. */
  const sourcesOf = (change: Pick<UserChange, 'userId' | 'replacesUserIds' | 'continues'>) => [
    ...(change.continues ? [change.userId] : []),
    ...(change.replacesUserIds ?? []),
  ];

  /** Programmes and levels that come with the handover; the successor may only add to them. */
  const takenOver = (change: Pick<UserChange, 'userId' | 'replacesUserIds' | 'continues'>) => {
    const details = sourcesOf(change).map(termDetails);

    return {
      programIds: [...new Set(details.flatMap((part) => part.studyProgramIds))],
      degrees: [...new Set(details.flatMap((part) => part.studyDegrees))],
    };
  };

  const handOver = (
    outgoingId: string,
    successor: App.Entities.User,
    options: { isNewUser?: boolean; photo?: ImageData | null } = {},
  ) => {
    const known = state.userChanges.find(
      (change) => change.userId === successor.id && change.action === 'add',
    );
    if (known?.nextTerm) return;
    if (known) {
      const isFirst = !known.replacesUserIds?.length && !known.details;
      known.details = isFirst
        ? termDetails(outgoingId)
        : combinedDetails([known.details ?? emptyStudyDetails(), termDetails(outgoingId)]);
      known.replacesUserIds = [...(known.replacesUserIds ?? []), outgoingId];
      syncHandover(known);
    } else if (holderIds.value.has(successor.id)) {
      const addition: UserChange = {
        userId: successor.id,
        userName: successor.name,
        userEmail: successor.email,
        userPhoto: successor.profile_photo_path,
        action: 'add',
        continues: true,
        details: combinedDetails([termDetails(successor.id), termDetails(outgoingId)]),
        replacesUserIds: [outgoingId],
      };
      state.userChanges.push(addition);
      syncHandover(addition);
    } else {
      addUserToAdd(successor, {
        ...options,
        details: termDetails(outgoingId),
        replacesUserIds: [outgoingId],
      });
      const addition = state.userChanges.find((change) => change.userId === successor.id);
      if (addition) syncHandover(addition);
    }
    validateUsers();
  };

  /** Keeps one outgoing holder after all; their successor stays while they replace someone else. */
  const undoHandover = (outgoingId: string) => {
    const addition = state.userChanges.find((change) =>
      change.replacesUserIds?.includes(outgoingId),
    );
    if (!addition) return;

    const remaining = addition.replacesUserIds!.filter((id) => id !== outgoingId);
    if (!remaining.length && !addition.standsAlone) {
      removeUserChange(addition.userId);
      return;
    }

    const before = combinedDetails(sourcesOf(addition).map(termDetails));
    const kept = takenOver({ ...addition, replacesUserIds: remaining });
    const gone = takenOver({ userId: addition.userId, replacesUserIds: [outgoingId] });
    addition.replacesUserIds = remaining;
    if (addition.details) {
      const rest = combinedDetails(sourcesOf(addition).map(termDetails));
      const { details } = addition;
      details.studyProgramIds = details.studyProgramIds.filter(
        (id) => kept.programIds.includes(id) || !gone.programIds.includes(id),
      );
      details.studyDegrees = details.studyDegrees.filter(
        (degree) => kept.degrees.includes(degree) || !gone.degrees.includes(degree),
      );
      if (details.note.lt === before.note.lt && details.note.en === before.note.en)
        details.note = rest.note;
      if (languagesToChoice(details.languages) === languagesToChoice(before.languages))
        details.languages = rest.languages;
    }
    state.userChanges = state.userChanges.filter(
      (change) => !(change.fromHandover && change.userId === outgoingId),
    );
    validateUsers();
  };

  const addUserToRemove = (
    user: Pick<App.Entities.User, 'id' | 'name' | 'email' | 'profile_photo_path'>,
    endDate?: string,
  ) => {
    // Check if already in changes
    const existingIndex = state.userChanges.findIndex((c) => c.userId === user.id);
    if (existingIndex !== -1) {
      const existing = state.userChanges[existingIndex]!;
      existing.action = 'remove';
      existing.endDate = cappedEnd(user.id, endDate || todayIso());
      delete existing.details;
    } else {
      state.userChanges.push({
        userId: user.id,
        userName: user.name,
        userEmail: user.email,
        userPhoto: user.profile_photo_path,
        action: 'remove',
        endDate: cappedEnd(user.id, endDate || todayIso()),
        isNewUser: false,
      });
    }

    validateUsers();
  };

  const removeUserChange = (idOrUserId: string) => {
    const index = findChangeIndex(idOrUserId);
    if (index !== -1) {
      const [removed] = state.userChanges.splice(index, 1);
      if (removed?.replacesUserIds?.length) {
        state.userChanges = state.userChanges.filter(
          (change) => !(change.fromHandover && removed.replacesUserIds!.includes(change.userId)),
        );
      }
      if (removed) {
        for (const change of state.userChanges) {
          // Keeping the outgoing holder after all leaves the successor as an ordinary addition.
          if (change.replacesUserIds)
            change.replacesUserIds = change.replacesUserIds.filter((id) => id !== removed.userId);
        }
        if (!state.userChanges.some((change) => change.userId === removed.userId)) {
          state.newUsersToCreate = state.newUsersToCreate.filter(
            (user) => user.temp_id !== removed.userId,
          );
        }
      }
    }
    validateUsers();
  };

  const updateUserChange = (idOrUserId: string, updates: Partial<UserChange>) => {
    const index = findChangeIndex(idOrUserId);
    if (index !== -1) {
      const existing = state.userChanges[index]!;
      if ('endDate' in updates && (updates.endDate ?? null) !== (existing.endDate ?? null)) {
        existing.endDateEdited = true;
      }
      if (
        existing.action === 'add' &&
        'startDate' in updates &&
        updates.startDate !== existing.startDate
      ) {
        existing.startDateEdited = true;
      }
      Object.assign(existing, updates);
      if (existing.action === 'remove' && existing.endDate)
        existing.endDate = cappedEnd(existing.userId, existing.endDate);
      if (existing.action === 'add' && 'startDate' in updates) {
        if (!existing.endDateEdited) existing.endDate = additionEndDate(existing);
        syncHandover(existing);
      }
    }
    validateUsers();
  };

  const addNewUserToCreate = (userData: NewUserData) => {
    state.newUsersToCreate.push(userData);
  };

  // Submission
  const submitChanges = (acknowledgeAccessChange = false) => {
    if (!state.duty || !hasChanges.value || quotaExceeded.value || !validateUsers()) return;

    state.loading.submission = true;
    clearAllErrors();

    const usedTerms = new Map(
      state.userChanges
        .filter((change) => change.action === 'add')
        .flatMap(sourcesOf)
        .map((userId) => [userId, holderTerm(userId)] as const)
        .filter((entry): entry is [string, HolderTerm] => isManageable(entry[1])),
    );
    const noteOrNull = (note: TermNote) => (note.lt.trim() || note.en.trim() ? { ...note } : null);
    const payload = {
      ...(quota.value && { tenant_id: quota.value.tenant_id }),
      ...(options.returnTo?.() && { return_to: options.returnTo() }),
      ...(acknowledgeAccessChange && { acknowledge_access_change: true }),
      user_changes: state.userChanges.map((change) => ({
        user_id: change.userId,
        action: change.action,
        ...(change.continues && { term_id: usedTerms.get(change.userId)?.id }),
        ...(change.action === 'add' &&
          !change.continues && { start_date: change.startDate ?? state.sharedDates.startDate }),
        ...(!change.continues && { end_date: change.endDate }),
        ...(change.details &&
          change.action !== 'remove' && {
            study_program_ids: [...change.details.studyProgramIds],
            study_degrees: [...change.details.studyDegrees],
            languages: change.details.languages && [...change.details.languages],
            study_program_note: noteOrNull(change.details.note),
          }),
        ...(change.action === 'add' &&
          !change.isNewUser &&
          change.photo && { photo_media: { ...change.photo } }),
      })),
      // What each handover was built from, so the server can refuse if someone has edited it since.
      expected_terms: [...usedTerms].map(([userId, term]) => {
        const { studyProgramIds, studyDegrees, languages, note } = termDetails(userId);

        return {
          id: term.id,
          user_id: userId,
          study_program_ids: studyProgramIds,
          study_degrees: studyDegrees,
          languages,
          study_program_note: note,
        };
      }),
      new_users: state.newUsersToCreate.map(({ name, email, phone, temp_id }) => ({
        name,
        email: email || null,
        phone: phone || null,
        temp_id,
        profile_photo_media:
          state.userChanges.find((change) => change.userId === temp_id)?.photo ?? null,
      })),
    };

    // The same page follows a save in the kuratorius flow, so a save must start it afresh and a refusal must not.
    const flashOf = (page: Page) =>
      (page.props.flash ?? {}) as { access_change_warning?: unknown; error?: unknown };
    const wasSaved = (page: Page) =>
      Object.keys(page.props.errors ?? {}).length === 0 &&
      !flashOf(page).access_change_warning &&
      !flashOf(page).error;

    router.post(route('duties.batchUpdateUsers', state.duty.id), payload as never, {
      preserveScroll: true,
      preserveState: (page) => {
        const saved = wasSaved(page);
        if (saved) options.onSaved?.();
        return !saved;
      },
      onError: (errors) => {
        const errorRecord: Record<string, string[]> = {};
        Object.entries(errors).forEach(([key, value]) => {
          errorRecord[key] = Array.isArray(value) ? value : [value as string];
        });
        state.errors = errorRecord;
        options.onError?.(errors);
      },
      onFinish: () => {
        state.loading.submission = false;
      },
    });
  };

  return {
    state: readonly(state) as DeepReadonly<DutyUserWizardState>,
    /** The writable state, for keeping it across a remount. */
    draftState: state,

    // Computed
    totalSteps,
    canProceedToNext,
    allowsConcurrentTerms,
    duplicateScopeIds,
    currentUsers,
    holderFacts,
    quota,
    quotaReached,
    quotaExceeded,
    currentUserCount,
    projectedUserCount,
    hasChanges,

    // Step navigation
    goToStep,
    showStep,
    nextStep,
    previousStep,

    // Data setters
    setInstitution,
    setDuty,

    // Lazy loading
    loadDutyTypes,

    // User changes
    addUserToAdd,
    addUserToRemove,
    removeUserChange,
    updateUserChange,
    holderTerm,
    holderTerms,
    detailsOfTerm,
    termDetails,
    handOver,
    undoHandover,
    canContinue,
    canBookNextTerm,
    seatFreeFrom,
    hasHolderChange,
    openedPerson,
    openPerson,
    takenOver,
    setSharedDates,
    clearChanges,
    clearDuty,
    addNewUserToCreate,

    setCadences,

    // Actions
    submitChanges,
  };
}
