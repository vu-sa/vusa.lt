import { router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, shallowRef, watch } from 'vue';

import type { DutyUserWizardState, useDutyUserWizard } from '@/Composables/useDutyUserWizard';

type Wizard = ReturnType<typeof useDutyUserWizard>;
type Institution = App.Entities.Institution;
type Duty = App.Entities.Duty;

export interface CuratorDuty { duty: Duty; institution: Institution }

/** A padalinys's kuratorius duties, whichever of its institutions hold them. */
export interface CuratorGroup {
  tenantId: string;
  name: string;
  duties: CuratorDuty[];
  people: number;
}

const STEP = { scope: 1, duty: 2, people: 3, review: 4 } as const;

/**
 * Inertia remounts the page on Back and Forward, so what the user entered waits here.
 * Any full visit discards it: only history navigation may bring a draft back.
 */
type EnteredChanges = Pick<DutyUserWizardState, 'userChanges' | 'newUsersToCreate' | 'sharedDates'>;
interface KeptDraft {
  userId: unknown;
  state: DutyUserWizardState | null;
  trail: string[];
  created: Institution[];
  /** Entered for another duty that history navigation moved away from. */
  aside: Map<string, EnteredChanges>;
}
const kept: KeptDraft = { userId: null, state: null, trail: [], created: [], aside: new Map() };

export const dropWizardDraft = () => {
  kept.state = null;
  kept.trail = [];
  kept.created = [];
  kept.aside = new Map();
};

let listening = false;
function discardOnFullVisits() {
  if (listening) return;
  listening = true;
  router.on('start', ({ detail: { visit } }) => {
    if (visit.method === 'get' && !visit.prefetch && !visit.only.length && !visit.except.length) {
      dropWizardDraft();
    }
  });
}

export const wizardDraft = () => {
  discardOnFullVisits();
  // Logging in as someone else, or impersonating, is not a full GET visit.
  const userId = usePage().props.auth?.user?.id ?? null;
  if (kept.userId !== userId) dropWizardDraft();
  kept.userId = userId;
  if (kept.state) {
    Object.assign(kept.state.loading, { submission: false, stepData: false });
  }

  return kept.state ?? undefined;
};

export function useDutyWizardSteps(wizard: Wizard, options: { institutions: Institution[]; curatorDutyIds: string[] }) {
  const page = usePage();
  const { state } = wizard;
  kept.state = wizard.draftState;

  const institutions = shallowRef<Institution[]>([...kept.created, ...options.institutions]);
  const addInstitution = (institution: Institution) => {
    kept.created = [institution, ...kept.created];
    institutions.value = [institution, ...institutions.value];
  };

  const curatorIds = new Set(options.curatorDutyIds);
  const curatorGroups = computed<CuratorGroup[]>(() => {
    const groups = new Map<string, CuratorGroup>();
    for (const institution of options.institutions) {
      const duties = (institution.duties ?? []).filter(duty => curatorIds.has(duty.id)).map(duty => ({ duty, institution }));
      if (!duties.length) continue;

      const tenantId = String(institution.tenant?.id ?? institution.tenant_id);
      const group = groups.get(tenantId) ?? { tenantId, name: institution.tenant?.shortname ?? String(institution.name), duties: [], people: 0 };
      group.duties.push(...duties);
      groups.set(tenantId, group);
    }
    for (const group of groups.values()) {
      group.people = new Set(group.duties.flatMap(({ duty }) => (duty.current_or_upcoming_users ?? []).map(user => user.id))).size;
    }

    return [...groups.values()].sort((a, b) => a.name.localeCompare(b.name, 'lt'));
  });

  const isCuratorMode = ref(false);
  const tenantId = ref<string | null>(null);
  const curatorGroup = computed(() => curatorGroups.value.find(group => group.tenantId === tenantId.value) ?? null);

  const visibleSteps = computed<number[]>(() => {
    if (!isCuratorMode.value) return [STEP.scope, STEP.duty, STEP.people, STEP.review];

    return [
      ...(curatorGroups.value.length > 1 ? [STEP.scope] : []),
      ...(!curatorGroup.value || curatorGroup.value.duties.length > 1 ? [STEP.duty] : []),
      STEP.people,
      STEP.review,
    ];
  });
  const previousVisible = computed(() => visibleSteps.value.filter(step => step < state.currentStep).at(-1));

  const urlFor = (step: number) => {
    const base = new URL(page.url || window.location.href, window.location.origin).pathname;
    const params = new URLSearchParams();
    if (isCuratorMode.value) {
      params.set('mode', 'curators');
      if (step >= STEP.duty && tenantId.value) params.set('tenant', tenantId.value);
    }
    else if (step >= STEP.duty && state.institution) {
      params.set('institution', state.institution.id);
    }
    if (step >= STEP.people && state.duty) {
      params.set('duty', state.duty.id);
      params.set('step', step === STEP.review ? 'review' : 'people');
    }

    // Laravel answers a reload with sorted parameters; any other order here would add a second history entry.
    params.sort();

    return params.size ? `${base}?${params}` : base;
  };

  const openDuty = ({ duty, institution }: CuratorDuty) => {
    wizard.setInstitution(institution);
    wizard.setDuty(duty);
    wizard.goToStep(STEP.people);
  };

  const holdsOpenDuty = (group: CuratorGroup) => group.duties.some(({ duty }) => duty.id === state.duty?.id);

  const chooseTenant = (group: CuratorGroup) => {
    tenantId.value = group.tenantId;
    if (state.duty && !holdsOpenDuty(group)) wizard.clearDuty();
    if (group.duties.length === 1) {
      openDuty(group.duties[0]!);
    }
    else {
      wizard.showStep(STEP.duty);
    }
  };

  const startCurators = () => {
    isCuratorMode.value = true;
    const only = curatorGroups.value.length === 1 ? curatorGroups.value[0] : undefined;
    if (only) {
      chooseTenant(only);
    }
    else {
      tenantId.value = curatorGroups.value.find(holdsOpenDuty)?.tenantId ?? null;
      if (state.duty && !tenantId.value) wizard.clearDuty();
      wizard.showStep(STEP.scope);
    }
  };

  const findDuty = (id: string | null): CuratorDuty | undefined => {
    if (!id) return undefined;
    // The open duty first: one created here is not among the page's institutions.
    if (state.duty?.id === id && state.institution) return { duty: wizard.draftState.duty!, institution: wizard.draftState.institution! };

    for (const institution of institutions.value) {
      const duty = institution.duties?.find(candidate => candidate.id === id);
      if (duty) return { duty, institution };
    }

    return undefined;
  };

  /** Back may open another duty, which clears what was entered; Forward should still find it. */
  const setAside = () => {
    const { duty, userChanges, newUsersToCreate, sharedDates } = wizard.draftState;
    if (duty && wizard.hasChanges.value) kept.aside.set(duty.id, { userChanges, newUsersToCreate, sharedDates });
  };
  const takeBack = (dutyId: string) => {
    const entered = kept.aside.get(dutyId);
    if (entered && !wizard.hasChanges.value) Object.assign(wizard.draftState, entered);
    kept.aside.delete(dutyId);
  };

  /** Opens whatever the address names; anything unknown falls back to the nearest earlier step. */
  const openFromUrl = () => {
    const query = new URL(page.url || window.location.href, window.location.origin).searchParams;
    const found = findDuty(query.get('duty'));
    setAside();
    isCuratorMode.value = query.get('mode') === 'curators' && curatorGroups.value.length > 0;

    if (isCuratorMode.value) {
      const group = curatorGroups.value.find(candidate => candidate.tenantId === query.get('tenant'));
      const inGroup = group?.duties.some(({ duty }) => duty.id === found?.duty.id);
      if (!group) return startCurators();
      if (!found || !inGroup) return chooseTenant(group);
      tenantId.value = group.tenantId;
    }

    if (found) {
      openDuty(found);
      takeBack(found.duty.id);
      if (query.get('step') === 'review') wizard.goToStep(STEP.review);
      return;
    }

    const institution = institutions.value.find(candidate => candidate.id === query.get('institution'));
    if (institution) {
      if (state.institution?.id !== institution.id) wizard.setInstitution(institution);
      wizard.showStep(STEP.duty);
      return;
    }
    wizard.showStep(STEP.scope);
  };

  openFromUrl();

  /** A remount lands on an entry already visited, going back, or on a new one. */
  const recallPlace = (url: string) => {
    const known = kept.trail.lastIndexOf(url);
    kept.trail = known >= 0 ? kept.trail.slice(0, known + 1) : [...kept.trail, url];
  };
  const place = computed(() => urlFor(state.currentStep));
  const visitClient = { preserveState: true, preserveScroll: false } as const;

  onMounted(() => {
    recallPlace(place.value);
    if (place.value === page.url) {
      loadStepData();
    }
    else {
      router.replace({ ...visitClient, url: place.value, onFinish: loadStepData });
    }
  });

  watch(place, (url) => {
    if (url === page.url) return;
    kept.trail = [...kept.trail, url];
    router.push({ ...visitClient, url, onFinish: loadStepData });
  });

  /** After the address changes: a reload answers for the address it was sent from. */
  function loadStepData() {
    if (state.currentStep >= STEP.people) wizard.loadStudyPrograms();
  }

  /** One step back; false when there is none inside the wizard. */
  const goBack = (): boolean => {
    const earlier = kept.trail.at(-2);
    const step = previousVisible.value;
    // From the first step only the general wizard, where "Atnaujinti kuratorius" was chosen, is a step back.
    const target = step === undefined ? (isCuratorMode.value ? place.value.split('?')[0] : undefined) : urlFor(step);
    if (earlier !== undefined && earlier === target) {
      window.history.back();
      return true;
    }
    if (step === undefined) return false;

    wizard.showStep(step);
    return true;
  };

  return { institutions, addInstitution, curatorGroups, curatorGroup, isCuratorMode, visibleSteps, previousVisible, startCurators, chooseTenant, openDuty, goBack };
}
