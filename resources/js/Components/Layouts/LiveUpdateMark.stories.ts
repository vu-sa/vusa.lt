import { Landmark } from '@lucide/vue';

import preview from '#storybook/preview';

import LiveUpdateMark from './LiveUpdateMark.vue';

const ona = { id: '1', name: 'Ona Petraitytė' };
const jonas = { id: '2', name: 'Jonas Jonaitis' };
const at = () => new Date().toISOString();

/** The mark in each of its states. To watch it on a page that someone else edits, open Record pages → Meeting, live changes. */
const meta = preview.meta({
  title: 'Admin UI/Shell/Live update mark',
  component: LiveUpdateMark,
  globals: { surface: 'admin' },
  args: {
    change: { actors: [ona], at: at(), tally: { added: 0, changed: 1, moved: 0, removed: 0 } },
  },
  render: (args) => ({
    components: { LiveUpdateMark, Landmark },
    setup: () => ({ args }),
    template: `
      <div>
        <p class="flex min-w-0 items-center gap-2 text-xs u-caps text-brand"><Landmark class="size-4 shrink-0" />Posėdis <LiveUpdateMark v-bind="args" /></p>
        <h1 class="mt-1.5 text-2xl u-display">Tarybos posėdis</h1>
      </div>`,
  }),
});

export default meta;

export const OnePerson = meta.story();

export const SeveralPeople = meta.story({
  tags: ['variant'],
  args: {
    change: {
      actors: [
        ona,
        jonas,
        { id: '3', name: 'Eglė Kazlauskaitė' },
        { id: '4', name: 'Marius Petrauskas' },
      ],
      at: at(),
    },
  },
});

/** ＋ added, pencil changed, arrows moved, − removed. */
export const AddedAndRemoved = meta.story({
  tags: ['variant'],
  args: {
    change: { actors: [ona], at: at(), tally: { added: 2, changed: 0, moved: 0, removed: 1 } },
  },
});

export const System = meta.story({ tags: ['variant'], args: { change: { actors: [], at: at() } } });

export const Waiting = meta.story({ args: { waiting: true } });

export const Deleted = meta.story({ args: { change: { actors: [ona], at: at(), deleted: true } } });

export const Quiet = meta.story({ args: { change: null } });
