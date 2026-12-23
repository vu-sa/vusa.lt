import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';

import ImportStudyPrograms from './ImportStudyPrograms.vue';

/** Compares official lists with saved programmes before anything changes. */
const meta = preview.meta({
  ...pageForm(),
  title: 'Admin/Forms/People/Study programme import',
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
    preview: {
      fingerprint: 'story',
      sources: { registry: { count: 214, latest_change: '2026-11-02' }, admission: { count: 120, unmatched: [] } },
      undecided: [{ id: 'program-9', name: 'Informacinės technologijos', degree: 'BA', tenant: 'VU SA MIF', terms_count: 3, current_terms_count: 1, candidates: ['6121BX001'], parts: { state_codes: [], degrees: [], unrecognised: [] } }],
      combined: [],
      new: [{ key: '6121BX001', state_code: '6121BX001', name: 'Informatika', name_en: 'Informatics', degree: 'BA', tenant: 'VU SA MIF', languages: ['lt'], language_note: null, restores: false, deregistered_on: null, changes: [], programs: [] }],
      changed: [],
      linked: [],
      deregistered: [],
      not_listed: [],
      unchanged_count: 87,
      official: [{ state_code: '6121BX001', name: 'Informatika', degree: 'BA', tenant: 'VU SA MIF' }],
      tenants: [{ id: 3, name: 'VU SA MIF' }],
    },
  },
});
