import { router, type InertiaForm } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, reactive } from 'vue';
import { toast } from 'vue-sonner';

import type { ApiRequestOptions, ApiResult } from '../apiRequest';
import {
  useContentEditor,
  blankTranslation,
  cloneTranslation,
  type ContentEditorData,
  type ContentKind,
} from '../useContentEditor';

const requests = vi.hoisted(() => ({
  get: vi.fn(),
  put: vi.fn(),
  delete: vi.fn(),
  save: vi.fn(),
}));
const storage = vi.hoisted(() => vi.fn());
vi.mock('../apiRequest', () => ({
  apiRequest: (url: string, options?: ApiRequestOptions) => {
    if (options?.method === 'PUT') return requests.put(url, options);
    if (options?.method === 'DELETE') return requests.delete(url, options);
    if (options?.method === 'PATCH' || options?.method === 'POST')
      return requests.save(url, options);
    return requests.get(url, options);
  },
}));
vi.mock('../contentEditorStorage', () => ({ recoveryStorage: storage }));
vi.mock('vue-sonner', () => ({ toast: { success: vi.fn() } }));
vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const wrappers: ReturnType<typeof mount>[] = [];
function session(
  data: ContentEditorData = {
    id: 1,
    title: 'Original',
    content_version: 'old',
    content: { parts: [] },
  },
  kind: ContentKind = 'pages',
  stay = true,
) {
  const state = reactive({ ...data, processing: false, errors: {} });
  const fields = [...new Set([...Object.keys(data), 'id', 'content_version', 'permalink'])];
  const form = Object.assign(state, {
    data: () =>
      Object.fromEntries(fields.map((field) => [field, state[field as keyof typeof state]])),
    defaults: vi.fn(),
    clearErrors: vi.fn(),
    setError: vi.fn(),
  }) as unknown as InertiaForm<ContentEditorData>;
  let editor!: ReturnType<typeof useContentEditor>;
  wrappers.push(
    mount(
      defineComponent({
        setup() {
          editor = useContentEditor(kind, form, { stay });
          return () => null;
        },
      }),
    ),
  );
  return {
    form,
    get editor() {
      return editor;
    },
  };
}

function success<T>(data: T, meta: Record<string, unknown> | null = null): ApiResult<T> {
  return {
    ok: true,
    status: 200,
    headers: null,
    data,
    body: { success: true, ...(data === null ? {} : { data }), ...(meta && { meta }) },
    message: null,
    errors: null,
    meta,
  };
}

function failure(
  status: number,
  message: string,
  errors: Record<string, string[]> | null = null,
): ApiResult<never> {
  return {
    ok: false,
    status,
    headers: null,
    data: null,
    body: status ? { message, errors } : null,
    message,
    errors,
    meta: null,
  };
}

beforeEach(() => {
  vi.clearAllMocks();
  localStorage.clear();
  requests.get.mockResolvedValue(success(null));
  requests.put.mockResolvedValue(success({ revision: 1 }));
  requests.delete.mockResolvedValue(success(null));
  storage.mockResolvedValue(undefined);
});
afterEach(() => {
  wrappers.splice(0).forEach((wrapper) => wrapper.unmount());
  vi.restoreAllMocks();
});

describe('content recovery and saves', () => {
  it.each(['news', 'pages'] as const)(
    'confirms each successful manual %s save once',
    async (kind) => {
      const active = session(undefined, kind);
      await flushPromises();
      active.form.title = 'Saved';
      requests.save.mockResolvedValue(success({ ...active.form.data(), content_version: 'new' }));

      await active.editor.save();

      expect(toast.success).toHaveBeenCalledExactlyOnceWith('common.saved');
      expect(active.form.content_version).toBe('new');
      await active.editor.save();
      expect(toast.success).toHaveBeenCalledTimes(2);
    },
  );

  it('does not confirm private recovery backups as manual saves', async () => {
    vi.useFakeTimers();
    try {
      const active = session();
      await flushPromises();
      active.form.title = 'Private edits';
      await flushPromises();

      await vi.advanceTimersByTimeAsync(2000);

      expect(requests.put).toHaveBeenCalled();
      expect(toast.success).not.toHaveBeenCalled();
    } finally {
      vi.useRealTimers();
    }
  });

  it('confirms the saved record even when recovery cleanup is unavailable', async () => {
    const active = session();
    await flushPromises();
    active.form.title = 'Saved';
    requests.save.mockResolvedValue(success({ ...active.form.data(), content_version: 'new' }));
    requests.delete.mockResolvedValue(failure(0, 'Offline'));

    await active.editor.save();

    expect(toast.success).toHaveBeenCalledExactlyOnceWith('common.saved');
    expect(active.editor.status.value).toBe('offline');
    expect(active.editor.saveError.value).toBe('');
  });

  it.each([409, 422])('does not confirm a save rejected with HTTP %s', async (status) => {
    const active = session();
    await flushPromises();
    active.form.title = 'Unsaved';
    requests.save.mockResolvedValue(failure(status, 'Save rejected', { title: ['Invalid title'] }));

    await active.editor.save();

    expect(toast.success).not.toHaveBeenCalled();
    expect(active.form.title).toBe('Unsaved');
    expect(active.form.content_version).toBe('old');
    expect(active.form.defaults).not.toHaveBeenCalled();
    expect(active.editor.recordConflict.value).toBe(status === 409);
    expect(active.editor.saveError.value).toBe('Save rejected');
    if (status === 422)
      expect(active.form.setError).toHaveBeenCalledWith({ title: 'Invalid title' });
  });

  it.each(['image_media', 'featured_image_media'] as const)(
    'uses the saved owned image id for %s on subsequent saves',
    async (field) => {
      const original = {
        id: 10,
        url: '/source.jpg',
        thumb: '/source.jpg',
        srcset: null,
        width: null,
        height: null,
        focal_point: null,
        alt: null,
        author: null,
      };
      const canonical = { ...original, id: 20, url: '/owned.jpg', thumb: '/owned.jpg' };
      const active = session({
        id: 1,
        title: 'Original',
        content_version: 'old',
        [field]: original,
        content: { parts: [] },
      });
      await flushPromises();
      requests.save.mockResolvedValue(
        success({ ...active.form.data(), content_version: 'new', [field]: canonical }),
      );
      await active.editor.save();
      expect(active.form[field]).toEqual(canonical);
      expect(active.form.defaults).toHaveBeenCalledWith(
        expect.objectContaining({ [field]: canonical }),
      );
      await active.editor.save();
      expect(requests.save).toHaveBeenLastCalledWith(
        expect.any(String),
        expect.objectContaining({ body: expect.objectContaining({ [field]: canonical }) }),
      );
    },
  );

  it.each(['metadata', 'replacement', 'removal'])(
    'preserves concurrent image %s while reconciling saved references',
    async (change) => {
      const original = {
        id: 10,
        url: '/source.jpg',
        thumb: '/source.jpg',
        srcset: null,
        width: null,
        height: null,
        focal_point: null,
        alt: null,
        author: null,
      };
      const canonical = { ...original, id: 20, url: '/owned.jpg', thumb: '/owned.jpg' };
      let finish!: (value: unknown) => void;
      requests.save.mockImplementation(
        () =>
          new Promise((resolve) => {
            finish = resolve;
          }),
      );
      const active = session({
        id: 1,
        title: 'Original',
        content_version: 'old',
        image_media: original,
        content: { parts: [] },
      });
      await flushPromises();
      const saving = active.editor.save();
      await flushPromises();
      const edited =
        change === 'metadata'
          ? { ...original, alt: 'New alt', focal_point: '20% 30%', author: 'New author' }
          : change === 'replacement'
            ? { ...original, id: 30, url: '/replacement.jpg' }
            : null;
      active.form.image_media = edited;
      finish(
        success({
          id: 1,
          title: 'Original',
          content_version: 'new',
          image_media: canonical,
          content: { parts: [] },
        }),
      );
      await saving;
      expect(active.form.image_media).toEqual(
        change === 'metadata'
          ? { ...canonical, alt: 'New alt', focal_point: '20% 30%', author: 'New author' }
          : edited,
      );
      expect(active.form.defaults).toHaveBeenCalledWith(
        expect.objectContaining({ image_media: canonical }),
      );
      expect(requests.delete).not.toHaveBeenCalled();
    },
  );

  it.each([
    ['server destination', { redirect_url: '/mano/pages' }, '/mano/pages'],
    ['older response', undefined, '/mocked-route/pages.edit'],
  ])('opens the %s after creating a page', async (_label, meta, destination) => {
    const active = session({ title: 'New page', content: { parts: [] } }, 'pages', false);
    await flushPromises();
    requests.save.mockResolvedValue(
      success({ id: 7, title: 'New page', content: { parts: [] } }, meta),
    );

    await active.editor.save();

    expect(router.visit).toHaveBeenCalledExactlyOnceWith(destination);
    expect(active.form.defaults).toHaveBeenLastCalledWith();
  });

  it('keeps an explicit in-place creation save in its current context', async () => {
    const active = session({ title: 'New page', content: { parts: [] } });
    await flushPromises();
    requests.save.mockResolvedValue(
      success(
        { id: 7, title: 'New page', content: { parts: [] } },
        { redirect_url: '/mano/pages' },
      ),
    );

    await active.editor.save();

    expect(router.visit).not.toHaveBeenCalled();
  });

  it('does not navigate away from changes typed while creation is saving', async () => {
    let finish!: (value: unknown) => void;
    const active = session({ title: 'New page', content: { parts: [] } }, 'pages', false);
    await flushPromises();
    requests.save.mockImplementation(
      () =>
        new Promise((resolve) => {
          finish = resolve;
        }),
    );
    const saving = active.editor.save();
    await flushPromises();
    active.form.title = 'Newer edits';
    finish(
      success(
        { id: 7, title: 'New page', content: { parts: [] } },
        { redirect_url: '/mano/pages' },
      ),
    );

    await saving;

    expect(router.visit).not.toHaveBeenCalled();
    expect(active.form.title).toBe('Newer edits');
  });

  it('opens a new editor when browser storage is blocked', async () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
      throw new DOMException('Blocked', 'SecurityError');
    });
    const active = session({ title: '', content: { parts: [] } });
    await flushPromises();
    expect(active.editor.ready.value).toBe(true);
    expect(requests.get).toHaveBeenCalled();
  });

  it('keeps edits and reports failure when the current record cannot be loaded', async () => {
    const active = session();
    await flushPromises();
    active.form.title = 'Still editing';
    requests.get.mockResolvedValue(failure(0, 'Offline'));
    await active.editor.loadCurrent();
    expect(active.form.title).toBe('Still editing');
    expect(active.form.content_version).toBe('old');
    expect(active.editor.saveError.value).toBe('TypeError: Offline');
  });

  const copy = (snapshot: ContentEditorData, revision = 0, draft = 1) => ({
    id: draft,
    draft_id: draft,
    snapshot: { id: 1, content_version: 'old', content: { parts: [] }, ...snapshot },
    updated_at: new Date().toISOString(),
    revision,
  });

  it.each([
    ['server', undefined, copy({ title: 'Server' }, 4), 'Server'],
    ['device', copy({ title: 'Device' }), null, 'Device'],
    [
      'device, made on top of the server copy',
      copy({ title: 'Device' }, 4),
      copy({ title: 'Server' }, 4),
      'Device',
    ],
  ])('continues the unsaved changes kept on the %s', async (_label, local, server, title) => {
    storage.mockResolvedValue(local);
    requests.get.mockResolvedValue(success(server));
    const active = session();
    await flushPromises();

    expect(active.form.title).toBe(title);
    expect(active.editor.ready.value).toBe(true);
    expect(active.editor.copies.value).toEqual([]);
    expect(active.editor.restored.value?.fields).toEqual(['title']);
  });

  it('asks when another device changed the server copy after this one', async () => {
    storage.mockResolvedValue(copy({ title: 'Device' }, 3));
    requests.get.mockResolvedValue(success(copy({ title: 'Server' }, 4)));
    const active = session();
    await flushPromises();

    expect(active.editor.copies.value.map(({ source }) => source)).toEqual(['local', 'server']);
    expect(active.form.title).toBe('Original');
    expect(active.editor.ready.value).toBe(false);
    expect(requests.put).not.toHaveBeenCalled();
  });

  it('asks when the server copy was replaced by a new one with a lower revision', async () => {
    storage.mockResolvedValue(copy({ title: 'Device' }, 5, 1));
    requests.get.mockResolvedValue(success(copy({ title: 'Server' }, 1, 2)));
    const active = session();
    await flushPromises();

    expect(active.editor.copies.value.map(({ source }) => source)).toEqual(['local', 'server']);
    expect(requests.put).not.toHaveBeenCalled();
  });

  it('keeps what was typed before the copies arrived as a choice', async () => {
    let arrive!: (value: unknown) => void;
    requests.get.mockImplementation(
      () =>
        new Promise((resolve) => {
          arrive = resolve;
        }),
    );
    const active = session();
    await flushPromises();
    active.form.title = 'Typed early';
    arrive(success(copy({ title: 'Server' }, 4)));
    await flushPromises();

    expect(active.form.title).toBe('Typed early');
    expect(active.editor.copies.value.map(({ snapshot }) => snapshot.title)).toEqual([
      'Typed early',
      'Server',
    ]);
  });

  it('forgets the copies once every edit is undone', async () => {
    vi.useFakeTimers();
    try {
      const active = session();
      await flushPromises();
      active.form.title = 'Changed';
      await flushPromises();
      await vi.advanceTimersByTimeAsync(2000);
      storage.mockClear();
      active.form.title = 'Original';
      await flushPromises();
      await vi.advanceTimersByTimeAsync(2000);

      expect(storage).toHaveBeenLastCalledWith(expect.any(String), 'delete');
      expect(requests.delete).toHaveBeenCalledWith(
        expect.any(String),
        expect.objectContaining({ body: { revision: 1 } }),
      );
      expect(active.editor.status.value).toBe('idle');
    } finally {
      vi.useRealTimers();
    }
  });

  it('does not discard while a save is running', async () => {
    let finish!: (value: unknown) => void;
    requests.get.mockResolvedValue(success(copy({ title: 'Server' }, 4)));
    requests.save.mockImplementation(
      () =>
        new Promise((resolve) => {
          finish = resolve;
        }),
    );
    const active = session();
    await flushPromises();
    const saving = active.editor.save();
    await flushPromises();

    await active.editor.discard();

    expect(active.form.title).toBe('Server');
    expect(requests.delete).not.toHaveBeenCalled();
    finish(success({ id: 1, title: 'Server', content_version: 'new', content: { parts: [] } }));
    await saving;
    expect(active.form.content_version).toBe('new');
  });

  it("keeps edits typed while a finished save meets another device's copy", async () => {
    let finish!: (value: unknown) => void;
    requests.delete.mockImplementation(
      () =>
        new Promise((resolve) => {
          finish = resolve;
        }),
    );
    const active = session();
    await flushPromises();
    active.form.title = 'Saved';
    requests.save.mockResolvedValue(
      success({ id: 1, title: 'Saved', content_version: 'new', content: { parts: [] } }),
    );
    const saving = active.editor.save();
    await flushPromises();
    active.form.title = 'Typed after';
    finish({ ...failure(409, 'Conflict'), body: { data: copy({ title: 'Other device' }, 2) } });
    await saving;

    expect(active.editor.copies.value.map(({ snapshot }) => snapshot.title)).toEqual([
      'Typed after',
      'Other device',
    ]);
  });

  it('reads the highlights of older device copies as plain text', async () => {
    storage.mockResolvedValue(copy({ title: 'Original', highlights: ['<b>A</b> & B'] }));
    const active = session({
      id: 1,
      title: 'Original',
      highlights: [],
      content_version: 'old',
      content: { parts: [] },
    });
    await flushPromises();

    expect(active.form.highlights).toEqual(['&lt;b&gt;A&lt;/b&gt; &amp; B']);
  });

  it('asks when someone saved a newer version, and saves the chosen copy over it', async () => {
    requests.get.mockResolvedValue(success(copy({ title: 'Mine', content_version: 'older' }, 4)));
    const active = session();
    await flushPromises();

    expect(active.editor.copies.value.map(({ source }) => source)).toEqual(['server', 'saved']);
    await active.editor.restore(0);
    expect(active.form.title).toBe('Mine');
    expect(active.form.content_version).toBe('old');
  });

  it('ignores a copy that differs only in key order, empty values and block keys', async () => {
    storage.mockResolvedValue({
      snapshot: {
        content: {
          parts: [
            {
              json_content: { b: 1, a: 2, overlay: { title: '' } },
              type: 'tiptap',
              id: 5,
              key: 'x',
            },
          ],
        },
        meta_description: null,
        title: 'Original',
        id: 1,
        content_version: 'old',
      },
      updated_at: new Date().toISOString(),
    });
    const active = session({
      id: 1,
      title: 'Original',
      meta_description: '',
      content_version: 'old',
      content: { parts: [{ id: 5, type: 'tiptap', json_content: { a: 2, b: 1 } }] },
    });
    await flushPromises();

    expect(active.editor.restored.value).toBeNull();
    expect(active.editor.ready.value).toBe(true);
  });

  it('returns to the saved version when the changes are discarded', async () => {
    requests.get.mockResolvedValue(success(copy({ title: 'Server', parent_id: 9 }, 4)));
    const active = session();
    await flushPromises();
    active.form.title = 'Typed afterwards';

    await active.editor.discard();

    expect(active.form.title).toBe('Original');
    expect(requests.delete).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({ body: { revision: 4 } }),
    );
    expect(storage).toHaveBeenCalledWith(expect.any(String), 'delete');
    expect(active.editor.restored.value).toBeNull();
    expect(active.editor.ready.value).toBe(true);
  });

  it('keeps the changes when discarding fails', async () => {
    requests.get.mockResolvedValue(success(copy({ title: 'Server' }, 4)));
    requests.delete.mockResolvedValue(failure(0, 'Offline'));
    const active = session();
    await flushPromises();

    await active.editor.discard();

    expect(active.form.title).toBe('Server');
    expect(active.editor.restored.value).not.toBeNull();
    expect(active.editor.ready.value).toBe(true);
  });

  it('preserves typing during a save and retains recovery for those newer changes', async () => {
    let finish!: (value: unknown) => void;
    requests.save.mockImplementation(
      () =>
        new Promise((resolve) => {
          finish = resolve;
        }),
    );
    const active = session();
    await flushPromises();
    active.form.title = 'Sent';
    const saving = active.editor.save();
    await flushPromises();
    active.form.title = 'Newer';
    finish(success({ id: 1, title: 'Sent', content_version: 'new', content: { parts: [] } }));
    await saving;
    expect(active.form.title).toBe('Newer');
    expect(toast.success).toHaveBeenCalledExactlyOnceWith('common.saved');
    expect(active.form.defaults).toHaveBeenCalledWith(expect.objectContaining({ title: 'Sent' }));
    expect(requests.delete).not.toHaveBeenCalled();
    expect(storage).toHaveBeenCalledWith(
      expect.any(String),
      'put',
      expect.objectContaining({ snapshot: expect.objectContaining({ title: 'Newer' }) }),
    );
  });

  it('keeps failed edits and does not change their saved baseline', async () => {
    requests.save.mockResolvedValue(failure(0, 'Offline'));
    const active = session();
    await flushPromises();
    active.form.title = 'Unfinished';
    await active.editor.save();
    expect(active.form.defaults).not.toHaveBeenCalled();
    expect(active.form.title).toBe('Unfinished');
    expect(requests.delete).not.toHaveBeenCalled();
    expect(active.editor.saveError.value).toContain('Offline');
    expect(toast.success).not.toHaveBeenCalled();
  });

  it('reconciles new block ids by their client key', async () => {
    const active = session({
      id: 1,
      title: 'Original',
      content_version: 'old',
      content: { parts: [{ key: 'new-block', type: 'tiptap', json_content: {} }] },
    });
    await flushPromises();
    active.form.title = 'Saved';
    requests.save.mockResolvedValue(
      success({
        id: 1,
        title: 'Saved',
        content_version: 'new',
        content: { parts: [{ id: 42, key: 'new-block' }] },
      }),
    );
    await active.editor.save();
    expect(active.form.content?.parts[0]?.id).toBe(42);
  });

  it('acknowledges a language link without clearing unsaved source edits', async () => {
    const active = session({
      id: 1,
      title: 'Original',
      content_version: 'old',
      other_lang_id: null,
      meta_description: '',
      highlights: [],
      content: { parts: [] },
    });
    await flushPromises();
    active.form.title = 'Still editing';
    active.editor.acknowledgePairing({
      id: 1,
      title: 'Original',
      content_version: 'paired',
      other_lang_id: 2,
      meta_description: null,
      highlights: null,
      content: { parts: [] },
    });
    expect(active.form.title).toBe('Still editing');
    expect(active.form.content_version).toBe('paired');
    expect(active.form.defaults).toHaveBeenCalledWith({
      content_version: 'paired',
      other_lang_id: 2,
    });
    active.editor.acknowledgePairing({
      id: 1,
      title: 'Someone else changed this',
      content_version: 'external',
      other_lang_id: 2,
      content: { parts: [] },
    });
    expect(active.form.content_version).toBe('paired');
  });

  it('acknowledges a language link after the image conversions finished', async () => {
    const image = {
      id: 9,
      url: '/uploads/media/9/photo.jpg',
      thumb: '/uploads/media/9/photo.jpg',
      srcset: null,
      focal_point: null,
      alt: null,
      author: 'Ona',
    };
    const active = session({
      id: 1,
      title: 'Original',
      content_version: 'old',
      other_lang_id: null,
      image_media: image,
      content: { parts: [] },
    });
    await flushPromises();
    active.editor.acknowledgePairing({
      id: 1,
      title: 'Original',
      content_version: 'paired',
      other_lang_id: 2,
      image_media: {
        ...image,
        thumb: '/uploads/media/9/conversions/photo-thumb.webp',
        srcset: '/uploads/media/9/conversions/photo-medium.webp 800w',
      },
      content: { parts: [] },
    });
    expect(active.form.content_version).toBe('paired');
  });

  it('updates an already-created record recovered through its creation form', async () => {
    storage.mockResolvedValue({
      snapshot: { id: 7, title: 'Recovered', content_version: 'saved', content: { parts: [] } },
      updated_at: new Date().toISOString(),
    });
    const active = session({
      id: undefined,
      title: '',
      content_version: undefined,
      content: { parts: [] },
    });
    await flushPromises();
    requests.save.mockResolvedValue(
      success({ id: 7, title: 'Recovered', content_version: 'next', content: { parts: [] } }),
    );
    await active.editor.save();
    expect(requests.save).toHaveBeenCalledWith(
      expect.any(String),
      expect.objectContaining({ method: 'PATCH' }),
    );
    expect(active.editor.currentId.value).toBe(7);
  });

  it('discards back to the saved record when its creation form is reopened', async () => {
    storage.mockResolvedValue(copy({ id: 7, title: 'Typed later', content_version: 'saved' }));
    requests.get
      .mockResolvedValueOnce(success(null))
      .mockResolvedValue(
        success({ id: 7, title: 'Created', content_version: 'saved', content: { parts: [] } }),
      );
    const active = session({
      id: undefined,
      title: '',
      content_version: undefined,
      content: { parts: [] },
    });
    await flushPromises();
    expect(active.form.title).toBe('Typed later');

    await active.editor.discard();

    expect(active.form.title).toBe('Created');
    expect(active.editor.currentId.value).toBe(7);
  });

  it('copies current translation content with fresh block identities and independent publication', () => {
    const source: ContentEditorData = {
      id: 9,
      title: 'Current text',
      lang: 'lt',
      is_active: true,
      content_version: 'old',
      tags: [4],
      image: '/cover.jpg',
      translated_parent_id: 5,
      content: {
        parts: [
          { id: 8, key: 'original', type: 'tiptap', json_content: { text: 'Unsaved edits' } },
        ],
      },
    };
    const copy = cloneTranslation(source);
    expect(copy).toMatchObject({
      title: 'Current text',
      lang: 'en',
      other_lang_id: 9,
      is_active: false,
      draft: true,
      tags: [4],
      parent_id: 5,
    });
    expect(copy.id).toBeUndefined();
    expect(copy.content?.parts[0]?.id).toBeUndefined();
    expect(copy.content?.parts[0]?.key).not.toBe('original');
    expect(copy.content?.parts[0]?.json_content).toEqual({ text: 'Unsaved edits' });
    expect(source.content?.parts[0]?.id).toBe(8);
  });

  it('starts a new language version blank while keeping the settings it inherits', () => {
    const cover = {
      id: 3,
      url: '/cover.webp',
      thumb: '/cover.webp',
      srcset: null,
      width: 1600,
      height: 900,
      focal_point: null,
      alt: null,
      author: null,
    };
    const source: ContentEditorData = {
      id: 9,
      title: 'Current text',
      lang: 'lt',
      draft: false,
      short: '<p>Intro</p>',
      highlights: ['One'],
      tags: [4],
      image_media: cover,
      content: { parts: [{ id: 8, type: 'tiptap', json_content: { text: 'Body' } }] },
    };
    const blank = blankTranslation(source);
    expect(blank).toMatchObject({
      title: '',
      short: '',
      highlights: [],
      lang: 'en',
      other_lang_id: 9,
      draft: true,
      tags: [4],
      image_media: cover,
    });
    expect(blank.content?.parts).toHaveLength(1);
    expect(blank.content?.parts[0]).toMatchObject({ type: 'tiptap', json_content: {} });
    expect('meta_description' in blank).toBe(false);
  });
});
