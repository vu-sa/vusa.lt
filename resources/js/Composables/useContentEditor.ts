import { router, usePage, type InertiaForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

import { apiRequest, type ApiResult } from '@/Composables/apiRequest';
import type { PageProps } from '@/Types/index';
import type { ImageData } from '@/Types/media';

import { recoveryStorage, type RecoveryCopy } from './contentEditorStorage';

export type ContentKind = 'pages' | 'news';
export interface ContentEditorData extends Record<string, unknown> {
  id?: number;
  title?: string;
  lang?: string;
  permalink?: string;
  tenant_id?: number | null;
  parent_id?: number | null;
  translated_parent_id?: number | null;
  is_active?: boolean;
  draft?: boolean;
  publish_time?: string | null;
  short?: string | null;
  image_media?: ImageData | null;
  highlights?: string[] | null;
  featured_image_media?: ImageData | null;
  meta_description?: string | null;
  tags?: number[];
  pairing_confirmation?: string;
  updated_at?: string;
  content_version?: string;
  other_lang_id?: number | null;
  content?: { parts: Array<{ id?: number; key?: string; [key: string]: unknown }> };
}

export function contentEditorRequestError(
  result: Pick<ApiResult<unknown>, 'status' | 'message' | 'body'>,
): string {
  if (result.status === 0) return `TypeError: ${result.message ?? 'Network error'}`;
  if (result.body === null) return 'SyntaxError: Unexpected end of JSON input';
  return result.message ?? `Request failed (${result.status})`;
}

export function editorSnapshot(data: Record<string, unknown>): ContentEditorData {
  const fields = [
    'id',
    'title',
    'permalink',
    'lang',
    'tenant_id',
    'parent_id',
    'is_active',
    'show_table_of_contents',
    'show_title',
    'show_breadcrumbs',
    'highlights',
    'featured_image_media',
    'meta_description',
    'draft',
    'publish_time',
    'short',
    'image_media',
    'tags',
    'other_lang_id',
    'pairing_confirmation',
    'content_version',
    'content',
  ];
  return JSON.parse(
    JSON.stringify(
      Object.fromEntries(fields.filter((key) => key in data).map((key) => [key, data[key]])),
    ),
  );
}

const isBlank = (value: unknown) =>
  value === null ||
  value === undefined ||
  value === '' ||
  (typeof value === 'object' && !Array.isArray(value) && Object.keys(value).length === 0);

function ordered(item: unknown): unknown {
  if (Array.isArray(item)) return item.map(ordered);
  if (item === null || typeof item !== 'object') return item;
  return Object.fromEntries(
    Object.entries(item)
      .map(([key, child]) => [key, ordered(child)] as const)
      .filter(([, child]) => !isBlank(child))
      .sort(([a], [b]) => a.localeCompare(b)),
  );
}

/** What an author would call the same content: key order, block keys, finished image conversions and null against '' do not count. */
function comparable(
  value: Record<string, unknown>,
  ignored: string[] = [],
): Record<string, unknown> {
  const copy = editorSnapshot(value);
  for (const field of ['content_version', 'pairing_confirmation', ...ignored]) delete copy[field];
  for (const field of ['featured_image_media', 'image_media']) {
    const image = copy[field];
    if (image && typeof image === 'object') {
      const { id, focal_point, alt, author } = image as Record<string, unknown>;
      copy[field] = { id, focal_point, alt, author };
    }
  }
  if (!copy.highlights?.length) delete copy.highlights;
  if (copy.content)
    copy.content.parts = copy.content.parts.map((part) => ({
      id: part.id,
      type: part.type,
      json_content: part.json_content,
      options: part.options,
    }));
  return ordered(copy) as Record<string, unknown>;
}

const sameContent = (a: Record<string, unknown>, b: Record<string, unknown>, ignored?: string[]) =>
  JSON.stringify(comparable(a, ignored)) === JSON.stringify(comparable(b, ignored));

/** The fields an author would recognise as different between two versions. */
export function changedFields(a: Record<string, unknown>, b: Record<string, unknown>): string[] {
  const [left, right] = [comparable(a), comparable(b)];
  // A new record's publish time is the moment its form opened, so it always differs.
  const ignored = left.id && right.id ? ['id'] : ['id', 'publish_time'];
  return Object.keys({ ...left, ...right }).filter(
    (key) => !ignored.includes(key) && JSON.stringify(left[key]) !== JSON.stringify(right[key]),
  );
}

function withHighlightsHtml(copy: RecoveryCopy): RecoveryCopy {
  const highlights = copy.snapshot.highlights as string[] | null | undefined;
  if (copy.highlights_html || !highlights?.length) return copy;
  const escape = (text: string) =>
    text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
  return { ...copy, snapshot: { ...copy.snapshot, highlights: highlights.map(escape) } };
}

export interface EditorCopy extends RecoveryCopy {
  /** `saved` is the version everyone else sees now, offered beside the author's own copies. */
  source: 'local' | 'server' | 'saved';
}

export function cloneTranslation(data: ContentEditorData): ContentEditorData {
  const copy = editorSnapshot(data);
  delete copy.id;
  delete copy.content_version;
  delete copy.permalink;
  delete copy.pairing_confirmation;
  copy.lang = data.lang === 'lt' ? 'en' : 'lt';
  copy.other_lang_id = data.id ?? null;
  copy.draft = true;
  copy.is_active = false;
  copy.parent_id = data.translated_parent_id ?? null;
  for (const part of copy.content?.parts ?? []) {
    delete part.id;
    part.key = crypto.randomUUID();
  }
  return copy;
}

/** The fields "copy the other language" fills in; everything else a new version inherits as settings. */
export const TRANSLATION_TEXT_FIELDS = [
  'title',
  'short',
  'meta_description',
  'highlights',
  'content',
] as const;

export function blankTranslation(data: ContentEditorData): ContentEditorData {
  const copy = cloneTranslation(data);
  const blank: ContentEditorData = {
    title: '',
    short: '',
    meta_description: '',
    highlights: [],
    content: {
      parts: [
        {
          type: 'tiptap',
          json_content: {},
          options: { is_active: true },
          key: crypto.randomUUID(),
        },
      ],
    },
  };
  for (const field of TRANSLATION_TEXT_FIELDS) {
    if (field in copy) Object.assign(copy, { [field]: blank[field] });
  }
  return copy;
}

export function useContentEditor<T extends Record<string, unknown>>(
  kind: ContentKind,
  form: InertiaForm<T>,
  options: {
    stay?: boolean;
    identity?: string;
    onSaved?: (data: ContentEditorData) => void | Promise<void>;
    /** Choices about the save itself, kept out of recovery copies. */ requestFields?: () => Record<
      string,
      unknown
    >;
  } = {},
) {
  const userId = usePage<PageProps>().props.auth?.user?.id ?? 'anonymous';
  const currentId = ref<number | undefined>(form.data().id as number | undefined);
  const pointer = `content-editor:${userId}:${kind}:new`;
  let identity =
    options.identity ??
    (currentId.value ? `record-${currentId.value}` : `new-${crypto.randomUUID()}`);
  if (!currentId.value && !options.identity) {
    try {
      identity = localStorage.getItem(pointer) ?? identity;
      localStorage.setItem(pointer, identity);
    } catch {
      /* Server recovery remains available when browser storage is blocked. */
    }
  }
  const storageKey = `${userId}:${kind}:${identity}`;
  const draftUrl = route('api.v1.admin.contentEditor.drafts.update', { kind, identity });
  /** Versions waiting for the author's choice; nothing can be saved until they pick one. */
  const copies = ref<EditorCopy[]>([]);
  /** The unsaved changes this form opened with, until they are saved or discarded. */
  const restored = ref<{ updated_at: string; fields: string[] } | null>(null);
  const ready = ref(false);
  const revision = ref(0);
  let draftId: number | undefined;
  const status = ref<
    'idle' | 'local' | 'syncing' | 'synced' | 'offline' | 'conflict' | 'unavailable'
  >('idle');
  /** The latest edits survive closing the page. */
  const copyKept = computed(() => ['local', 'syncing', 'synced'].includes(status.value));
  const saveError = ref('');
  const recordConflict = ref(false);
  let localTimer: ReturnType<typeof setTimeout> | undefined;
  let serverTimer: ReturnType<typeof setTimeout> | undefined;
  let syncing = false;
  let pendingSync: Promise<void> | undefined;
  let disposed = false;
  let baseline = JSON.stringify(editorSnapshot(form.data()));
  const savedRecord = ref(editorSnapshot(form.data()));
  const snapshot = () => editorSnapshot(form.data());
  const dirty = () => !sameContent(snapshot(), JSON.parse(baseline));

  function acknowledgePairing(data: ContentEditorData) {
    if (!sameContent(data, savedRecord.value, ['other_lang_id'])) return;
    const fields = { other_lang_id: data.other_lang_id, content_version: data.content_version };
    Object.assign(form, fields);
    form.defaults(fields as Partial<T>);
    baseline = JSON.stringify(editorSnapshot({ ...JSON.parse(baseline), ...fields }));
    savedRecord.value = data;
  }

  const liveCopy = (): EditorCopy => ({
    snapshot: snapshot(),
    updated_at: new Date().toISOString(),
    source: 'local',
  });

  function followDraft(draft?: { id?: number; revision?: number } | null) {
    revision.value = draft?.revision ?? 0;
    draftId = draft?.id;
  }

  /** Another device changed the server copy: the live edits stay a choice beside it. */
  function askAboutServerCopy(server?: (RecoveryCopy & { id?: number }) | null) {
    copies.value = [
      ...(dirty() ? [liveCopy()] : []),
      ...(server?.snapshot ? [{ ...server, source: 'server' as const }] : []),
    ];
    followDraft(server);
    ready.value = copies.value.length === 0;
    status.value = 'conflict';
  }

  async function localBackup() {
    if (!ready.value) return;
    try {
      if (!dirty()) {
        // Edits undone by hand must not come back the next time the form opens.
        await recoveryStorage(storageKey, 'delete');
        if (status.value === 'local') status.value = 'idle';
        return;
      }
      await recoveryStorage(storageKey, 'put', {
        snapshot: snapshot(),
        updated_at: new Date().toISOString(),
        revision: revision.value,
        draft_id: draftId,
        highlights_html: true,
      });
      if (status.value !== 'conflict') status.value = 'local';
    } catch {
      status.value = 'unavailable';
    }
  }

  function sync(): Promise<void> {
    if (pendingSync) return pendingSync;
    pendingSync = performSync().finally(() => {
      pendingSync = undefined;
    });
    return pendingSync;
  }

  /** Removes the server copy once the form matches the saved version again. */
  async function retireServerCopy() {
    if (revision.value === 0) return;
    const result = await apiRequest(draftUrl, {
      method: 'DELETE',
      body: { revision: revision.value },
    });
    if (result.status === 409 && result.body !== null)
      askAboutServerCopy((result.body as { data?: RecoveryCopy | null }).data);
    else if (result.ok && result.body !== null) {
      followDraft();
      restored.value = null;
      status.value = 'idle';
      if (dirty()) serverTimer = setTimeout(sync, 2000);
    } else status.value = 'offline';
  }

  async function performSync() {
    if (disposed || !ready.value || syncing || form.processing || status.value === 'conflict')
      return;
    syncing = true;
    if (!dirty()) {
      try {
        await retireServerCopy();
      } catch {
        status.value = 'offline';
      } finally {
        syncing = false;
      }
      return;
    }
    status.value = 'syncing';
    const sent = snapshot();
    try {
      const result = await apiRequest<RecoveryCopy & { id?: number; revision: number }>(draftUrl, {
        method: 'PUT',
        body: { snapshot: sent, revision: revision.value },
      });
      if (result.status === 409 && result.body !== null) {
        askAboutServerCopy((result.body as { data?: RecoveryCopy | null }).data);
      } else if (result.ok && result.data) {
        followDraft(result.data);
        status.value = 'synced';
        if (JSON.stringify(sent) !== JSON.stringify(snapshot()))
          serverTimer = setTimeout(sync, 2000);
      } else status.value = 'offline';
    } catch {
      status.value = 'offline';
    } finally {
      syncing = false;
    }
  }

  watch(
    () => form.data(),
    () => {
      if (!ready.value) return;
      clearTimeout(localTimer);
      clearTimeout(serverTimer);
      localTimer = setTimeout(localBackup, 300);
      serverTimer = setTimeout(sync, 2000);
    },
    { deep: true },
  );

  function fill(data: ContentEditorData) {
    // JSON drops undefined fields, so whatever the version lacks is cleared by hand.
    const missing = Object.keys(snapshot()).filter((key) => !(key in data));
    Object.assign(
      form,
      Object.fromEntries(missing.map((key) => [key, undefined])),
      JSON.parse(JSON.stringify(data)),
    );
    currentId.value = form.data().id as number | undefined;
    form.clearErrors();
    saveError.value = '';
    recordConflict.value = false;
    copies.value = [];
  }

  async function continueWith(copy: EditorCopy) {
    fill(copy.snapshot);
    restored.value = {
      updated_at: copy.updated_at,
      fields: changedFields(copy.snapshot, JSON.parse(baseline)),
    };
    ready.value = true;
    if (copy.source === 'server') {
      status.value = 'synced';
      return;
    }
    status.value = 'local';
    await localBackup();
    void sync();
  }

  async function restore(index: number) {
    const copy = copies.value[index];
    if (copy) await continueWith(copy);
  }

  /** Drops the author's unsaved changes and returns to the saved version. */
  async function discard() {
    if (form.processing) return;
    clearTimeout(localTimer);
    clearTimeout(serverTimer);
    const asked = copies.value.length;
    const wasReady = ready.value;
    ready.value = false;
    await pendingSync;
    // The pending autosave met a newer server copy, which the author has not seen yet.
    if (!asked && copies.value.length) return;
    try {
      const result = await apiRequest(draftUrl, {
        method: 'DELETE',
        body: { revision: revision.value },
      });
      if (!result.ok || result.body === null) {
        status.value = 'offline';
        ready.value = wasReady;
        return;
      }
      await recoveryStorage(storageKey, 'delete');
      const saved = copies.value.find((copy) => copy.source === 'saved')?.snapshot;
      if (saved) {
        baseline = JSON.stringify(editorSnapshot(saved));
        savedRecord.value = JSON.parse(baseline);
        form.defaults(JSON.parse(baseline));
      }
      fill(JSON.parse(baseline));
      followDraft();
      restored.value = null;
      ready.value = true;
      status.value = 'idle';
    } catch {
      status.value = 'offline';
      ready.value = wasReady;
    }
  }

  async function save(stay = options.stay ?? false) {
    if (form.processing || !ready.value) return;
    form.processing = true;
    clearTimeout(serverTimer);
    await pendingSync;
    if (!ready.value) {
      form.processing = false;
      return;
    }
    await localBackup();
    const sent = snapshot();
    form.clearErrors();
    saveError.value = '';
    recordConflict.value = false;
    try {
      const url = route(
        `api.v1.admin.contentEditor.${kind}.${currentId.value ? 'update' : 'store'}`,
        currentId.value ? { [kind === 'pages' ? 'page' : 'news']: currentId.value } : undefined,
      );
      const result = await apiRequest<ContentEditorData>(url, {
        method: currentId.value ? 'PATCH' : 'POST',
        body: { ...sent, ...options.requestFields?.() },
      });
      if (!result.ok || !result.data) {
        if (result.status === 422 && result.body !== null) {
          form.setError(
            Object.fromEntries(
              Object.entries(result.errors ?? {}).map(([key, value]) => [
                key,
                Array.isArray(value) ? value[0] : value,
              ]),
            ) as Partial<Record<keyof T, string>>,
          );
        }
        recordConflict.value = result.status === 409 && result.body !== null;
        saveError.value = contentEditorRequestError(result);
        await localBackup();
        return;
      }
      const saved = result.data;
      const unchanged = JSON.stringify(snapshot()) === JSON.stringify(sent);
      const committed = {
        ...sent,
        id: saved.id,
        content_version: saved.content_version,
        permalink: saved.permalink,
      };
      for (const field of ['image_media', 'featured_image_media'] as const) {
        if (!(field in sent) || !(field in saved)) continue;
        const live = form.data()[field] as ContentEditorData[typeof field];
        const original = sent[field];
        const canonical = saved[field];
        committed[field] = canonical;
        if (JSON.stringify(live) === JSON.stringify(original)) {
          Object.assign(form, { [field]: canonical });
        } else if (
          live &&
          original &&
          canonical &&
          live.id === original.id &&
          live.url === original.url
        ) {
          Object.assign(form, {
            [field]: {
              ...canonical,
              focal_point: live.focal_point,
              alt: live.alt,
              author: live.author,
            },
          });
        }
      }
      for (const savedPart of saved.content?.parts ?? []) {
        const part = form.data().content as ContentEditorData['content'];
        const live = part?.parts.find((p) =>
          savedPart.key ? p.key === savedPart.key : p.id === savedPart.id,
        );
        if (live) live.id = savedPart.id;
        const original = committed.content?.parts.find((p) =>
          savedPart.key ? p.key === savedPart.key : p.id === savedPart.id,
        );
        if (original) original.id = savedPart.id;
      }
      Object.assign(form, { id: saved.id, content_version: saved.content_version });
      if (form.data().permalink === sent.permalink)
        Object.assign(form, { permalink: saved.permalink });
      form.defaults(committed as Partial<T>);
      baseline = JSON.stringify(editorSnapshot(committed));
      currentId.value = saved.id;
      savedRecord.value = saved;
      restored.value = null;
      toast.success($t('common.saved'));
      await options.onSaved?.(saved);
      if (unchanged) {
        try {
          const cleanup = await apiRequest(draftUrl, {
            method: 'DELETE',
            body: { revision: revision.value },
          });
          if (cleanup.status === 409 && cleanup.body !== null) {
            askAboutServerCopy((cleanup.body as { data?: RecoveryCopy | null }).data);
          } else if (cleanup.ok && cleanup.body !== null) {
            followDraft();
            status.value = 'idle';
          } else status.value = 'offline';
        } catch {
          status.value = 'offline';
        }
        if (!dirty()) {
          try {
            await recoveryStorage(storageKey, 'delete');
          } catch {
            status.value = 'unavailable';
          }
        }
      }
      if (dirty()) await localBackup();
      if (!sent.id && !stay && !dirty()) {
        try {
          localStorage.removeItem(pointer);
        } catch {
          /* A blocked storage API must not turn a completed save into an error. */
        }
        form.defaults();
        const redirect = result.meta?.redirect_url;
        router.visit(typeof redirect === 'string' ? redirect : route(`${kind}.edit`, saved.id));
      }
    } catch (error) {
      saveError.value = String(error);
      await localBackup();
    } finally {
      form.processing = false;
      if (dirty()) void sync();
    }
  }

  async function loadCurrent() {
    if (!currentId.value) return;
    try {
      const result = await apiRequest<ContentEditorData & { updated_at: string }>(
        route('api.v1.admin.contentEditor.show', { kind, record: currentId.value }),
      );
      if (!result.ok || !result.data) {
        saveError.value = contentEditorRequestError(result);
        return;
      }
      const current = result.data;
      copies.value = [
        { snapshot: snapshot(), source: 'local', updated_at: new Date().toISOString() },
        { snapshot: editorSnapshot(current), source: 'saved', updated_at: current.updated_at },
      ];
      ready.value = false;
      // Choosing a copy acknowledges this exact server version; the user's body is retained.
      Object.assign(form, { content_version: current.content_version });
      copies.value[0].snapshot.content_version = current.content_version;
      recordConflict.value = false;
    } catch (error) {
      saveError.value = String(error);
    }
  }

  /** Continues the author's last unsaved changes, asking only when picking for them could lose something. */
  async function offerCopies(local?: RecoveryCopy, server?: RecoveryCopy & { id?: number }) {
    const typed = dirty() ? liveCopy() : undefined;
    const createdId =
      !currentId.value && [local, server].map((copy) => copy?.snapshot.id).find(Boolean);
    if (createdId) await openCreatedRecord(createdId as number);
    const opened = JSON.parse(baseline) as ContentEditorData;
    const found: EditorCopy[] = [];
    if (local && !sameContent(local.snapshot, opened)) found.push({ ...local, source: 'local' });
    if (server && !sameContent(server.snapshot, opened))
      found.push({ ...server, source: 'server' });
    if (found.length === 2) {
      if (sameContent(local!.snapshot, server!.snapshot)) found.shift();
      // A device copy made on top of the server copy already contains it.
      else if (local!.draft_id === server!.id && (local!.revision ?? 0) >= (server!.revision ?? 0))
        found.pop();
    }
    if (typed && found.length) found.unshift(typed);
    const outdated =
      Boolean(opened.id) &&
      found.some((copy) => copy.snapshot.content_version !== opened.content_version);
    if (outdated) {
      // Choosing a copy next to the saved version acknowledges that version.
      for (const copy of found)
        copy.snapshot = { ...copy.snapshot, content_version: opened.content_version };
      found.push({
        snapshot: opened,
        source: 'saved',
        updated_at: String(form.data().updated_at ?? ''),
      });
    }
    if (found.length === 1) {
      await continueWith(found[0]!);
      return;
    }
    copies.value = found;
    ready.value = found.length === 0;
    if (ready.value) {
      await localBackup();
      void sync();
    }
  }

  /** The first save went through while the author kept typing: "saved" now means that record, not the blank form. */
  async function openCreatedRecord(id: number) {
    try {
      const result = await apiRequest<ContentEditorData>(
        route('api.v1.admin.contentEditor.show', { kind, record: id }),
      );
      if (!result.ok || !result.data?.id) return;
      baseline = JSON.stringify(editorSnapshot(result.data));
      savedRecord.value = JSON.parse(baseline);
      form.defaults(JSON.parse(baseline));
    } catch {
      /* The copy still opens; only discarding falls back to the blank form. */
    }
  }

  const unload = (event: BeforeUnloadEvent) => {
    if (dirty()) {
      event.preventDefault();
      void localBackup();
    }
  };
  onMounted(async () => {
    window.addEventListener('online', sync);
    window.addEventListener('beforeunload', unload);
    let local: RecoveryCopy | undefined;
    try {
      local = await recoveryStorage(storageKey, 'get');
      if (local && Date.now() - new Date(local.updated_at).getTime() > 30 * 86400000) {
        await recoveryStorage(storageKey, 'delete');
        local = undefined;
      }
      if (local) local = withHighlightsHtml(local);
    } catch {
      status.value = 'unavailable';
    }
    let server: (RecoveryCopy & { id?: number }) | undefined;
    try {
      const result = await apiRequest<RecoveryCopy & { id?: number }>(draftUrl);
      if (result.ok && result.body !== null) {
        server = result.data?.snapshot ? result.data : undefined;
        followDraft(server);
      } else status.value = 'offline';
    } catch {
      status.value = 'offline';
    }
    await offerCopies(local, server);
  });
  onBeforeUnmount(() => {
    void localBackup();
    disposed = true;
    clearTimeout(localTimer);
    clearTimeout(serverTimer);
    window.removeEventListener('online', sync);
    window.removeEventListener('beforeunload', unload);
  });
  const saving = computed(() => form.processing);
  return {
    copies,
    restored,
    copyKept,
    ready,
    saving,
    status,
    saveError,
    recordConflict,
    restore,
    discard,
    save,
    loadCurrent,
    currentId,
    savedRecord,
    acknowledgePairing,
  };
}
