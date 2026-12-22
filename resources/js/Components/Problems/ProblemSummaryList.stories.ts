import preview from '#storybook/preview';

import ProblemSummaryList from './ProblemSummaryList.vue';
import type { ProblemSummary } from './ProblemSummaryList.vue';

const sampleProblems: ProblemSummary[] = [
  {
    id: '01J00000000000000000000001',
    title: 'Trūksta atsiskaitymo tvarkos aprašo daliai rudens semestro dalykų',
    status: 'open',
    occurred_at: '2026-03-14',
    resolved_at: null,
    tenant: { id: 3, shortname: 'VU SA MIF' },
    responsible_user: { id: 'u1', name: 'Ona Onaitė' },
  },
  {
    id: '01J00000000000000000000002',
    title: 'Auditorijų prieinamumas judėjimo negalią turintiems studentams',
    status: 'in_progress',
    occurred_at: '2026-02-20',
    resolved_at: null,
    tenant: { id: 1, shortname: 'VU SA' },
    responsible_user: { id: 'u2', name: 'Jonas Jonaitis' },
  },
  {
    id: '01J00000000000000000000003',
    title: 'Vėluojantys egzaminų įvertinimai po sesijos pabaigos',
    status: 'resolved',
    occurred_at: '2026-01-18',
    resolved_at: '2026-02-05',
    tenant: { id: 2, shortname: 'VU SA IF' },
    responsible_user: null,
  },
];

/** Compact list of problems rendered inside record tabs and preview panes. */
const meta = preview.meta({
  title: 'Admin/Features/ProblemSummaryList',
  component: ProblemSummaryList,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  argTypes: {
    frame: { control: 'inline-radio', options: ['rules', 'box', 'attached', 'panel'] },
  },
  args: {
    problems: sampleProblems,
    frame: 'box',
    removable: false,
  },
  render: args => ({
    components: { ProblemSummaryList },
    setup: () => ({ args }),
    template: '<div class="mx-auto max-w-2xl p-6"><ProblemSummaryList :problems="args.problems" :frame="args.frame" :removable="args.removable" /></div>',
  }),
});

export default meta;

export const Default = meta.story();

export const Rules = meta.story({
  args: {
    frame: 'rules',
  },
});

export const Removable = meta.story({
  args: {
    removable: true,
  },
});
