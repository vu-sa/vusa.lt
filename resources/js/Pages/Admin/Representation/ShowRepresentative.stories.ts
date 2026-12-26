import preview from '#storybook/preview';
import { dayAt } from '@/Pages/Admin/recordPageFixtures';
import { isEditor, recordPageMeta, type RecordPageStoryMeta, type RecordStoryArgs } from '@/Pages/Admin/recordPageStory';
import { InstitutionActivityStatus, LearningImportance, LearningStage, LearningStepKind } from '@/Types/enums';
import type { LearningPathData } from '@/Types/learning';

import ShowRepresentative from './ShowRepresentative.vue';

const termStart = dayAt(-30);
const path: LearningPathData = {
  currentStage: LearningStage.FirstMonths,
  termStart,
  stages: Object.values(LearningStage).map((stage): LearningPathData['stages'][number] => ({
    stage,
    steps: stage === LearningStage.FirstMonths
      ? [{
          id: 'step-1',
          key: null,
          isSystem: false,
          kind: LearningStepKind.Action,
          audienceLabel: 'Studentų atstovai',
          audienceNotes: [],
          stage,
          importance: LearningImportance.Essential,
          title: 'Susipažink su komiteto darbo tvarka',
          description: '',
          actionUrl: null,
          actionLabel: null,
          state: 'pending',
          autoCompleted: false,
          automaticallyTracked: false,
          completedAt: null,
          skippable: false,
          reviewedAt: null,
        }]
      : [],
  })),
  meetingPrep: [],
  knowledge: { essentialDone: 0, essentialTotal: 0, done: 0, total: 0, nextItem: null, priorityProgress: [] },
  totals: { essentialDone: 0, essentialTotal: 1, allDone: 0, allTotal: 1 },
};

/**
 * Coordinators open this admin record to review a student representative's institutions and learning progress.
 * Use the member record to administer their profile and duty assignments.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowRepresentative, {
    states: { attention: 'Needs attention', learning: 'Essential steps pending', fine: 'All good' },
    tabs: ['path'],
    props: (args, title) => ({
      rep: {
        id: 'user-1',
        name: title('Ona Onaitė'),
        email: 'ona@vusa.lt',
        photo: null,
        termStart,
        incoming: false,
        activity: 'month',
        institutions: [{ id: 'institution-1', name: 'VU Senatas', tenant: 'VU SA', status: args.state === 'attention' ? InstitutionActivityStatus.Overdue : InstitutionActivityStatus.Healthy, lastMeetingAt: dayAt(args.state === 'attention' ? -120 : -10), nextMeetingAt: null }],
        meetings: { recorded: 3, held: 4 },
        learning: args.state === 'learning' ? path.totals : null,
        attention: args.state === 'attention'
          ? { reason: 'institution_overdue', institution: 'VU Senatas' }
          : args.state === 'learning' ? { reason: 'essentials_not_started', institution: null } : null,
      },
      path: args.state === 'learning' ? path : null,
      tasks: { tasks_count: 4, overdue_tasks_count: 1, due_soon_tasks_count: 1 },
      canViewMember: isEditor(args),
    }),
  }),
  title: 'Admin/People/Representative',
  component: ShowRepresentative,
  tags: ['record-page', '!autodocs'],
} as RecordPageStoryMeta);

export default meta;

export const NeedsAttention = meta.story();

export const EssentialStepsPending = meta.story({ args: { state: 'learning', tab: 'path' } });

export const AllGood = meta.story({ args: { state: 'fine' } });
