import { useStorage } from '@vueuse/core';
import { nextTick, onScopeDispose, ref, shallowRef } from 'vue';
import { Awareness } from 'y-protocols/awareness';
import * as Y from 'yjs';

import { apiRequest } from '@/Composables/apiRequest';
import { ReverbYjsProvider } from '@/Composables/useYjsReverbProvider';

export type NotesSaveStatus = 'idle' | 'saving' | 'saved' | 'dirty';

export interface NotesParticipant {
  id: string;
  name: string;
  profile_photo_path?: string | null;
}

/** A student representative that can be @mentioned in the notes. */
export interface NotesMentionUser {
  id: string;
  name: string;
  profile_photo_path?: string | null;
}

interface CurrentUser {
  id: string | number;
  name: string;
}

const SAVE_DEBOUNCE_MS = 2000;
const HYDRATE_ORIGIN = 'hydrate';

/** Deterministic, pleasant cursor color from a user id. */
function colorForUser(id: string | number): string {
  const palette = [
    '#ef4444',
    '#f59e0b',
    '#10b981',
    '#3b82f6',
    '#8b5cf6',
    '#ec4899',
    '#14b8a6',
    '#f97316',
  ];
  const str = String(id);
  let hash = 0;
  for (let i = 0; i < str.length; i += 1) {
    hash = (hash * 31 + str.charCodeAt(i)) % palette.length;
  }
  return palette[Math.abs(hash)];
}

interface StoredNote {
  yjs_state?: string | null;
  notes_html?: string | null;
  version?: number | null;
  representatives?: NotesMentionUser[];
}

const BLOCK_XML_NODES = new Set([
  'paragraph',
  'heading',
  'listItem',
  'taskItem',
  'bulletList',
  'orderedList',
  'taskList',
]);

function extractXmlNodeText(node: Y.XmlElement | Y.XmlText | Y.XmlHook): string {
  if (node instanceof Y.XmlText) {
    const delta = node.toDelta() as Array<{ insert?: unknown }>;
    return delta.map((op) => (typeof op.insert === 'string' ? op.insert : '')).join('');
  }
  if (node instanceof Y.XmlElement) {
    if (node.nodeName === 'mention') {
      const label = node.getAttribute('label') ?? node.getAttribute('id');
      return typeof label === 'string' && label ? `@${label}` : '';
    }
    if (node.nodeName === 'hardBreak') {
      return '\n';
    }
    const children = node.toArray();
    const hasBlockChildren = children.some(
      (child) => child instanceof Y.XmlElement && BLOCK_XML_NODES.has(child.nodeName),
    );
    const parts = children.map((child) => extractXmlNodeText(child));
    return hasBlockChildren ? parts.filter(Boolean).join('\n') : parts.join('');
  }
  return '';
}

function extractXmlFragmentText(fragment: Y.XmlFragment): string {
  return fragment
    .toArray()
    .map((node) => extractXmlNodeText(node))
    .filter(Boolean)
    .join('\n');
}

export function useAgendaItemNotes(agendaItemId: string, currentUser: CurrentUser) {
  const doc = new Y.Doc();
  const awareness = new Awareness(doc);
  awareness.setLocalStateField('user', {
    name: currentUser.name,
    color: colorForUser(currentUser.id),
  });

  const draft = useStorage<string | null>(
    `agenda-note:${currentUser.id}:${agendaItemId}`,
    null,
    undefined,
    { flush: 'sync', writeDefaults: false },
  );
  const recoveredDraft = ref(draft.value ?? '');
  const recoveredAt = ref<number | null>(null);
  const recoveredText = ref('');
  if (recoveredDraft.value) {
    const preview = new Y.Doc();
    try {
      const snapshot = JSON.parse(recoveredDraft.value) as { state?: unknown; time?: unknown };
      if (typeof snapshot?.state !== 'string') {
        throw new Error('Invalid draft snapshot');
      }
      Y.applyUpdate(preview, base64ToBytes(snapshot.state));
      recoveredAt.value =
        typeof snapshot.time === 'number' && snapshot.time > 0 ? snapshot.time : null;
      recoveredText.value = extractXmlFragmentText(preview.getXmlFragment('default'));
    } catch {
      recoveredDraft.value = '';
      draft.value = null;
    } finally {
      preview.destroy();
    }
  }

  function draftHasUnsavedChanges(snapshotJson: string): boolean {
    const preview = new Y.Doc();
    try {
      const snapshot = JSON.parse(snapshotJson) as { state?: unknown };
      if (typeof snapshot?.state !== 'string') {
        return false;
      }
      Y.applyUpdate(preview, base64ToBytes(snapshot.state));
      const diff = Y.encodeStateAsUpdate(preview, Y.encodeStateVector(doc));
      // An empty Yjs v1 update encodes as two zero bytes (0 structs, 0 delete-set clients).
      return diff.length > 2 || diff[0] !== 0 || diff[1] !== 0;
    } catch {
      return false;
    } finally {
      preview.destroy();
    }
  }

  async function resolveDraft(restore: boolean): Promise<void> {
    if (!recoveredDraft.value) return;
    const snapshot = recoveredDraft.value;
    recoveredDraft.value = '';
    if (restore) {
      needsHtmlSync = true;
      await nextTick();
      const parsed = JSON.parse(snapshot) as { state: string };
      Y.applyUpdate(doc, base64ToBytes(parsed.state));
    }
    if (draft.value === snapshot) draft.value = null;
  }

  const provider = shallowRef<ReverbYjsProvider | null>(null);
  const participants = ref<NotesParticipant[]>([]);
  const connectionState = ref<'idle' | 'connecting' | 'connected' | 'error'>('idle');
  const saveStatus = ref<NotesSaveStatus>('idle');
  const isHydrating = ref(true);
  /** The stored notes could not be loaded; editing stays off so an empty doc cannot be saved over them. */
  const loadFailed = ref(false);
  /** Another tab wrote content this build cannot represent; nothing is saved until a reload. */
  const schemaMismatch = ref(false);
  const notesHtml = ref<string>('');
  const representatives = ref<NotesMentionUser[]>([]);

  // The mounted editor reports its current HTML here so we can store a snapshot
  // alongside the CRDT state.
  let currentHtml = '';
  let persistedHtml = '';
  let needsHtmlSync = false;
  const setHtml = (html: string) => {
    if (schemaMismatch.value) return;
    currentHtml = html;
    notesHtml.value = html;
    if (needsHtmlSync && html !== persistedHtml) {
      needsHtmlSync = false;
      scheduleSave();
    }
  };

  let saveTimer: ReturnType<typeof setTimeout> | null = null;
  let dirty = false;
  /** The stored version this doc last loaded or saved; null until a load succeeds. */
  let baseVersion: number | null = null;
  let saving = false;
  let saveAgain = false;
  let joinedChannel = false;
  let authoredSnapshot = '';
  let destroyed = false;

  function bytesToBase64(bytes: Uint8Array): string {
    let binary = '';
    const chunkSize = 0x8000;
    for (let i = 0; i < bytes.length; i += chunkSize) {
      binary += String.fromCharCode(...bytes.subarray(i, i + chunkSize));
    }
    return btoa(binary);
  }

  function base64ToBytes(base64: string): Uint8Array {
    const binary = atob(base64);
    const bytes = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i += 1) {
      bytes[i] = binary.charCodeAt(i);
    }
    return bytes;
  }

  /** Keepalive lets the versioned PUT outlive the page. */
  async function persist(opts: { keepalive?: boolean } = {}): Promise<void> {
    if (destroyed || schemaMismatch.value) {
      return;
    }
    if (saving && !opts.keepalive) {
      saveAgain = true;
      return;
    }
    const savingDraft = authoredSnapshot;
    const savingHtml = currentHtml;
    saving = true;
    saveStatus.value = 'saving';
    try {
      const result = await apiRequest<StoredNote>(
        route('api.v1.admin.agendaItems.note.update', agendaItemId),
        {
          method: 'PUT',
          keepalive: opts.keepalive ?? false,
          body: {
            yjs_state: bytesToBase64(Y.encodeStateAsUpdate(doc)),
            notes_html: savingHtml,
            base_version: baseVersion,
          },
        },
      );
      if (result.status === 409 && result.body !== null) {
        mergeStoredState(result.body as { data?: StoredNote });
        return;
      }
      if (result.ok && result.body !== null) {
        persistedHtml = savingHtml;
        dirty = authoredSnapshot !== savingDraft;
        if (!dirty && draft.value === savingDraft) draft.value = null;
        const version = result.data?.version;
        baseVersion = typeof version === 'number' ? version : baseVersion;
      }
      saveStatus.value = result.ok && result.body !== null ? 'saved' : 'dirty';
    } catch {
      saveStatus.value = 'dirty';
    } finally {
      saving = false;
      if (saveAgain && !destroyed) {
        saveAgain = false;
        void persist();
      }
    }
  }

  /** Someone saved since this doc's version: merge their state (a CRDT merge keeps both) and save the union. */
  function mergeStoredState(json: { data?: StoredNote }): void {
    const state = json?.data?.yjs_state;
    if (state) {
      Y.applyUpdate(doc, base64ToBytes(state), HYDRATE_ORIGIN);
    }
    baseVersion = json?.data?.version ?? baseVersion;
    scheduleSave();
  }

  function scheduleSave(): void {
    dirty = true;
    saveStatus.value = 'dirty';
    if (saveTimer) {
      clearTimeout(saveTimer);
    }
    if (schemaMismatch.value) return;
    saveTimer = setTimeout(() => void persist(), SAVE_DEBOUNCE_MS);
  }

  /** The local draft stays in storage and is offered again after the reload. */
  function reportSchemaMismatch(): void {
    schemaMismatch.value = true;
    if (saveTimer) {
      clearTimeout(saveTimer);
      saveTimer = null;
    }
  }

  /** Immediately flush any unsaved changes (navigation / unmount / tab hidden). */
  function flush(opts: { keepalive?: boolean } = {}): void {
    if (saveTimer) {
      clearTimeout(saveTimer);
      saveTimer = null;
    }
    if (dirty) {
      void persist(opts);
    }
  }

  // Only the client that authored a change persists it. Remote peer updates
  // (origin === provider) and the initial hydrate are skipped — the authoring
  // client's snapshot is authoritative and avoids a save-per-peer storm.
  const onLocalUpdate = (_update: Uint8Array, origin: unknown) => {
    if (origin === HYDRATE_ORIGIN || (provider.value && origin === provider.value)) {
      return;
    }
    authoredSnapshot = JSON.stringify({
      time: Date.now(),
      state: bytesToBase64(Y.encodeStateAsUpdate(doc)),
    });
    draft.value = authoredSnapshot;
    scheduleSave();
  };
  doc.on('update', onLocalUpdate);

  async function hydrate(): Promise<void> {
    isHydrating.value = true;
    loadFailed.value = false;
    try {
      const { ok, data, body } = await apiRequest<StoredNote>(
        route('api.v1.admin.agendaItems.note.show', agendaItemId),
      );
      if (ok && body !== null) {
        if (data?.yjs_state) {
          Y.applyUpdate(doc, base64ToBytes(data.yjs_state), HYDRATE_ORIGIN);
        }
        if (typeof data?.notes_html === 'string') {
          notesHtml.value = data.notes_html;
          currentHtml = data.notes_html;
          persistedHtml = data.notes_html;
        }
        if (Array.isArray(data?.representatives)) {
          representatives.value = data.representatives;
        }
        baseVersion = typeof data?.version === 'number' ? data.version : null;
        if (recoveredDraft.value && !draftHasUnsavedChanges(recoveredDraft.value)) {
          const snapshot = recoveredDraft.value;
          recoveredDraft.value = '';
          if (draft.value === snapshot) draft.value = null;
        }
      } else {
        loadFailed.value = true;
      }
    } catch {
      loadFailed.value = true;
    } finally {
      isHydrating.value = false;
    }
  }

  function syncParticipants(members: NotesParticipant[]): void {
    const unique = new Map<string, NotesParticipant>();
    members.forEach((member) => unique.set(String(member.id), member));
    participants.value = [...unique.values()];
  }

  async function connect(): Promise<void> {
    connectionState.value = 'connecting';
    try {
      const { initEcho } = await import('@/echo');
      const echo = initEcho();

      const channel = echo.join(`agenda-item-notes.${agendaItemId}`);

      joinedChannel = true;
      const reverbProvider = new ReverbYjsProvider(doc, channel, awareness);
      reverbProvider.connect();
      provider.value = reverbProvider;

      channel
        .here((members: NotesParticipant[]) => {
          syncParticipants(members);
          connectionState.value = 'connected';
          // Pull anything we are missing from peers already in the room.
          if (members.length > 1) {
            reverbProvider.requestSync();
          }
        })
        .joining((member: NotesParticipant) => {
          syncParticipants([...participants.value, member]);
        })
        .leaving((member: NotesParticipant) => {
          participants.value = participants.value.filter((p) => String(p.id) !== String(member.id));
        })
        .error(() => {
          connectionState.value = 'error';
        });
    } catch {
      connectionState.value = 'error';
    }
  }

  // Use keepalive so the save survives the page being torn down (tab close,
  // navigation, mobile backgrounding) — this is what closes the "edits in the
  // last debounce window are lost on close" gap, including when the sole editor
  // leaves a shared session.
  const onBeforeUnload = () => flush({ keepalive: true });
  const onVisibilityChange = () => {
    if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
      flush({ keepalive: true });
    }
  };
  if (typeof window !== 'undefined') {
    window.addEventListener('beforeunload', onBeforeUnload);
    document.addEventListener('visibilitychange', onVisibilityChange);
  }

  void hydrate();
  void connect();

  function destroy(): void {
    if (destroyed) {
      return;
    }
    // Persist while still "alive" — persist() bails once `destroyed` is set.
    flush({ keepalive: true });
    destroyed = true;
    if (typeof window !== 'undefined') {
      window.removeEventListener('beforeunload', onBeforeUnload);
      document.removeEventListener('visibilitychange', onVisibilityChange);
    }
    doc.off('update', onLocalUpdate);
    provider.value?.destroy();
    if (joinedChannel) {
      const echoPromise = import('@/echo');
      void echoPromise.then(({ getEcho }) => getEcho()?.leave(`agenda-item-notes.${agendaItemId}`));
    }
    doc.destroy();
  }

  onScopeDispose(destroy);

  return {
    doc,
    awareness,
    provider,
    participants,
    connectionState,
    saveStatus,
    isHydrating,
    loadFailed,
    schemaMismatch,
    reportSchemaMismatch,
    recoveredDraft,
    recoveredAt,
    recoveredText,
    resolveDraft,
    retryLoad: hydrate,
    notesHtml,
    representatives,
    currentUserColor: colorForUser(currentUser.id),
    setHtml,
    flush,
    destroy,
  };
}
