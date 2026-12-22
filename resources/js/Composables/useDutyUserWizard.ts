import { ref, reactive, computed, readonly, toRaw, type DeepReadonly } from 'vue';
import { router } from '@inertiajs/vue3';
import type { Errors, Page } from '@inertiajs/core';
import { trans as $t } from 'laravel-vue-i18n';

import { formatDate, todayIso } from '@/Utils/dateTime';

export interface UserChange {
  userId: string;
  userName: string;
  userEmail: string;
  userPhoto?: string | null;
  action: 'add' | 'remove';
  startDate?: string;
  endDate?: string | null;
  endDateEdited?: boolean;
  studyProgramIds?: readonly string[];
  studyProgramNames?: readonly string[];
  isNewUser?: boolean;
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

  // Loading and errors
  loading: {
    submission: boolean;
    institutions: boolean;
    duties: boolean;
    /** Lazily-loaded data for step 3. Members are searched on demand, not preloaded. */
    stepData: boolean;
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
  preSelectedInstitution?: App.Entities.Institution;
  preSelectedDuty?: App.Entities.Duty;
  onSuccess?: (result: Page) => void;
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
  occupied_user_ids: string[];
  ex_officio_user_ids: string[];
}

/**
 * Format date for display in localized format
 */
export function formatDateForDisplay(dateString: string): string {
  return formatDate(dateString, { format: 'full' });
}

/** A holder as the wizard shows them: one per person, however many term rows they have. */
export interface DutyHolderFacts {
  /** Earliest start of a term that has not ended; later than today for an upcoming holder. */
  startDate: string | null;
  /** Every row is an ex officio seat; it follows its root duty and has no manual term to end. */
  exOfficioOnly: boolean;
}

interface HolderPivot { start_date?: string | null; via_dutiable_id?: string | null; tenant_id?: number | string | null }

export function useDutyUserWizard(options: UseDutyUserWizardOptions = {}) {
  const state = reactive<DutyUserWizardState>({
    currentStep: options.preSelectedDuty ? 3 : options.preSelectedInstitution ? 2 : 1,
    maxCompletedStep: options.preSelectedDuty ? 2 : options.preSelectedInstitution ? 1 : 0,

    institution: options.preSelectedInstitution,
    duty: options.preSelectedDuty,

    userChanges: [],
    newUsersToCreate: [],

    loading: {
      submission: false,
      institutions: false,
      duties: false,
      stepData: false,
    },
    errors: {},
    validation: {
      institution: !!options.preSelectedInstitution,
      duty: !!options.preSelectedDuty,
      users: false,
      canProceed: false,
    },
  });

  const cadences = ref<DutyCadenceDates[]>([]);
  const quota = computed(() => options.assignmentQuotas?.find(item => item.duty_id === state.duty?.id));
  const holderRows = computed(() => (state.duty?.current_or_upcoming_users ?? []).filter(user =>
    !quota.value || Number((user as { pivot?: HolderPivot }).pivot?.tenant_id) === quota.value.tenant_id));
  const holderFacts = computed(() => {
    const facts = new Map<string, DutyHolderFacts>();
    for (const row of holderRows.value) {
      const { pivot } = row as { pivot?: HolderPivot };
      const start = pivot?.start_date?.slice(0, 10) ?? null;
      const known = facts.get(row.id);
      facts.set(row.id, {
        startDate: known?.startDate && (!start || known.startDate < start) ? known.startDate : start,
        exOfficioOnly: (known?.exOfficioOnly ?? true) && Boolean(pivot?.via_dutiable_id),
      });
    }

    return facts;
  });
  const currentUsers = computed(() => holderRows.value.filter((row, index, rows) => rows.findIndex(other => other.id === row.id) === index));
  const quotaProjection = computed(() => {
    const seats = new Set(quota.value?.occupied_user_ids ?? []);
    const exOfficio = new Set(quota.value?.ex_officio_user_ids ?? []);
    const today = todayIso();
    for (const change of state.userChanges) {
      const startDate = holderFacts.value.get(change.userId)?.startDate;
      // Ended before today, or withdrawn before an upcoming term starts.
      const freesSeat = change.endDate && (change.endDate < today || (startDate && change.endDate < startDate));
      if (change.action === 'remove' && freesSeat && !exOfficio.has(change.userId)) {
        seats.delete(change.userId);
      }
    }

    const remaining = seats.size;
    for (const change of state.userChanges) {
      if (change.action === 'add' && (!change.endDate || change.endDate >= today)) {
        seats.add(change.userId);
      }
    }

    return { occupied: seats.size, addedSeat: seats.size > remaining };
  });
  const quotaReached = computed(() => quota.value?.limit != null && quotaProjection.value.occupied >= quota.value.limit);
  const quotaExceeded = computed(() => quota.value?.limit != null && quotaProjection.value.addedSeat && quotaProjection.value.occupied > quota.value.limit);

  const suggestedEndDate = (startDate?: string) =>
    startDate ? cadences.value.find(cadence => cadence.start_date <= startDate && startDate <= cadence.end_date)?.end_date : undefined;

  const setCadences = (dates: DutyCadenceDates[]) => {
    cadences.value = [...dates].sort((a, b) => a.start_date.localeCompare(b.start_date));
    for (const change of state.userChanges) {
      if (change.action === 'add' && !change.endDateEdited) {
        change.endDate = suggestedEndDate(change.startDate);
      }
    }
    validateUsers();
  };

  // Computed properties
  const totalSteps = computed(() => 4);

  const currentStepValid = computed(() => {
    switch (state.currentStep) {
      case 1: return state.validation.institution;
      case 2: return state.validation.duty;
      case 3: return state.validation.users;
      case 4: return true; // Review step
      default: return false;
    }
  });

  const canProceedToNext = computed(() => {
    return currentStepValid.value && !state.loading.submission
      && (state.currentStep < 3 || (!quotaExceeded.value && hasChanges.value));
  });

  const canGoToPrevious = computed(() => {
    return state.currentStep > 1 && !state.loading.submission;
  });

  const currentUserCount = computed(() => {
    return currentUsers.value.length;
  });

  const projectedUserCount = computed(() => {
    const additions = state.userChanges.filter(c => c.action === 'add').length;
    const removals = state.userChanges.filter(c => c.action === 'remove').length;
    return currentUserCount.value + additions - removals;
  });

  const hasChanges = computed(() => state.userChanges.length > 0 || state.newUsersToCreate.length > 0);

  // Track if lazy data has been loaded
  const lazyDataLoaded = ref({
    step3: false, // studyPrograms
    dutyTypes: false,
  });

  // Load lazy data for specific steps
  const loadLazyDataForStep = (step: number) => {
    if (step === 3 && !lazyDataLoaded.value.step3) {
      state.loading.stepData = true;
      router.reload({
        only: ['studyPrograms'],
        onSuccess: () => {
          lazyDataLoaded.value.step3 = true;
          state.loading.stepData = false;
        },
        onError: () => {
          state.loading.stepData = false;
        },
      });
    }
  };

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

  // Step management
  const goToStep = (step: number) => {
    if (step < 1 || step > totalSteps.value) return;
    if (step > state.maxCompletedStep + 1) return;
    if (step === 4 && (!hasChanges.value || quotaExceeded.value || !validateUsers())) return;

    state.currentStep = step;
    clearStepErrors(step);
    loadLazyDataForStep(step);
  };

  const nextStep = () => {
    if (!canProceedToNext.value) return;

    if (state.currentStep > state.maxCompletedStep) {
      state.maxCompletedStep = state.currentStep;
    }

    if (state.currentStep < totalSteps.value) {
      const newStep = state.currentStep + 1;
      state.currentStep = newStep;
      loadLazyDataForStep(newStep);
    }
    else {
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
    const missingStartDates = state.userChanges
      .filter(c => c.action === 'add' && !c.startDate);

    if (missingStartDates.length > 0) {
      setStepError(3, 'start_date', [$t('Visi nauji nariai turi turėti pradžios datą')]);
      state.validation.users = false;
      return false;
    }

    // Check that all removals have end dates
    const missingEndDates = state.userChanges
      .filter(c => c.action === 'remove' && !c.endDate);

    if (missingEndDates.length > 0) {
      setStepError(3, 'end_date', [$t('Visi šalinami nariai turi turėti pabaigos datą')]);
      state.validation.users = false;
      return false;
    }

    // Check that end_date is not before start_date for additions
    const invalidAdditionDates = state.userChanges
      .filter(c => c.action === 'add' && c.startDate && c.endDate)
      .filter(c => new Date(c.endDate!) < new Date(c.startDate!));

    if (invalidAdditionDates.length > 0) {
      setStepError(3, 'date_range', [$t('Pabaigos data negali būti ankstesnė nei pradžios data')]);
      state.validation.users = false;
      return false;
    }

    // Check new users have required fields
    const invalidNewUsers = state.newUsersToCreate.filter(u => !u.name);
    if (invalidNewUsers.length > 0) {
      setStepError(3, 'new_users', [$t('Naujas narys turi turėti vardą')]);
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
      3: ['start_date', 'end_date', 'date_range', 'new_users', 'users'],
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

  // Data update methods
  const setInstitution = (institution: App.Entities.Institution) => {
    // Reset duty and users if institution changes
    if (state.institution?.id !== institution.id) {
      cadences.value = [];
      state.duty = undefined;
      state.userChanges = [];
      state.newUsersToCreate = [];
      state.validation.duty = false;
      state.validation.users = false;
    }

    state.institution = institution;

    if (validateInstitution(institution.id)) {
      if (state.maxCompletedStep < 1) {
        state.maxCompletedStep = 1;
      }
    }
  };

  const setDuty = (duty: App.Entities.Duty | DeepReadonly<App.Entities.Duty>) => {
    // Reset users if duty changes
    if (state.duty?.id !== duty.id) {
      cadences.value = [];
      state.userChanges = [];
      state.newUsersToCreate = [];
      state.validation.users = false;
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
  const addUserToAdd = (user: App.Entities.User, options: { startDate?: string; endDate?: string | null; studyProgramIds?: string[] } = {}) => {
    if (quotaReached.value) return;

    const startDate = options.startDate || todayIso();
    const dates = {
      startDate,
      endDate: options.endDate === undefined ? suggestedEndDate(startDate) : options.endDate,
      endDateEdited: options.endDate !== undefined,
      studyProgramIds: options.studyProgramIds,
    };
    const existing = state.userChanges.find(change => change.userId === user.id);
    if (existing) {
      Object.assign(existing, { action: 'add', ...dates });
    }
    else {
      state.userChanges.push({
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

  const addUserToRemove = (user: Pick<App.Entities.User, 'id' | 'name' | 'email' | 'profile_photo_path'>, endDate?: string) => {
    // Check if already in changes
    const existingIndex = state.userChanges.findIndex(c => c.userId === user.id);
    if (existingIndex !== -1) {
      const existing = state.userChanges[existingIndex]!;
      existing.action = 'remove';
      existing.endDate = endDate || todayIso();
    }
    else {
      state.userChanges.push({
        userId: user.id,
        userName: user.name,
        userEmail: user.email,
        userPhoto: user.profile_photo_path,
        action: 'remove',
        endDate: endDate || todayIso(),
        isNewUser: false,
      });
    }

    validateUsers();
  };

  const removeUserChange = (userId: string) => {
    const index = state.userChanges.findIndex(c => c.userId === userId);
    if (index !== -1) {
      state.userChanges.splice(index, 1);
      state.newUsersToCreate = state.newUsersToCreate.filter(user => user.temp_id !== userId);
    }
    validateUsers();
  };

  const updateUserChange = (userId: string, updates: Partial<UserChange>) => {
    const index = state.userChanges.findIndex(c => c.userId === userId);
    if (index !== -1) {
      const existing = state.userChanges[index]!;
      if (existing.action === 'add' && 'endDate' in updates && (updates.endDate ?? null) !== (existing.endDate ?? null)) {
        existing.endDateEdited = true;
      }
      Object.assign(existing, updates);
      if (existing.action === 'add' && 'startDate' in updates && !existing.endDateEdited) {
        existing.endDate = suggestedEndDate(existing.startDate);
      }
    }
    validateUsers();
  };

  const addNewUserToCreate = (userData: NewUserData) => {
    state.newUsersToCreate.push(userData);
  };

  const removeNewUserToCreate = (index: number) => {
    state.newUsersToCreate.splice(index, 1);
  };

  const updateNewUserToCreate = (index: number, updates: Partial<NewUserData>) => {
    if (state.newUsersToCreate[index]) {
      state.newUsersToCreate[index] = { ...state.newUsersToCreate[index], ...updates };
    }
  };

  // Submission
  const submitChanges = async () => {
    if (!state.duty || !hasChanges.value || quotaExceeded.value || !validateUsers()) return;

    state.loading.submission = true;
    clearAllErrors();

    try {
      const payload = {
        duty_id: state.duty.id,
        ...(quota.value && { tenant_id: quota.value.tenant_id }),
        user_changes: state.userChanges.map(c => ({
          user_id: c.userId,
          action: c.action,
          start_date: c.startDate,
          end_date: c.endDate,
          study_program_ids: c.studyProgramIds && [...c.studyProgramIds],
        })),
        new_users: state.newUsersToCreate,
      };

      router.post(route('duties.batchUpdateUsers', state.duty.id), payload, {
        preserveScroll: true,
        onSuccess: (page) => {
          options.onSuccess?.(page);
        },
        onError: (errors) => {
          // Convert Inertia errors to our format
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
    }
    catch (error) {
      state.loading.submission = false;
      console.error('Failed to submit changes:', error);
    }
  };

  // Reset wizard
  const reset = () => {
    cadences.value = [];
    state.currentStep = 1;
    state.maxCompletedStep = 0;
    state.institution = undefined;
    state.duty = undefined;
    state.userChanges = [];
    state.newUsersToCreate = [];
    state.errors = {};
    state.validation = {
      institution: false,
      duty: false,
      users: false,
      canProceed: false,
    };
  };

  return {
    state: readonly(state),

    // Computed
    totalSteps,
    currentStepValid,
    canProceedToNext,
    canGoToPrevious,
    currentUsers,
    holderFacts,
    quota,
    quotaReached,
    quotaExceeded,
    currentUserCount,
    projectedUserCount,
    hasChanges,
    lazyDataLoaded: readonly(lazyDataLoaded),

    // Step navigation
    goToStep,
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
    addNewUserToCreate,
    removeNewUserToCreate,
    updateNewUserToCreate,

    setCadences,

    // Actions
    submitChanges,
    reset,
    validateUsers,

    // Helpers
    formatDateForDisplay,
  };
}
