import preview from '#storybook/preview';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';

import AttentionQueue from './AttentionQueue.vue';
import CoordinatorCard from './CoordinatorCard.vue';
import RecentlyEditedList from './RecentlyEditedList.vue';

const day = 24 * 60 * 60 * 1000;
const iso = (offset: number) => new Date(Date.now() + offset * day).toISOString();

const tasks = [
  { id: '1', name: 'Užpildyti darbotvarkę', due_date: iso(-3), is_overdue: true, taskable_type: 'meeting', taskable_id: 'm1', taskable: { id: 'm1', name: 'Senato posėdis' } },
  { id: '2', name: 'Patvirtinti rezervaciją', due_date: iso(2), is_overdue: false, taskable_type: 'reservation', taskable_id: 'r1', taskable: { id: 'r1', name: 'Projektorius' } },
  { id: '3', name: 'Fiksuoti posėdį', due_date: iso(20), is_overdue: false, taskable_type: 'institution', taskable_id: 'i1', taskable: { id: 'i1', name: 'VU MIF studentų atstovybė' } },
];

/** Pradžia (admin home) blocks: attention queue, coordinator contact card, and recently edited list. */
const meta = preview.meta({
  title: 'Admin/Pages/Home',
  component: AttentionQueue,
  subcomponents: { CoordinatorCard, RecentlyEditedList, OverviewSection },
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' }, layout: 'fullscreen' },
});

export default meta;

export const AttentionQueueWithTasks = meta.story({
  render: () => ({
    components: { AttentionQueue },
    setup() {
      const stats = { total: 3, overdue: 1, dueSoon: 1 };

      return { tasks, stats };
    },
    template: '<div class="max-w-3xl bg-background p-6 text-foreground"><AttentionQueue :tasks="tasks" :stats="stats" more-href="/mano/tasks" /></div>',
  }),
});

export const AttentionQueueEmpty = meta.story({
  render: () => ({
    components: { AttentionQueue },
    setup() {
      const stats = { total: 0, overdue: 0, dueSoon: 0 };

      return { stats };
    },
    template: '<div class="max-w-3xl bg-background p-6 text-foreground"><AttentionQueue :tasks="[]" :stats="stats" more-href="/mano/tasks" /></div>',
  }),
});

/** The heading follows the coordinator's gender, from their pronouns or else their name, and turns plural for several. */
export const Coordinators = meta.story({
  render: () => ({
    components: { CoordinatorCard },
    setup() {
      const jonas = { id: '1', name: 'Jonas Jonaitis', email: 'jonas@vusa.lt', profile_photo_path: null, duty: 'Padalinio koordinatorius', institutions: ['VU MIF studentų atstovybė'] };
      const ona = { id: '2', name: 'Ona Onaitė', email: 'ona@vusa.lt', profile_photo_path: null, duty: 'Padalinio koordinatorius', institutions: ['VU FLF studentų atstovybė'] };

      return { jonas, ona };
    },
    template: `
      <div class="grid max-w-5xl gap-8 bg-background p-6 text-foreground lg:grid-cols-3">
        <CoordinatorCard :coordinators="[jonas]" />
        <CoordinatorCard :coordinators="[ona]" />
        <CoordinatorCard :coordinators="[jonas, ona]" />
      </div>`,
  }),
});

export const CoordinatorAndRecent = meta.story({
  render: () => ({
    components: { CoordinatorCard, RecentlyEditedList, OverviewSection },
    setup() {
      const coordinator = { name: 'Jonas Jonaitis', email: 'jonas@vusa.lt', profile_photo_path: null, duty: 'Padalinio koordinatorius' };
      const records = [
        { type: 'meeting', id: 'm1', title: 'Senato posėdis', href: '/mano/meetings/m1', changed_at: iso(-0.1) },
        { type: 'institution', id: 'i1', title: 'VU MIF studentų atstovybė', href: '/mano/institutions/i1', changed_at: iso(-2) },
      ];

      return { coordinator, records };
    },
    template: `
      <div class="grid max-w-4xl gap-8 bg-background p-6 text-foreground lg:grid-cols-2">
        <CoordinatorCard :coordinators="[coordinator]" />
        <RecentlyEditedList :records="records" />
        <OverviewSection title="Artimiausi posėdžiai" empty empty-text="artimiausiu metu nieko nesuplanuota" />
      </div>`,
  }),
});

export const AttentionQueueDarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { surface: 'admin', theme: 'dark' },
  render: AttentionQueueWithTasks.input.render,
});
