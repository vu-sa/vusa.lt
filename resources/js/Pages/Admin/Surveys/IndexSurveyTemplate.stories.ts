import type { Component } from 'vue';

import preview from '#storybook/preview';
import { makeTemplateRow } from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import IndexSurveyTemplate from './IndexSurveyTemplate.vue';

type State = 'default' | 'empty' | 'trash' | 'reader';

const rows = [
  makeTemplateRow({
    id: 'tpl-1',
    name: 'Metinė dėstymo kokybės apklausa',
    category: 'Studijų kokybė',
    kind: 'survey',
    tenant: null,
    tenant_id: null,
    latest_version_number: 3,
    is_active: true,
  }),
  makeTemplateRow({
    id: 'tpl-2',
    name: 'Praktikos vertinimo skiltis',
    category: 'Praktika',
    kind: 'section',
    tenant: 'VU SA MIF',
    tenant_id: 2,
    latest_version_number: 1,
    is_active: true,
  }),
  makeTemplateRow({
    id: 'tpl-3',
    name: 'Pasitenkinimo Likerto klausimas',
    category: 'Bendri klausimai',
    kind: 'question',
    tenant: null,
    tenant_id: null,
    latest_version_number: null,
    is_active: false,
  }),
];

/** Admin list of reusable survey, section and question templates with kind quick filters. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'surveyTemplates.index' }),
  title: 'Admin/Surveys/Survey template list',
  component: IndexSurveyTemplate as Component,
  globals: { surface: 'admin' },
  argTypes: {
    state: { control: 'inline-radio', options: ['default', 'empty', 'trash', 'reader'] },
  },
  args: { state: 'default' },
  render: renderPage<{ state: State }>(IndexSurveyTemplate, {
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
        templates: {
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
        deletedCount: state === 'trash' ? 1 : 1,
        canCreate: state !== 'reader',
      };
    },
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Trash = meta.story({ args: { state: 'trash' } });
export const Phone = meta.story({ ...phoneStory });
