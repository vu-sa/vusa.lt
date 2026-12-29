import { expect, screen, userEvent, type Mock } from 'storybook/test';

import preview from '#storybook/preview';
import { people, studyPrograms, text, timestamps } from '@/mocks/formFixtures';
import { sheetForm } from '@/mocks/formStory';
import { useForm } from '@/mocks/inertia.storybook';
import { inDocsFrame, openOverlay, overlayStory } from '@/mocks/overlayStory';
import { personPhotoRoutes } from '@/mocks/personPhotoFixtures';
import { phoneStory } from '@/mocks/phoneStory';

import AssignDutyUserSheet from './AssignDutyUserSheet.vue';

/** Gives a duty to a person, or edits a term they already have. */
const meta = preview.meta({
  ...sheetForm(),
  ...overlayStory(AssignDutyUserSheet, 'Priskirti narį'),
  title: 'Admin/People/Assign member',
  component: AssignDutyUserSheet,
  globals: { surface: 'admin' },
  args: {
    open: false,
    duty: {
      id: 'duty-1',
      name: 'Studentų atstovas',
      email: 'mif@vusa.lt',
      description: '<p>Atstovauja fakulteto studentams taryboje.</p>',
      institution: { name: 'MIF taryba' },
      types: [{ id: 2 }],
    },
    studyPrograms,
  },
});

export default meta;

export const Assign = meta.story();

/** Opened from a person’s record: the person is fixed and the duty is asked. */
export const FromPerson = meta.story({ args: { duty: null, user: people[0] } });

export const EditTerm = meta.story({
  args: {
    dutiable: {
      id: 'term-1',
      duty_id: 'duty-1',
      start_date: '2026-07-01',
      end_date: '2027-06-30',
      user: people[0],
      study_programs: [],
      description: text('<p>Kuruoja studijų kokybės klausimus taryboje.</p>'),
      additional_email: 'ieva@vusa.lt',
      ...timestamps,
    },
  },
});

/** The term moves whole; only the duty is asked. */
export const MoveToAnotherDuty = EditTerm.extend({
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await userEvent.click(await screen.findByRole('button', { name: 'Keisti' }));
    await expect(await screen.findByPlaceholderText(/pareigybės ar institucijos/)).toBeVisible();
  },
});

/** Curators see programmes, mentoring language, photo, note and description first, with live preview. */
export const CuratorTerm = meta.story({
  args: {
    duty: {
      id: 'duty-9',
      name: 'Kuratorius',
      email: 'kuratoriai@mif.vusa.lt',
      institution: { name: 'VU SA MIF' },
      types: [{ id: 8 }],
    },
    dutiable: {
      id: 'term-2',
      duty_id: 'duty-9',
      start_date: '2026-07-01',
      end_date: '2027-06-30',
      user: people[0],
      study_programs: studyPrograms.slice(0, 1),
      study_program_note: text('1 grupė', 'Group 1'),
      languages: ['lt', 'en'],
      description: text('<p>Padedu pirmakursiams.</p>'),
      additional_email: 'ieva@vusa.lt',
      ...timestamps,
    },
  },
});

/** Their photo above the curators can differ from the one among the coordinators. */
export const IntegrationCoordinatorTerm = meta.story({
  parameters: { apiRoutes: personPhotoRoutes },
  args: {
    duty: {
      id: 'duty-10',
      name: 'Integracijos koordinatorius',
      email: 'integracija@mif.vusa.lt',
      institution: { name: 'VU SA MIF' },
      types: [{ id: 6 }, { id: 31 }],
    },
    dutiable: {
      id: 'term-4',
      duty_id: 'duty-10',
      dutiable_id: people[0]!.id,
      start_date: '2026-07-01',
      end_date: '2027-06-30',
      user: people[0],
      study_programs: [],
      curators_photo_media: null,
      description: text(),
      ...timestamps,
    },
  },
  play: async (context) => {
    if (inDocsFrame()) return;

    await openOverlay(context);
    await expect(await screen.findByText('Nuotrauka kuratorių puslapyje')).toBeInTheDocument();
    await expect(
      await screen.findAllByRole('button', { name: 'Pasirinkti iš nuotraukų' }),
    ).toHaveLength(2);
  },
});

/** Below desktop width the live preview sits open right above the public fields. */
export const Phone = CuratorTerm.extend({ ...phoneStory });

/** The dates follow the duty this term comes from. */
export const ExOfficioTerm = meta.story({
  args: {
    dutiable: {
      id: 'term-3',
      via_dutiable_id: 'term-1',
      duty_id: 'duty-3',
      start_date: '2026-07-01',
      end_date: '2027-06-30',
      user: people[1],
      study_programs: [],
      description: text(),
      ...timestamps,
    },
  },
});

/** A delegated seat counts towards the quota of the unit that fills it. */
export const WithQuota = meta.story({
  args: {
    canAssignQuota: true,
    quotaTenants: [
      { id: 2, shortname: 'VU SA IF', quota: 2, occupied: 1 },
      { id: 3, shortname: 'VU SA MIF', quota: null, occupied: 3 },
    ],
  },
});

/** Dates, person and quota are checked together while filling, so a refused term shows before saving. */
export const RefusedDates = meta.story({
  args: {
    dutiable: {
      id: 'term-4',
      duty_id: 'duty-1',
      dutiable_id: people[0]!.id,
      start_date: '2026-07-01',
      end_date: '2027-06-30',
      user: people[0],
      study_programs: [],
      description: text(),
      ...timestamps,
    },
  },
  play: async (context) => {
    if (inDocsFrame()) {
      return;
    }

    await openOverlay(context);
    const form = useForm.mock.results.at(-1)!.value;
    form.validate.mockImplementation(() =>
      form.setError('end_date', 'Pabaiga negali būti ankstesnė už pradžią.'),
    );

    const end = await screen.findByLabelText(/Pabaigos data/);
    await userEvent.clear(end);
    await userEvent.type(end, '2026-01-01');
    await userEvent.tab();

    await expect(
      await screen.findByText('Pabaiga negali būti ankstesnė už pradžią.'),
    ).toBeVisible();
  },
});

export const AddBaseTerm = meta.story({
  play: async (context) => {
    if (inDocsFrame()) {
      return;
    }

    await openOverlay(context);
    const form = useForm.mock.results.at(-1)!.value;
    (form.validate as Mock).mockImplementation(
      (config: {
        onPrecognitionSuccess?: (response: { headers: Record<string, string> }) => void;
        onFinish?: () => void;
      }) => {
        config.onPrecognitionSuccess?.({
          headers: {
            'duty-assignment-options': JSON.stringify({
              base_term_missing: { duty_id: 'base-1', name: 'Tarybos narys' },
              can_add_base_term: true,
            }),
          },
        });
        config.onFinish?.();
        return form;
      },
    );

    form.user_id = people[0]!.id;
    const checkbox = await screen.findByRole('checkbox', { name: /Tarybos narys/ });
    await expect(checkbox).toBeChecked();
    await userEvent.click(checkbox);
    await expect(checkbox).not.toBeChecked();
  },
});
