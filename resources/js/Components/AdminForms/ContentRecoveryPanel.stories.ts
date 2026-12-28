import { ref } from 'vue';

import preview from '#storybook/preview';
import { formStage } from '@/mocks/formStory';

import ContentRecoveryPanel from './ContentRecoveryPanel.vue';

const saved = {
  id: 1,
  title: 'Socialinės stipendijos',
  content: { parts: [] },
  updated_at: '2026-12-23T08:05:00Z',
};
const copy = (source: string, updated_at: string, changes: Record<string, unknown>) => ({
  source,
  updated_at,
  snapshot: { ...saved, ...changes },
});

/** Built inside the story: Storybook makes args reactive, which would unwrap the refs. */
const editor = (state: Record<string, unknown>) => ({
  ...Object.fromEntries(
    Object.entries({
      status: 'synced',
      saving: false,
      saveError: '',
      recordConflict: false,
      restored: null,
      copies: [],
      savedRecord: saved,
      ...state,
    }).map(([key, value]) => [key, ref(value)]),
  ),
  restore: () => {},
  discard: () => {},
  loadCurrent: () => {},
});

/** One box above the form for everything about unsaved changes; it shows nothing when all is well. */
const meta = preview.type<{ args: { state: Record<string, unknown> } }>().meta({
  title: 'Admin UI/Page layouts/Unsaved changes',
  component: ContentRecoveryPanel as unknown as new () => {
    $props: { state?: Record<string, unknown> };
  },
  globals: { surface: 'admin' },
  decorators: [
    () => ({ template: '<div class="max-w-2xl p-4 sm:p-6"><story /></div>' }),
    formStage(),
  ],
  render: (args) => ({
    components: { ContentRecoveryPanel },
    setup: () => ({ editor: editor(args.state) }),
    template: '<ContentRecoveryPanel :editor />',
  }),
});

export default meta;

export const Restored = meta.story({
  args: {
    state: { restored: { updated_at: '2026-12-24T12:16:00Z', fields: ['title', 'content'] } },
  },
});

/** The same article was edited on two devices. */
export const TwoCopies = meta.story({
  args: {
    state: {
      copies: [
        copy('local', '2026-12-24T12:16:00Z', { title: 'Socialinės stipendijos 2027' }),
        copy('server', '2026-12-24T11:40:00Z', { highlights: ['Prašymai iki rugsėjo 30 d.'] }),
      ],
    },
  },
});

/** A colleague saved the article after the copy was made. */
export const SavedVersionChanged = meta.story({
  args: {
    state: {
      copies: [
        copy('local', '2026-12-24T12:16:00Z', { title: 'Socialinės stipendijos 2027' }),
        copy('saved', '2026-12-24T12:30:00Z', {}),
      ],
    },
  },
});

export const Offline = meta.story({ args: { state: { status: 'offline' } } });

export const NoStorage = meta.story({ args: { state: { status: 'unavailable' } } });

export const SaveConflict = meta.story({
  args: { state: { recordConflict: true, saveError: 'Kažkas išsaugojo naujesnę versiją.' } },
});
