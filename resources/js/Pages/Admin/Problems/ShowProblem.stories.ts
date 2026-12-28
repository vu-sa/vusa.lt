import { expect, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';

import ShowProblem from './ShowProblem.vue';

/**
 * Representatives open this admin record to review a reported student problem and see its status, related work and discussion.
 * Use the problem form to edit the report itself.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowProblem, {
    states: { open: 'Open', in_progress: 'In progress', resolved: 'Resolved' },
    props: (args, title) => ({
      problem: {
        id: 'problem-1',
        title: { lt: title('Tvarkaraščiai paskelbiami per vėlai'), en: '' },
        description: { lt: '<p>Studentai negali laiku pasirinkti dalykų.</p>', en: '' },
        steps_taken: { lt: '', en: '' },
        solution: { lt: '', en: '' },
        status: args.state,
        occurred_at: '2025-09-01',
        resolved_at: args.state === 'resolved' ? '2026-03-01' : null,
        categories: [
          { id: 1, name: 'Procesai' },
          { id: 2, name: 'Studijų kokybė' },
        ],
        tenant: { id: 1, shortname: 'VU SA EVAF' },
        responsible_user: null,
        created_by: { id: 'user-1', name: 'Ona Onaitė' },
        institutions: [],
      },
      agendaItems: [],
      canUpdate: isEditor(args),
      canDelete: isEditor(args),
    }),
  }),
  title: 'Admin/Goals and problems/Problem',
  component: ShowProblem,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

/** The status is the control: an editor changes it right there. */
export const Open = meta.story();

export const InProgress = meta.story({ tags: ['variant'], args: { state: 'in_progress' } });

export const Resolved = meta.story({ tags: ['variant'], args: { state: 'resolved' } });

export const Reader = meta.story({ args: { access: 'reader' } });

export const FirstComment = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const add = await canvas.findByRole('button', { name: /pridėti komentarą/i });
    await userEvent.click(add);
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-slot="discussion-panel"]')).toBeVisible(),
    );
  },
});
