import preview from '#storybook/preview';
import type { ImportPreview } from '@/Features/Admin/StudyPrograms/types';
import { pageForm } from '@/mocks/formStory';

import ImportStudyPrograms from './ImportStudyPrograms.vue';

const review = {
  fingerprint: 'story',
  sources: {
    registry: { count: 214, latest_change: '2026-11-02' },
    admission: { count: 120, unmatched: [] },
  },
  undecided: [
    {
      id: 'program-9',
      name: 'Informacinės technologijos',
      degree: 'BA',
      tenant: 'VU SA MIF',
      terms_count: 3,
      current_terms_count: 1,
      candidates: ['6121BX001'],
      parts: { state_codes: [], degrees: [], unrecognised: [] },
    },
  ],
  combined: [],
  new: [
    {
      key: '6121BX001',
      state_code: '6121BX001',
      name: 'Informatika',
      name_en: 'Informatics',
      degree: 'BA',
      tenant: 'VU SA MIF',
      languages: ['lt'],
      language_note: null,
      restores: false,
      deregistered_on: null,
      changes: [],
      programs: [],
    },
  ],
  changed: [],
  linked: [],
  deregistered: [],
  not_listed: [],
  unchanged_count: 87,
  official: [{ state_code: '6121BX001', name: 'Informatika', degree: 'BA', tenant: 'VU SA MIF' }],
  tenants: [{ id: 3, name: 'VU SA MIF' }],
} satisfies ImportPreview;

/** Compares official lists with saved programmes before anything changes. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Studies/Study programme import',
  component: ImportStudyPrograms,
  globals: { surface: 'admin' },
  args: {
    preview: null,
  },
});

export default meta;

export const Upload = meta.story();

export const Review = meta.story({
  args: {
    preview: review,
  },
});

/** Programmes whose official record differs, and ones that are no longer registered. */
export const ChangedAndDeregistered = meta.story({
  args: {
    preview: {
      ...review,
      undecided: [],
      new: [],
      changed: [
        {
          key: '6121BX004',
          state_code: '6121BX004',
          name: 'Programų sistemos',
          name_en: 'Software Engineering',
          degree: 'BA',
          tenant: 'VU SA MIF',
          languages: ['lt', 'en'],
          language_note: null,
          restores: false,
          deregistered_on: null,
          changes: [
            { field: 'name_lt', from: 'Programų inžinerija', to: 'Programų sistemos' },
            { field: 'languages', from: 'Lietuvių', to: 'Lietuvių, anglų' },
          ],
          programs: [
            {
              id: 'program-2',
              name: 'Programų inžinerija',
              degree: 'BA',
              tenant: 'VU SA MIF',
              terms_count: 12,
              kept: true,
            },
          ],
        },
      ],
      deregistered: [
        {
          key: '6211BX010',
          state_code: '6211BX010',
          name: 'Kompiuterinis modeliavimas',
          name_en: 'Computer Modelling',
          degree: 'MA',
          tenant: 'VU SA MIF',
          languages: ['lt'],
          language_note: null,
          restores: false,
          deregistered_on: '2026-08-31',
          changes: [],
          programs: [
            {
              id: 'program-7',
              name: 'Kompiuterinis modeliavimas',
              degree: 'MA',
              tenant: 'VU SA MIF',
              terms_count: 2,
              kept: true,
            },
          ],
        },
      ],
    },
  },
});
