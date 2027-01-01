import type { Component } from 'vue';

import preview from '#storybook/preview';
import type { SurveyRow } from '@/Features/Admin/Surveys';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';
import { SurveyStatus } from '@/Types/enums';

import IndexSurvey from './IndexSurvey.vue';

type State = 'default' | 'empty' | 'trash' | 'reader';

const statusOptions = [
  { value: SurveyStatus.Draft, label: 'Juodraštis' },
  { value: SurveyStatus.PendingApproval, label: 'Laukia patvirtinimo' },
  { value: SurveyStatus.Active, label: 'Vyksta' },
  { value: SurveyStatus.Closed, label: 'Pasibaigusi' },
];

const rows: SurveyRow[] = [
  {
    id: 'survey-1',
    name: 'Rudens semestro dėstymo kokybės apklausa',
    tenant_id: 1,
    tenant: 'VU SA MIF',
    author: 'Ona Onaitė',
    status: SurveyStatus.Active,
    question_count: 14,
    created_at: '2026-09-10T09:00:00Z',
    updated_at: '2026-09-15T09:05:00Z',
    deleted_at: null,
    can: { view: true, update: false, delete: false, restore: false, forceDelete: false },
  },
  {
    id: 'survey-2',
    name: 'Kuratorių mokymų grįžtamojo ryšio anketa',
    tenant_id: 2,
    tenant: 'VU SA',
    author: 'Ona Onaitė',
    status: SurveyStatus.PendingApproval,
    question_count: 8,
    created_at: '2026-09-18T11:30:00Z',
    updated_at: '2026-09-19T14:20:00Z',
    deleted_at: null,
    can: { view: true, update: false, delete: true, restore: false, forceDelete: false },
  },
  {
    id: 'survey-3',
    name: 'Studentų poilsio erdvių poreikių apklausa',
    tenant_id: 1,
    tenant: 'VU SA MIF',
    author: 'Jonas Jonaitis',
    status: SurveyStatus.Draft,
    question_count: 4,
    created_at: '2026-09-21T08:15:00Z',
    updated_at: '2026-09-21T08:15:00Z',
    deleted_at: null,
    can: { view: true, update: true, delete: true, restore: false, forceDelete: false },
  },
];

/** Admin list of student surveys with status quick filters, response counts and trash view. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'surveys.index' }),
  title: 'Admin/Surveys/Survey list',
  component: IndexSurvey as Component,
  globals: { surface: 'admin' },
  argTypes: {
    state: { control: 'inline-radio', options: ['default', 'empty', 'trash', 'reader'] },
  },
  args: { state: 'default' },
  render: renderPage<{ state: State }>(IndexSurvey, {
    props: ({ state }) => {
      const data =
        state === 'empty'
          ? []
          : state === 'trash'
            ? [
                {
                  ...rows[2]!,
                  deleted_at: '2026-09-22T10:00:00Z',
                  can: {
                    view: false,
                    update: false,
                    delete: false,
                    restore: true,
                    forceDelete: true,
                  },
                },
              ]
            : rows;

      return {
        surveys: {
          data,
          meta: {
            total: data.length,
            per_page: 25,
            current_page: 1,
            last_page: 1,
            from: data.length > 0 ? 1 : null,
            to: data.length > 0 ? data.length : null,
          },
        },
        showDeleted: state === 'trash',
        deletedCount: state === 'trash' ? 1 : 2,
        statusOptions,
        canCreate: state !== 'reader',
      };
    },
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Reader = meta.story({ args: { state: 'reader' } });
export const Phone = meta.story({ ...phoneStory });
