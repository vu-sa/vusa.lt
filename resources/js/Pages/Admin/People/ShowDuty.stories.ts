import preview from '#storybook/preview';
import { dayAt } from '@/Pages/Admin/recordPageFixtures';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';

import ShowDuty from './ShowDuty.vue';

const makeHolder = (
  id: string,
  name: string,
  startDate: string,
  endDate: string | null,
  overrides: {
    study_programs?: { id: string; name: string; degree: string; languages: string[] | null }[];
    study_program_note?: string | null;
  } = {},
) => ({
  id,
  name,
  email: endDate ? null : `${id}@vusa.lt`,
  phone: null,
  pronouns: null,
  show_pronouns: false,
  profile_photo_path: null,
  profile_photo_focal_point: null,
  pivot: {
    id: `term-${id}`,
    duty_id: 'duty-1',
    dutiable_id: id,
    dutiable_type: 'user',
    start_date: startDate,
    end_date: endDate,
    via_dutiable_id: null,
    tenant_id: null,
    tenant: null,
    study_programs: overrides.study_programs ?? [],
    study_degrees: [],
    study_program_note: overrides.study_program_note ?? null,
  },
});

const holder = makeHolder('user-1', 'Ona Onaitė', dayAt(-90), null, {
  study_programs: [{ id: 'sp-1', name: 'Programų sistemos', degree: 'BA', languages: ['lt'] }],
  study_program_note: '1 grupė',
});

const cadences = [
  { id: 'c-2025', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' },
  { id: 'c-2024', label: '2024–2025', start_date: '2024-07-01', end_date: '2025-06-30' },
  { id: 'c-2023', label: '2023–2024', start_date: '2023-07-01', end_date: '2024-06-30' },
];

/**
 * Staff open this admin record to see who holds a duty, review past terms and manage assignments where permitted.
 * Use the institution record to see all of its duties together.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowDuty, {
    states: {
      vacant: 'Vacant',
      lapsed: 'Nobody now',
      occupied: 'Occupied',
      nested: 'Chosen from another duty',
      unlinkedBase: 'Base duty without a link',
      history: 'With history',
      archived: 'Archived',
    },
    props: (args, title) => {
      const withHistory = args.state === 'history';

      return {
        duty: {
          id: 'duty-1',
          name: title('Komunikacijos koordinatorius'),
          email: 'komunikacija@vusa.lt',
          base_duty: ['nested', 'unlinkedBase'].includes(args.state)
            ? { id: 'duty-9', name: 'Tarybos narys', can_view: args.state === 'nested' }
            : null,
          nested_marks: withHistory
            ? {
                'user-1': [
                  {
                    duty_id: 'duty-7',
                    name: 'Pirmininkas',
                    use_original_duty_name: false,
                    duty_pronouns: { lt: '', en: '' },
                  },
                ],
              }
            : {},
          places_to_occupy: 2,
          description: '<p>Rūpinasi padalinio komunikacija.</p>',
          institution_id: 'institution-1',
          order: 0,
          contacts_grouping: 'none',
          is_active: args.state !== 'archived',
          archived_at: args.state === 'archived' ? '2026-08-31T10:00:00Z' : null,
          former_names: withHistory
            ? [
                {
                  id: 'fn-1',
                  duty_id: 'duty-1',
                  name: 'Viešųjų ryšių koordinatorius',
                  used_until: '2024-06-30',
                  created_at: null,
                  updated_at: null,
                },
              ]
            : [],
          sharepointPath: null,
          sharepointFolderUrl: null,
          institution: {
            id: 'institution-1',
            name: 'VU SA Matematikos ir informatikos fakultete',
            is_active: true,
            tenant: { id: 3, shortname: 'VU SA MIF' },
          },
          users:
            args.state === 'vacant'
              ? []
              : args.state === 'lapsed'
                ? [makeHolder('user-9', 'Rokas Urbonas', '2024-07-20', '2024-11-04')]
                : withHistory
                  ? [
                      {
                        ...makeHolder('user-1', 'Ona Onaitė', '2024-07-01', null),
                        cadences: [
                          { id: 'c-2024', ordinal: 1 },
                          { id: 'c-2025', ordinal: 2 },
                        ],
                      },
                      {
                        ...makeHolder('user-2', 'Jonas Jonaitis', '2025-07-01', '2026-06-30'),
                        cadences: [{ id: 'c-2025', ordinal: 2 }],
                      },
                      {
                        ...makeHolder('user-3', 'Ieva Petrauskaitė', '2024-07-01', '2025-06-30'),
                        cadences: [{ id: 'c-2024', ordinal: 1 }],
                      },
                      {
                        ...makeHolder('user-4', 'Lukas Žukauskas', '2023-07-01', '2024-06-30'),
                        cadences: [{ id: 'c-2023', ordinal: 1 }],
                      },
                      makeHolder('user-5', 'Gabija Stankutė', '2020-09-01', '2021-06-30'),
                    ]
                  : [holder],
          types: [{ id: 1, title: 'Koordinatoriai' }],
        },
        commentsCount: 0,
        can: {
          update: isEditor(args) && args.state !== 'archived',
          unarchive: isEditor(args) && args.state === 'archived',
          managePeople: isEditor(args) && args.state !== 'archived',
          assignQuota: false,
          reviewExOfficio: false,
        },
        otherDuties:
          args.state === 'lapsed'
            ? [
                {
                  id: 'duty-2',
                  name: 'Akademinio proceso koordinatorius',
                  institution_id: 'institution-1',
                  order: 1,
                  current_users: [],
                  last_members: [
                    {
                      id: 'user-90',
                      name: 'Rokas Urbonas',
                      profile_photo_path: null,
                      profile_photo_focal_point: null,
                      end_date: '2024-11-04',
                    },
                  ],
                },
              ]
            : [],
        studyPrograms: [],
        quotaTenants: [],
        cadences,
        lineage: withHistory
          ? {
              events: [
                { kind: 'rename', date: '2024-06-30', name: 'Viešųjų ryšių koordinatorius' },
                {
                  kind: 'took_over',
                  date: '2023-07-01',
                  duties: [
                    {
                      id: 'duty-0',
                      link_id: 1,
                      name: 'Informacijos koordinatorius',
                      is_active: false,
                      institution_name: 'VU SA MIF',
                      can_fold: false,
                      fold_blocked_reason: null,
                    },
                  ],
                },
              ],
              predecessorTerms: [
                {
                  id: 'user-6',
                  name: 'Emilija Balčiūnaitė',
                  profile_photo_path: null,
                  profile_photo_focal_point: null,
                  pivot: {
                    id: 'pred-1',
                    start_date: '2023-07-01',
                    end_date: '2024-06-30',
                    additional_photo: null,
                    additional_photo_focal_point: null,
                  },
                  duty_name: 'Informacijos koordinatorius',
                  via_duty_id: 'duty-0',
                  cadences: [{ id: 'c-2023', ordinal: 1 }],
                },
              ],
              suggestedLinkDate: '2026-12-01',
            }
          : { events: [], predecessorTerms: [], suggestedLinkDate: '2026-12-01' },
        splitSuggestion: withHistory
          ? { institution: { id: 'institution-0', name: 'VU SA MIF biuras' }, date: '2024-07-01' }
          : null,
        responsibilities: { items: [] },
        files: [],
      };
    },
  }),
  title: 'Admin/People/Duty',
  component: ShowDuty,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const Vacant = meta.story();

/** Nobody holds it now: the last member and their last day are named. */
export const NobodyNow = meta.story({ tags: ['variant'], args: { state: 'lapsed' } });

/** An occupied duty with no former members yet. */
export const NoFormerMembers = meta.story({ args: { state: 'occupied' } });

/** Former members grouped into cadences, with a renamed duty and a predecessor. */
export const WithHistory = meta.story({ args: { state: 'history' } });

/** A duty held by someone chosen from another duty's members. */
export const ChosenFromAnotherDuty = meta.story({ args: { state: 'nested' } });

export const BaseDutyWithoutLink = meta.story({
  tags: ['variant'],
  args: { state: 'unlinkedBase' },
});

export const Archived = meta.story({ args: { state: 'archived' } });

export const Reader = meta.story({ args: { access: 'reader' } });
