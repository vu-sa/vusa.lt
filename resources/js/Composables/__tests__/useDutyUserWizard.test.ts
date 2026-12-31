import { router } from '@inertiajs/vue3';
import { describe, it, expect, beforeEach, afterEach, vi } from 'vite-plus/test';

import { useDutyUserWizard, formatDateForDisplay } from '../useDutyUserWizard';

// Global mocks from tests/setup.ts already handle @inertiajs/vue3, laravel-vue-i18n, and ziggy-js

describe('useDutyUserWizard', () => {
  describe('initialization', () => {
    it('initializes with default state', () => {
      const wizard = useDutyUserWizard();

      expect(wizard.state.currentStep).toBe(1);
      expect(wizard.state.maxCompletedStep).toBe(0);
      expect(wizard.state.institution).toBeUndefined();
      expect(wizard.state.duty).toBeUndefined();
      expect(wizard.state.userChanges).toEqual([]);
      expect(wizard.state.newUsersToCreate).toEqual([]);
    });

    it('initializes at step 2 with pre-selected institution', () => {
      const institution = {
        id: 'inst1',
        name: 'Test Institution',
      } as unknown as App.Entities.Institution;
      const wizard = useDutyUserWizard({ preSelectedInstitution: institution });

      expect(wizard.state.currentStep).toBe(2);
      expect(wizard.state.maxCompletedStep).toBe(1);
      expect(wizard.state.institution).toEqual(institution);
    });

    it('initializes at step 3 with pre-selected duty', () => {
      const institution = {
        id: 'inst1',
        name: 'Test Institution',
      } as unknown as App.Entities.Institution;
      const duty = { id: 'duty1', name: 'Test Duty' } as unknown as App.Entities.Duty;
      const wizard = useDutyUserWizard({
        preSelectedInstitution: institution,
        preSelectedDuty: duty,
      });

      expect(wizard.state.currentStep).toBe(3);
      expect(wizard.state.maxCompletedStep).toBe(2);
      expect(wizard.state.duty).toEqual(duty);
    });
  });

  describe('step navigation', () => {
    it('can go to next step after validation', () => {
      const wizard = useDutyUserWizard();
      const institution = {
        id: 'inst1',
        name: 'Test Institution',
      } as unknown as App.Entities.Institution;

      wizard.setInstitution(institution);
      wizard.nextStep();

      expect(wizard.state.currentStep).toBe(2);
    });

    it('cannot go to next step without validation', () => {
      const wizard = useDutyUserWizard();

      wizard.nextStep();

      expect(wizard.state.currentStep).toBe(1);
    });

    it('can go to previous step', () => {
      const wizard = useDutyUserWizard();
      const institution = {
        id: 'inst1',
        name: 'Test Institution',
      } as unknown as App.Entities.Institution;

      wizard.setInstitution(institution);
      wizard.nextStep();
      wizard.previousStep();

      expect(wizard.state.currentStep).toBe(1);
    });

    it('cannot go to previous step from step 1', () => {
      const wizard = useDutyUserWizard();

      wizard.previousStep();

      expect(wizard.state.currentStep).toBe(1);
    });

    it('can jump to completed step', () => {
      const wizard = useDutyUserWizard();
      const institution = {
        id: 'inst1',
        name: 'Test Institution',
      } as unknown as App.Entities.Institution;
      const duty = { id: 'duty1', name: 'Test Duty' } as unknown as App.Entities.Duty;

      wizard.setInstitution(institution);
      wizard.nextStep();
      wizard.setDuty(duty);
      wizard.nextStep();

      wizard.goToStep(1);
      expect(wizard.state.currentStep).toBe(1);

      wizard.goToStep(2);
      expect(wizard.state.currentStep).toBe(2);
    });

    it('cannot jump to uncompleted step', () => {
      const wizard = useDutyUserWizard();

      wizard.goToStep(3);

      expect(wizard.state.currentStep).toBe(1);
    });
  });

  describe('setInstitution', () => {
    it('sets institution and validates', () => {
      const wizard = useDutyUserWizard();
      const institution = {
        id: 'inst1',
        name: 'Test Institution',
      } as unknown as App.Entities.Institution;

      wizard.setInstitution(institution);

      expect(wizard.state.institution).toEqual(institution);
      expect(wizard.state.validation.institution).toBe(true);
    });

    it('resets duty and users when institution changes', () => {
      const wizard = useDutyUserWizard();
      const institution1 = {
        id: 'inst1',
        name: 'Institution 1',
      } as unknown as App.Entities.Institution;
      const institution2 = {
        id: 'inst2',
        name: 'Institution 2',
      } as unknown as App.Entities.Institution;
      const duty = { id: 'duty1', name: 'Test Duty' } as unknown as App.Entities.Duty;

      wizard.setInstitution(institution1);
      wizard.setDuty(duty);
      wizard.setInstitution(institution2);

      expect(wizard.state.duty).toBeUndefined();
      expect(wizard.state.userChanges).toEqual([]);
    });
  });

  describe('setDuty', () => {
    it('sets duty and validates', () => {
      const wizard = useDutyUserWizard();
      const duty = { id: 'duty1', name: 'Test Duty' } as unknown as App.Entities.Duty;

      wizard.setDuty(duty);

      expect(wizard.state.duty).toEqual(duty);
      expect(wizard.state.validation.duty).toBe(true);
    });

    it('resets user changes when duty changes', () => {
      const wizard = useDutyUserWizard();
      const duty1 = { id: 'duty1', name: 'Duty 1' } as unknown as App.Entities.Duty;
      const duty2 = { id: 'duty2', name: 'Duty 2' } as unknown as App.Entities.Duty;
      const user = {
        id: 'user1',
        name: 'Test User',
        email: 'test@test.com',
      } as unknown as App.Entities.User;

      wizard.setDuty(duty1);
      wizard.addUserToAdd(user);
      wizard.setDuty(duty2);

      expect(wizard.state.userChanges).toEqual([]);
    });
  });

  describe('user changes', () => {
    it('adds user to add list', () => {
      const wizard = useDutyUserWizard();
      const user = {
        id: 'user1',
        name: 'Test User',
        email: 'test@test.com',
        profile_photo_path: null,
      } as unknown as App.Entities.User;

      wizard.addUserToAdd(user);

      expect(wizard.state.userChanges).toHaveLength(1);
      expect(wizard.state.userChanges[0]?.action).toBe('add');
      expect(wizard.state.userChanges[0]?.userId).toBe('user1');
    });

    it('adds user to remove list', () => {
      const wizard = useDutyUserWizard();
      const user = {
        id: 'user1',
        name: 'Test User',
        email: 'test@test.com',
        profile_photo_path: null,
      } as unknown as App.Entities.User;

      wizard.addUserToRemove(user);

      expect(wizard.state.userChanges).toHaveLength(1);
      expect(wizard.state.userChanges[0]?.action).toBe('remove');
    });

    it('removes user change', () => {
      const wizard = useDutyUserWizard();
      const user = {
        id: 'user1',
        name: 'Test User',
        email: 'test@test.com',
        profile_photo_path: null,
      } as unknown as App.Entities.User;

      wizard.addUserToAdd(user);
      wizard.removeUserChange('user1');

      expect(wizard.state.userChanges).toHaveLength(0);
    });

    it('sets dates for added users', () => {
      const wizard = useDutyUserWizard();
      const user = {
        id: 'user1',
        name: 'Test User',
        email: 'test@test.com',
        profile_photo_path: null,
      } as unknown as App.Entities.User;

      wizard.addUserToAdd(user, {
        startDate: '2025-01-01',
        endDate: '2025-12-31',
      });

      expect(wizard.state.userChanges[0]?.startDate).toBe('2025-01-01');
      expect(wizard.state.userChanges[0]?.endDate).toBe('2025-12-31');
    });

    it('refreshes only untouched end dates from the cadence covering the start', () => {
      const wizard = useDutyUserWizard();
      const user = { id: 'user1', name: 'Test User' } as App.Entities.User;
      wizard.setCadences([
        { start_date: '2026-09-01', end_date: '2027-06-30' },
        { start_date: '2027-09-01', end_date: '2028-06-30' },
      ]);
      wizard.addUserToAdd(user, { startDate: '2027-06-30' });
      expect(wizard.state.userChanges[0]?.endDate).toBe('2027-06-30');

      wizard.updateUserChange(user.id, { startDate: '2027-07-01' });
      expect(wizard.state.userChanges[0]?.endDate).toBeUndefined();
      wizard.updateUserChange(user.id, { startDate: '2027-09-01' });
      expect(wizard.state.userChanges[0]?.endDate).toBe('2028-06-30');

      wizard.updateUserChange(user.id, { endDate: null });
      wizard.updateUserChange(user.id, { startDate: '2027-06-30' });
      expect(wizard.state.userChanges[0]?.endDate).toBeNull();
      wizard.updateUserChange(user.id, { endDate: '2028-05-01' });
      wizard.updateUserChange(user.id, { startDate: '2027-09-01' });
      expect(wizard.state.userChanges[0]?.endDate).toBe('2028-05-01');
    });

    it('opens a seat only when the departing holder no longer occupies it', () => {
      vi.useFakeTimers({ toFake: ['Date'] });
      vi.setSystemTime(new Date('2026-09-02T12:00:00Z'));
      try {
        const duty = { id: 'duty1' } as App.Entities.Duty;
        const wizard = useDutyUserWizard({
          preSelectedDuty: duty,
          assignmentQuotas: [
            {
              duty_id: duty.id,
              tenant_id: 1,
              limit: 2,
              seats: [
                { user_id: 'manual', start_date: '2026-01-01', end_date: null, ex_officio: false },
                {
                  user_id: 'ex-officio',
                  start_date: '2026-01-01',
                  end_date: null,
                  ex_officio: true,
                },
              ],
            },
          ],
        });
        expect(wizard.quotaReached.value).toBe(true);
        wizard.addUserToRemove(
          { id: 'manual', name: 'Manual', email: '', profile_photo_path: null },
          '2026-09-02',
        );
        wizard.addUserToRemove(
          { id: 'ex-officio', name: 'Ex officio', email: '', profile_photo_path: null },
          '2026-09-01',
        );
        expect(wizard.quotaReached.value).toBe(true);

        wizard.updateUserChange('manual', { endDate: '2026-09-01' });
        expect(wizard.quotaReached.value).toBe(false);
        wizard.addUserToAdd({ id: 'incoming', name: 'Incoming' } as App.Entities.User);
        expect(wizard.quotaReached.value).toBe(true);
        wizard.removeUserChange('manual');
        expect(wizard.quotaExceeded.value).toBe(true);
        wizard.removeUserChange('incoming');
        expect(wizard.quotaExceeded.value).toBe(false);
      } finally {
        vi.useRealTimers();
      }
    });

    it('lists an upcoming holder once, and withdrawing them before their start frees the seat', () => {
      vi.useFakeTimers({ toFake: ['Date'] });
      vi.setSystemTime(new Date('2026-09-02T12:00:00Z'));
      try {
        const duty = {
          id: 'duty1',
          current_or_upcoming_users: [
            { id: 'next', name: 'Next', pivot: { start_date: '2026-09-03', tenant_id: 1 } },
            { id: 'next', name: 'Next', pivot: { start_date: '2027-09-01', tenant_id: 1 } },
          ],
        } as unknown as App.Entities.Duty;
        const wizard = useDutyUserWizard({
          preSelectedDuty: duty,
          assignmentQuotas: [
            {
              duty_id: duty.id,
              tenant_id: 1,
              limit: 1,
              seats: [
                { user_id: 'next', start_date: '2026-09-03', end_date: null, ex_officio: false },
                { user_id: 'next', start_date: '2027-09-01', end_date: null, ex_officio: false },
              ],
            },
          ],
        });

        expect(wizard.currentUsers.value.map((user) => user.id)).toEqual(['next']);
        expect(wizard.holderFacts.value.get('next')).toEqual({
          startDate: '2026-09-03',
          exOfficioOnly: false,
          readOnly: false,
        });
        expect(wizard.quotaReached.value).toBe(true);

        wizard.addUserToRemove({ id: 'next', name: 'Next', email: '', profile_photo_path: null });
        expect(wizard.quotaReached.value).toBe(false);
      } finally {
        vi.useRealTimers();
      }
    });

    it('opens the shared dates after a full seat ends and checks every planned addition', () => {
      vi.useFakeTimers({ toFake: ['Date'] });
      vi.setSystemTime(new Date('2026-09-02T12:00:00Z'));
      try {
        const duty = { id: 'duty1' } as App.Entities.Duty;
        const wizard = useDutyUserWizard({
          preSelectedDuty: duty,
          assignmentQuotas: [
            {
              duty_id: duty.id,
              tenant_id: 1,
              limit: 1,
              seats: [
                {
                  user_id: 'old',
                  start_date: '2026-01-01',
                  end_date: '2026-09-10',
                  ex_officio: false,
                },
              ],
            },
          ],
        });
        wizard.setSharedDates({ startDate: '2026-09-10' });
        expect(wizard.quotaReached.value).toBe(true);
        wizard.setSharedDates({ startDate: '2026-09-11', endDate: '2026-09-20' });
        expect(wizard.quotaReached.value).toBe(false);

        wizard.addUserToAdd({ id: 'first', name: 'First' } as App.Entities.User, {
          startDate: '2026-09-11',
          endDate: '2026-09-15',
        });
        wizard.setSharedDates({ startDate: '2026-09-16' });
        wizard.addUserToAdd({ id: 'second', name: 'Second' } as App.Entities.User);
        expect(wizard.quotaExceeded.value).toBe(false);

        wizard.updateUserChange('second', { startDate: '2026-09-15' });
        expect(wizard.quotaExceeded.value).toBe(true);
      } finally {
        vi.useRealTimers();
      }
    });

    it('marks a holder whose every row is an ex officio seat', () => {
      const duty = {
        id: 'duty1',
        current_or_upcoming_users: [
          {
            id: 'auto',
            name: 'Auto',
            pivot: { start_date: '2026-01-01', via_dutiable_id: 'root' },
          },
          {
            id: 'both',
            name: 'Both',
            pivot: { start_date: '2026-01-01', via_dutiable_id: 'root' },
          },
          { id: 'both', name: 'Both', pivot: { start_date: '2026-02-01', via_dutiable_id: null } },
        ],
      } as unknown as App.Entities.Duty;
      const wizard = useDutyUserWizard({ preSelectedDuty: duty });

      expect(wizard.holderFacts.value.get('auto')?.exOfficioOnly).toBe(true);
      expect(wizard.holderFacts.value.get('both')?.exOfficioOnly).toBe(false);
    });

    describe('handing a term over', () => {
      const person = (id: string, name = id) =>
        ({ id, name, email: null, profile_photo_path: null }) as unknown as App.Entities.User;
      const holder = (pivot: Record<string, unknown> = {}) => ({
        ...person('old', 'Senas'),
        pivot: {
          id: 'term-1',
          start_date: '2026-07-21',
          end_date: null,
          study_programs: [{ id: 'sp1', name: 'Fizika' }],
          study_degrees: ['MA'],
          languages: ['en'],
          study_program_note: { lt: '1 kursas', en: '' },
          description: { lt: 'Asmeninis', en: '' },
          additional_email: 'senas@vusa.lt',
          ...pivot,
        },
      });
      const wizardWith = (pivot?: Record<string, unknown>) =>
        useDutyUserWizard({
          preSelectedDuty: {
            id: 'duty1',
            current_or_upcoming_users: [holder(pivot)],
          } as unknown as App.Entities.Duty,
        });
      const changeOf = (wizard: ReturnType<typeof useDutyUserWizard>, id: string) =>
        wizard.state.userChanges.find((change) => change.userId === id);

      it('copies what the term covers and ends it the day before the successor starts', () => {
        const wizard = wizardWith();
        wizard.setSharedDates({ startDate: '2027-03-01' });
        wizard.handOver('old', person('new'));

        expect(changeOf(wizard, 'new')).toMatchObject({
          action: 'add',
          startDate: '2027-03-01',
          details: {
            studyProgramIds: ['sp1'],
            studyDegrees: ['MA'],
            languages: ['en'],
            note: { lt: '1 kursas', en: '' },
          },
        });
        expect(changeOf(wizard, 'old')).toMatchObject({ action: 'remove', endDate: '2027-02-28' });

        wizard.updateUserChange('new', { startDate: '2027-04-01' });
        expect(changeOf(wizard, 'old')?.endDate).toBe('2027-03-31');
      });

      it('leaves the last day alone once it was chosen by hand', () => {
        const wizard = wizardWith();
        wizard.handOver('old', person('new'));
        wizard.updateUserChange('old', { endDate: '2027-06-30' });
        wizard.updateUserChange('new', { startDate: '2027-09-01' });

        expect(changeOf(wizard, 'old')?.endDate).toBe('2027-06-30');
      });

      it('does not touch a term that already ends before the successor starts', () => {
        const wizard = wizardWith({ end_date: '2027-07-01' });
        wizard.setSharedDates({ startDate: '2027-07-02' });
        wizard.handOver('old', person('new'));
        expect(changeOf(wizard, 'old')).toBeUndefined();

        wizard.updateUserChange('new', { startDate: '2027-06-01' });
        expect(changeOf(wizard, 'old')?.endDate).toBe('2027-05-31');
      });

      it('ends every open term of a holder who has a later one, and never prolongs a planned end', () => {
        const wizard = wizardWith({ end_date: '2027-07-01' });
        const holder = wizard.state.duty!.current_or_upcoming_users![0]!;
        wizard.addUserToRemove(holder as never, '2027-12-31');
        expect(changeOf(wizard, 'old')?.endDate).toBe('2027-07-01');
        wizard.removeUserChange('old');

        const later = {
          ...holder,
          pivot: {
            ...(holder as unknown as { pivot: object }).pivot,
            id: 'term-2',
            start_date: '2027-07-02',
            end_date: null,
          },
        };
        wizard.setDuty({
          ...wizard.state.duty,
          id: 'two-terms',
          current_or_upcoming_users: [holder, later],
        } as never);
        wizard.setSharedDates({ startDate: '2027-09-01' });
        wizard.handOver('old', person('new'));
        expect(changeOf(wizard, 'old')?.endDate).toBe('2027-08-31');
      });

      it('leaves terms another padalinys filled alone', () => {
        const wizard = wizardWith({ tenant_id: 5 });

        expect(wizard.holderFacts.value.get('old')?.readOnly).toBe(true);
      });

      it('undoes both halves with the successor, and unlinks when the holder stays', () => {
        const wizard = wizardWith();
        wizard.handOver('old', person('new'));
        wizard.removeUserChange('new');
        expect(wizard.state.userChanges).toEqual([]);

        wizard.handOver('old', person('new'));
        wizard.removeUserChange('old');
        expect(wizard.state.userChanges.map((change) => change.userId)).toEqual(['new']);
        expect(changeOf(wizard, 'new')?.replacesUserIds).toEqual([]);
      });

      it('lets one person take over from several holders with a single term', () => {
        const wizard = wizardWith();
        const first = wizard.state.duty!.current_or_upcoming_users![0]! as unknown as {
          pivot: object;
        };
        const second = {
          ...first,
          id: 'other',
          name: 'Kitas',
          pivot: {
            ...first.pivot,
            id: 'term-o',
            study_programs: [{ id: 'sp2', name: 'Chemija' }],
            study_degrees: [],
            study_program_note: { lt: '2 grupė', en: '' },
          },
        };
        wizard.setDuty({
          ...wizard.state.duty,
          id: 'pair',
          current_or_upcoming_users: [first, second],
        } as never);
        wizard.setSharedDates({ startDate: '2027-03-01' });
        wizard.handOver('old', person('new'));
        wizard.handOver('other', person('new'));

        expect(wizard.state.userChanges.filter((change) => change.action === 'add')).toHaveLength(
          1,
        );
        expect(changeOf(wizard, 'new')?.details).toMatchObject({
          studyProgramIds: ['sp1', 'sp2'],
          studyDegrees: ['MA'],
          note: { lt: '1 kursas, 2 grupė', en: '' },
        });
        expect(['old', 'other'].map((id) => changeOf(wizard, id)?.endDate)).toEqual([
          '2027-02-28',
          '2027-02-28',
        ]);
        expect(wizard.takenOver(changeOf(wizard, 'new')! as never)).toEqual({
          programIds: ['sp1', 'sp2'],
          degrees: ['MA'],
        });

        wizard.undoHandover('old');
        expect(changeOf(wizard, 'old')).toBeUndefined();
        expect(changeOf(wizard, 'new')).toMatchObject({
          replacesUserIds: ['other'],
          details: { studyProgramIds: ['sp2'], studyDegrees: [], note: { lt: '2 grupė', en: '' } },
        });

        wizard.undoHandover('other');
        expect(wizard.state.userChanges).toEqual([]);
      });

      it('adds to the running term of a holder who takes over, without touching its dates', async () => {
        const wizard = wizardWith();
        const first = wizard.state.duty!.current_or_upcoming_users![0]! as unknown as {
          pivot: object;
        };
        const second = {
          ...first,
          id: 'other',
          name: 'Kitas',
          pivot: {
            ...first.pivot,
            id: 'term-o',
            study_programs: [{ id: 'sp2', name: 'Chemija' }],
            study_degrees: [],
            study_program_note: null,
          },
        };
        wizard.setDuty({
          ...wizard.state.duty,
          id: 'pair',
          current_or_upcoming_users: [first, second],
        } as never);
        wizard.setSharedDates({ startDate: '2027-03-01' });
        wizard.handOver('old', person('other'));

        expect(wizard.projectedUserCount.value).toBe(1);
        expect(changeOf(wizard, 'old')?.endDate).toBe('2027-02-28');
        await wizard.submitChanges();
        const [change] = (
          vi.mocked(router.post).mock.calls.at(-1)![1] as unknown as {
            user_changes: Record<string, unknown>[];
          }
        ).user_changes;
        expect(change).toMatchObject({
          user_id: 'other',
          action: 'add',
          study_program_ids: ['sp2', 'sp1'],
          study_degrees: ['MA'],
        });
        expect(change).not.toHaveProperty('start_date');
        expect(change).not.toHaveProperty('end_date');
      });

      it('sends what each term covered when the page loaded, whatever was entered since', async () => {
        const wizard = wizardWith();
        const first = wizard.state.duty!.current_or_upcoming_users![0]! as unknown as {
          pivot: object;
        };
        const second = {
          ...first,
          id: 'other',
          name: 'Kitas',
          pivot: {
            ...first.pivot,
            id: 'term-o',
            study_programs: [{ id: 'sp2', name: 'Chemija' }],
            study_degrees: [],
            languages: null,
            study_program_note: null,
          },
        };
        wizard.setDuty({
          ...wizard.state.duty,
          id: 'pair',
          current_or_upcoming_users: [first, second],
        } as never);
        wizard.handOver('old', person('other'));
        wizard.updateUserChange('other', {
          details: {
            studyProgramIds: ['sp9'],
            studyDegrees: [],
            languages: null,
            note: { lt: '', en: '' },
          },
        });
        await wizard.submitChanges();

        const payload = vi.mocked(router.post).mock.calls.at(-1)![1] as unknown as {
          user_changes: Record<string, unknown>[];
          expected_terms: unknown[];
        };
        expect(payload.user_changes[0]).toMatchObject({ user_id: 'other', term_id: 'term-o' });
        expect(payload.expected_terms).toEqual([
          {
            id: 'term-o',
            user_id: 'other',
            study_program_ids: ['sp2'],
            study_degrees: [],
            languages: null,
            study_program_note: { lt: '', en: '' },
          },
          {
            id: 'term-1',
            user_id: 'old',
            study_program_ids: ['sp1'],
            study_degrees: ['MA'],
            languages: ['en'],
            study_program_note: { lt: '1 kursas', en: '' },
          },
        ]);
      });

      it('keeps someone added on their own when a later handover to them is undone', () => {
        const wizard = wizardWith();
        wizard.addUserToAdd(person('new'));
        wizard.handOver('old', person('new'));
        wizard.undoHandover('old');

        expect(wizard.state.userChanges.map((change) => change.userId)).toEqual(['new']);
      });

      it('submits a photo where each person keeps it, and a blank note as none', async () => {
        const wizard = wizardWith();
        const photo = { id: 7 } as never;
        wizard.addNewUserToCreate({ name: 'Nauja', temp_id: 'temp-1' });
        wizard.addUserToAdd(person('temp-1', 'Nauja'), { isNewUser: true, photo });
        wizard.addUserToAdd(person('existing'), {
          photo,
          details: {
            studyProgramIds: ['sp1'],
            studyDegrees: [],
            languages: null,
            note: { lt: ' ', en: '' },
          },
        });
        await wizard.submitChanges();

        const payload = vi.mocked(router.post).mock.calls.at(-1)![1] as unknown as {
          user_changes: Record<string, unknown>[];
          new_users: Record<string, unknown>[];
        };
        expect(payload.user_changes[0]).not.toHaveProperty('photo_media');
        expect(payload.new_users[0]).toMatchObject({
          temp_id: 'temp-1',
          profile_photo_media: { id: 7 },
        });
        expect(payload.user_changes[1]).toMatchObject({
          user_id: 'existing',
          photo_media: { id: 7 },
          study_program_ids: ['sp1'],
          study_program_note: null,
        });
      });
    });

    it('moves everyone to the shared dates except those given their own', () => {
      const wizard = useDutyUserWizard({ preSelectedDuty: { id: 'duty1' } as App.Entities.Duty });
      for (const id of ['a', 'b']) wizard.addUserToAdd({ id, name: id } as App.Entities.User);
      wizard.updateUserChange('b', { startDate: '2027-01-15' });
      wizard.setSharedDates({ startDate: '2027-02-01', endDate: '2027-08-31' });

      expect(wizard.state.userChanges.map((change) => [change.startDate, change.endDate])).toEqual([
        ['2027-02-01', '2027-08-31'],
        ['2027-01-15', '2027-08-31'],
      ]);
    });

    it('allows concurrent additions on a study-programme duty when notes differ and flags identical duplicates', () => {
      const wizard = useDutyUserWizard({
        preSelectedDuty: {
          id: 'duty1',
          contacts_grouping: 'study_program',
          current_or_upcoming_users: [],
        } as unknown as App.Entities.Duty,
      });
      const curator = { id: 'u1', name: 'Jonas' } as App.Entities.User;

      wizard.addUserToAdd(curator, {
        details: {
          studyProgramIds: ['sp1'],
          studyDegrees: [],
          languages: null,
          note: { lt: '1 grupė', en: '' },
        },
      });
      wizard.addUserToAdd(curator, {
        details: {
          studyProgramIds: ['sp1'],
          studyDegrees: [],
          languages: null,
          note: { lt: '1 grupė', en: '' },
        },
      });

      expect(wizard.state.userChanges).toHaveLength(2);
      expect(wizard.duplicateScopeIds.value.size).toBe(2);
      expect(wizard.state.validation.users).toBe(false);

      const secondId = wizard.state.userChanges[1]!.id!;
      wizard.updateUserChange(secondId, {
        details: {
          studyProgramIds: ['sp1'],
          studyDegrees: [],
          languages: null,
          note: { lt: '2 grupė', en: '' },
        },
      });

      expect(wizard.duplicateScopeIds.value.size).toBe(0);
      expect(wizard.state.validation.users).toBe(true);
    });
  });

  describe('validation', () => {
    it('validates additions require start dates', () => {
      const wizard = useDutyUserWizard();
      const duty = { id: 'duty1', name: 'Test Duty' } as unknown as App.Entities.Duty;
      const user = {
        id: 'user1',
        name: 'Test',
        email: 'test@test.com',
        profile_photo_path: null,
      } as unknown as App.Entities.User;

      wizard.setDuty(duty);

      // Add user (which sets dates) then remove the start date
      wizard.addUserToAdd(user);
      wizard.updateUserChange('user1', { startDate: undefined });

      expect(wizard.state.validation.users).toBe(false);
      expect(wizard.state.errors['start_date']).toBeDefined();
    });

    it('validates end date cannot be before start date', () => {
      const wizard = useDutyUserWizard();
      const duty = { id: 'duty1', name: 'Test Duty' } as unknown as App.Entities.Duty;
      const user = {
        id: 'user1',
        name: 'Test',
        email: 'test@test.com',
        profile_photo_path: null,
      } as unknown as App.Entities.User;

      wizard.setDuty(duty);

      // Add user and set invalid date range
      wizard.addUserToAdd(user, {
        startDate: '2025-12-31',
        endDate: '2025-01-01', // Before start date
      });

      expect(wizard.state.validation.users).toBe(false);
      expect(wizard.state.errors['date_range']).toBeDefined();
    });
  });

  describe('member counts', () => {
    it('calculates projected user count', () => {
      const wizard = useDutyUserWizard();
      const duty = {
        id: 'duty1',
        name: 'Test Duty',
        current_or_upcoming_users: [{ id: 'u1' }, { id: 'u2' }],
      } as unknown as App.Entities.Duty;

      wizard.setDuty(duty);

      // Add one user
      wizard.addUserToAdd({
        id: 'user3',
        name: 'New User',
        email: 'new@test.com',
        profile_photo_path: null,
      } as unknown as App.Entities.User);

      expect(wizard.projectedUserCount.value).toBe(3);
    });

    it('does not treat an informational seat count as an assignment change', () => {
      const wizard = useDutyUserWizard();
      wizard.setDuty({ id: 'duty1', places_to_occupy: 38 } as App.Entities.Duty);

      expect(wizard.hasChanges.value).toBe(false);
    });
  });

  describe('hasChanges', () => {
    it('returns false with no changes', () => {
      const wizard = useDutyUserWizard();

      expect(wizard.hasChanges.value).toBe(false);
    });

    it('returns true with user changes', () => {
      const wizard = useDutyUserWizard();
      const user = {
        id: 'user1',
        name: 'Test',
        email: 'test@test.com',
        profile_photo_path: null,
      } as unknown as App.Entities.User;

      wizard.addUserToAdd(user);

      expect(wizard.hasChanges.value).toBe(true);
    });

    it('submits only member changes and leaves the reference number alone', async () => {
      const wizard = useDutyUserWizard();
      wizard.setDuty({ id: 'duty1', places_to_occupy: 1 } as App.Entities.Duty);
      wizard.addUserToAdd({ id: 'user1', name: 'Test', email: null } as App.Entities.User);
      await wizard.submitChanges();

      const payload = vi.mocked(router.post).mock.calls.at(-1)![1];
      expect(payload).not.toHaveProperty('places_to_occupy');
      expect(payload?.user_changes).toHaveLength(1);
    });
  });
});

describe('utility functions', () => {
  beforeEach(() => vi.useFakeTimers({ toFake: ['Date'] }));
  afterEach(() => vi.useRealTimers());

  it('defaults new dates to the Vilnius day, whatever the browser zone says', () => {
    // 22:30 UTC on March 9 is already March 10 in Vilnius.
    vi.setSystemTime(new Date('2026-03-09T22:30:00Z'));
    const wizard = useDutyUserWizard();
    wizard.addUserToAdd({ id: 'u1', name: 'U' } as App.Entities.User);

    expect(wizard.state.userChanges[0]?.startDate).toBe('2026-03-10');
  });

  describe('formatDateForDisplay', () => {
    it('formats date in localized format', () => {
      const formatted = formatDateForDisplay('2025-07-01');
      expect(formatted).toContain('2025');
    });

    it('returns empty string for empty input', () => {
      const formatted = formatDateForDisplay('');
      expect(formatted).toBe('');
    });
  });
});
