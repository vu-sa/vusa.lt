import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { Awareness, encodeAwarenessUpdate } from 'y-protocols/awareness';
import * as Y from 'yjs';

import preview from '#storybook/preview';
import { useStoryEcho } from '@/mocks/echo';
import { notesDoc } from '@/mocks/editorFixtures';
import type { ApiRoutes } from '@/mocks/emptyApi';
import { people } from '@/mocks/formFixtures';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';

import AgendaItemNotesSidebar from './AgendaItemNotesSidebar.vue';

const base64 = (bytes: Uint8Array) => btoa(String.fromCharCode(...bytes));
const state = () => base64(Y.encodeStateAsUpdate(notesDoc(true)));
const answered = (data: Record<string, unknown> = {}): ApiRoutes => ({
  'agendaItems.note': {
    data: { yjs_state: null, notes_html: null, version: 1, representatives: people, ...data },
  },
});

/** Notes an item's representatives write together beside it; nobody else sees them. The editor alone is under "Meeting notes". */
const meta = preview.meta({
  title: 'Admin/Meetings/Representative notes',
  component: AgendaItemNotesSidebar,
  globals: { surface: 'admin' },
  parameters: { controls: { disable: true }, docs: { story: { inline: false, height: '420px' } } },
  decorators: [formStage(), () => ({ template: '<div class="max-w-sm p-4"><story /></div>' })],
  args: { agendaItemId: 'item-2' },
  // A draft kept by one story would open the next one on the recovery screen.
  beforeEach: () => {
    Object.keys(localStorage)
      .filter((key) => key.startsWith('agenda-note:'))
      .forEach((key) => localStorage.removeItem(key));
  },
});

export default meta;

export const Empty = meta.story({ parameters: { apiRoutes: answered() } });

export const Written = meta.story({
  parameters: {
    apiRoutes: answered({ yjs_state: state(), notes_html: '<p>Paklausti dėl tvarkos.</p>' }),
  },
});

export const Loading = meta.story({ parameters: { apiRoutes: { 'agendaItems.note': 'pending' } } });

export const LoadFailed = meta.story({
  parameters: { apiRoutes: { 'agendaItems.note': 'failed' } },
  play: async ({ canvasElement }) => {
    await expect(await within(canvasElement).findByRole('alert')).toBeVisible();
  },
});

/** Text this browser kept because it was never saved. */
export const UnsavedDraft = meta.story({
  parameters: { apiRoutes: answered() },
  args: { agendaItemId: 'item-draft' },
  beforeEach: () => {
    const before = Storage.prototype.getItem;
    Storage.prototype.getItem = function getItem(key: string) {
      return /^agenda-note:.*:item-draft$/.test(key)
        ? JSON.stringify({ time: Date.UTC(2026, 10, 27, 12), state: state() })
        : before.call(this, key);
    };

    return () => {
      Storage.prototype.getItem = before;
    };
  },
  play: async ({ canvasElement }) => {
    await expect(
      await within(canvasElement).findByRole('button', { name: 'Sujungti su pastabomis' }),
    ).toBeVisible();
  },
});

export const LargerWindow = meta.story({
  parameters: {
    apiRoutes: answered({ yjs_state: state(), notes_html: '<p>Paklausti dėl tvarkos.</p>' }),
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    await userEvent.click(await within(canvasElement).findByTestId('notes-expand'));
    await waitFor(async () =>
      expect(await screen.findByRole('dialog', { name: /Atstovų pastabos/ })).toBeVisible(),
    );
  },
});

/** The room of an item a colleague has open too; their edits and cursor arrive as whispers. */
const sharedRoom = () => {
  const doc = notesDoc(true);
  const listeners = new Map<string, (data: Record<string, string>) => void>();
  const channel: Record<string, unknown> = {
    whisper: () => channel,
    listenForWhisper: (event: string, listener: (data: Record<string, string>) => void) => {
      listeners.set(event, listener);
      return channel;
    },
    stopListeningForWhisper: () => channel,
    here: (listener: (members: unknown[]) => void) => {
      listener(people);
      return channel;
    },
    joining: () => channel,
    leaving: () => channel,
    error: () => channel,
  };

  return {
    state: base64(Y.encodeStateAsUpdate(doc)),
    enter: () => useStoryEcho({ join: () => channel, leave: () => {} }),
    write(added: string) {
      const line = new Y.XmlElement('paragraph');
      const text = new Y.XmlText(added);
      line.insert(0, [text]);
      doc.getXmlFragment('default').insert(0, [line]);
      listeners.get('yjs-update')?.({ u: base64(Y.encodeStateAsUpdate(doc)) });

      const awareness = new Awareness(doc);
      const cursor = Y.relativePositionToJSON(
        Y.createRelativePositionFromTypeIndex(text, added.length),
      ) as unknown;
      awareness.setLocalState({
        user: { name: people[1]!.name, color: '#1d4ed8' },
        cursor: { anchor: cursor, head: cursor },
      });
      listeners.get('yjs-awareness')?.({
        a: base64(encodeAwarenessUpdate(awareness, [doc.clientID])),
      });
      awareness.destroy();
    },
  };
};
const room = sharedRoom();

/** Everyone in the item is shown above the notes, and what a colleague writes appears with their cursor. */
export const ColleagueWriting = meta.story({
  parameters: {
    apiRoutes: answered({ yjs_state: room.state, notes_html: '<p>Paklausti dėl tvarkos.</p>' }),
  },
  beforeEach: room.enter,
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await expect(await canvas.findByText('2 žiūri')).toBeVisible();
    await canvas.findByText('Stipendijų tvarka');
    room.write('Pakviesti dekaną');
    await expect(await canvas.findByText(/Pakviesti dekaną/)).toBeVisible();
    await waitFor(() =>
      expect(canvasElement.querySelector('.collaboration-carets__label')).toHaveTextContent(
        people[1]!.name,
      ),
    );
  },
});
