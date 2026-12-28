import { getContentSample } from '@/Components/RichContent/Types/samples';
import type { EditableAgendaItemSource } from '@/Composables/useAgendaItemAutosave';
import type { ImageData } from '@/Types/media';

import { defaultPageProps } from './defaultPageProps';

/** Records the form stories share, so the same unit, type or person reads the same everywhere. */
export const tenants = defaultPageProps().tenants.map(
  ({ id, alias, shortname, fullname, type }) => ({ id, alias, shortname, fullname, type }),
);

export const timestamps = {
  created_at: '2026-09-02T09:15:00Z',
  updated_at: '2026-11-18T14:40:00Z',
};

export const text = (lt = '', en = '') => ({ lt, en });

export const formImage: ImageData = {
  id: null,
  url: '/logos/vusa.lin.hor.svg',
  thumb: '/logos/vusa.lin.hor.svg',
  srcset: null,
  width: null,
  height: null,
  focal_point: null,
  alt: null,
  author: 'VU SA',
};

export const agendaItem: EditableAgendaItemSource = {
  title: text('Dėl studijų programų vertinimo', 'On study programme evaluation'),
  type: 'voting',
  description: text('Pristatomi vertinimo rezultatai.'),
  student_position: text('Pritariame, jei bus įtraukti studentai.'),
  start_time: '15:00:00',
  end_time: '15:30:00',
  votes: [
    {
      id: 'vote-1',
      is_main: true,
      title: text('Dėl programos tvirtinimo'),
      note: text(),
      student_vote: 'positive',
      decision: 'positive',
      student_benefit: 'positive',
      order: 0,
    },
    {
      id: 'vote-2',
      is_main: false,
      title: text('Dėl komisijos sudėties'),
      note: text('Balsuota slaptai.'),
      student_vote: null,
      decision: null,
      student_benefit: null,
      order: 1,
    },
  ],
};

export const institutionTypes = [
  {
    id: 1,
    title: 'Studentų atstovų institucija',
    slug: 'studentu-atstovu-institucija',
    parent_id: null,
  },
  { id: 2, title: 'Fakulteto taryba', slug: 'fakulteto-taryba', parent_id: 1 },
  {
    id: 3,
    title: 'Studijų programos komitetas',
    slug: 'studiju-programos-komitetas',
    parent_id: 1,
  },
  { id: 4, title: 'Senato komisija', slug: 'senato-komisija', parent_id: 1 },
  { id: 5, title: 'VU SA padalinys', slug: 'padalinys', parent_id: null },
];

export const dutyTypes = [
  { id: 1, title: 'Studentų atstovai', slug: 'studentu-atstovai', parent_id: null },
  { id: 2, title: 'Tarybos nariai', slug: 'tarybos-nariai', parent_id: 1 },
  { id: 3, title: 'Koordinatoriai', slug: 'koordinatoriai', parent_id: null },
  { id: 4, title: 'Pirmininkai', slug: 'pirmininkai', parent_id: null },
];

export const responsibilities = [
  { id: 'role-1', title: 'Rezervacijų administravimas' },
  { id: 'role-2', title: 'Akademinio proceso koordinavimas' },
  { id: 'role-3', title: 'Komunikacija' },
];

export const topics = [
  { id: 1, name: 'Akademinė informacija', alias: 'akademine-informacija' },
  { id: 2, name: 'Socialinė parama', alias: 'socialine-parama' },
];

export const tags = [
  { id: 1, name: 'Akademinė informacija', alias: 'akademine-informacija', is_topic: true },
  { id: 2, name: 'Renginys', alias: 'renginys', is_topic: false },
];

export const eventTypes = [
  { id: 1, name: 'Stovykla', slug: 'stovykla', is_active: true, sort_order: 1 },
  { id: 2, name: 'Konferencija', slug: 'konferencija', is_active: true, sort_order: 2 },
  { id: 3, name: 'Mokymai', slug: 'mokymai', is_active: true, sort_order: 3 },
];

export const people = [
  {
    id: 'user-1',
    name: 'Ieva Petrauskaitė',
    email: 'ieva.petrauskaite@mif.stud.vu.lt',
    profile_photo_path: null,
  },
  {
    id: 'user-2',
    name: 'Jonas Kazlauskas',
    email: 'jonas.kazlauskas@if.stud.vu.lt',
    profile_photo_path: null,
  },
];

export const cadences = [
  { id: 'cadence-1', label: '2026–2027', start_date: '2026-07-01', end_date: '2027-06-30' },
  { id: 'cadence-2', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' },
];

/** Institution types that say who runs a body, as `institutionTypes` do on the real pages. */
export const scopedInstitutionTypes = institutionTypes.map((type) => ({
  ...type,
  extra_attributes: { governance_scope: type.id === 5 ? 'vusa' : 'vu' },
}));

export const studyPrograms = [
  { id: 'program-1', name: 'Informatika', degree: 'BA', tenant_id: 3, languages: ['lt', 'en'] },
  { id: 'program-2', name: 'Programų sistemos', degree: 'BA', tenant_id: 3, languages: ['lt'] },
  { id: 'program-3', name: 'Duomenų mokslas', degree: 'MA', tenant_id: 3, languages: ['en'] },
];

/** A page or news body with one text block. */
export const content = {
  id: 1,
  parts: [
    {
      id: 1,
      type: 'tiptap',
      order: 0,
      json_content: {
        type: 'doc',
        content: [
          {
            type: 'paragraph',
            content: [
              {
                type: 'text',
                text: 'Socialinė stipendija skiriama kiekvieną semestrą. Prašymą pateik iki rugsėjo 30 d.',
              },
            ],
          },
        ],
      },
      options: null,
    },
  ],
};

const heading = (level: number, title: string) => ({
  type: 'heading',
  attrs: { level, id: title.toLowerCase().replaceAll(' ', '-') },
  content: [{ type: 'text', text: title }],
});
const paragraph = (value: string) => ({
  type: 'paragraph',
  content: [{ type: 'text', text: value }],
});

/** A long body: text with headings, then one of each common block. */
export const longContent = {
  id: 2,
  parts: [
    {
      id: 1,
      type: 'tiptap',
      json_content: {
        type: 'doc',
        content: [
          paragraph(
            'Socialinė stipendija skiriama kiekvieną semestrą studentams, kuriems reikia finansinės paramos.',
          ),
          heading(2, 'Kas gali gauti stipendiją'),
          paragraph(
            'Stipendiją gali gauti pirmosios pakopos, vientisųjų studijų ir magistrantūros studentai.',
          ),
          heading(2, 'Kaip pateikti prašymą'),
          heading(3, 'Reikalingi dokumentai'),
          paragraph('Prašymą pateik Valstybinio studijų fondo sistemoje iki rugsėjo 30 d.'),
        ],
      },
      options: null as Record<string, unknown> | null,
    },
    ...[
      'shadcn-accordion',
      'image-grid',
      'shadcn-card',
      'number-stat-section',
      'process-steps',
      'tiptap',
    ].map((type, index) => {
      const sample = getContentSample(type);

      return {
        id: index + 2,
        type,
        json_content: sample?.json_content ?? {},
        options: sample?.options ?? null,
      };
    }),
  ].map((part, order) => ({ ...part, order })),
};
