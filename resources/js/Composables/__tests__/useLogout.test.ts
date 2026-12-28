import { router, usePage } from '@inertiajs/vue3';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, type EffectScope } from 'vue';

import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

import { useAdminSearch } from '../useAdminSearch';
import { useLogout } from '../useLogout';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

let scope: EffectScope;
let userId = 20000;
const config = () => ({
  headerKey: 'transport-key',
  collections: { institutions: { name: 'institutions', key: 'collection-key', hasAccess: true } },
  nodes: [{ host: 'typesense', port: 8108, protocol: 'http' }],
  expiresAt: Date.now() / 1000 + 900,
});

beforeEach(() => {
  scope = effectScope();
  vi.mocked(usePage).mockReturnValue(createMockPage({ auth: { user: { id: userId++ } } }));
  stubGlobal(
    'route',
    vi.fn((name: string) => `/${name}`),
  );
});

afterEach(() => {
  scope.stop();
});

it.each(['logout', 'logoutMicrosoft'] as const)(
  'clears shared search credentials when %s starts',
  async (action) => {
    stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, json: async () => config() }));
    const search = scope.run(() => useAdminSearch())!;
    await search.initialize();
    expect(search.config.value?.headerKey).toBe('transport-key');

    const leaving = useLogout()[action]();

    expect(search.config.value).toBeNull();
    expect(search.isReady.value).toBe(false);
    await leaving;
    expect(vi.mocked(router.post).mock.calls.at(-1)?.[0]).toBe(
      action === 'logout' ? '/logout' : '/logout.microsoft',
    );
  },
);

it('does not restore credentials from a request that finishes after logout', async () => {
  let resolve!: (response: { ok: boolean; json: () => Promise<ReturnType<typeof config>> }) => void;
  stubGlobal(
    'fetch',
    vi.fn(
      () =>
        new Promise((response) => {
          resolve = response;
        }),
    ),
  );
  const search = scope.run(() => useAdminSearch())!;
  const pending = search.initialize();
  const rejected = expect(pending).rejects.toMatchObject({ name: 'AbortError' });

  void useLogout().logoutMicrosoft();
  resolve({ ok: true, json: async () => config() });
  await rejected;

  expect(search.config.value).toBeNull();
});

describe('push on this device', () => {
  const stubSubscription = (getSubscription: () => Promise<unknown>) =>
    Object.defineProperty(navigator, 'serviceWorker', {
      value: { getRegistration: vi.fn().mockResolvedValue({ pushManager: { getSubscription } }) },
      configurable: true,
    });

  beforeEach(() => vi.mocked(router.post).mockClear());
  afterEach(() => {
    vi.useRealTimers();
    Reflect.deleteProperty(navigator, 'serviceWorker');
  });

  it.each(['logout', 'logoutMicrosoft'] as const)(
    '%s removes the subscription before signing out',
    async (action) => {
      const unsubscribe = vi.fn().mockResolvedValue(true);
      const fetchMock = vi.fn().mockImplementation(async () => {
        expect(router.post).not.toHaveBeenCalled();
        return new Response(JSON.stringify({ success: true }), { status: 200 });
      });
      stubGlobal('fetch', fetchMock);
      stubSubscription(async () => ({
        endpoint: 'https://fcm.googleapis.com/fcm/send/this',
        unsubscribe,
      }));

      await useLogout()[action]();

      expect(fetchMock.mock.calls[0]?.[1]).toMatchObject({ method: 'DELETE' });
      expect(fetchMock.mock.calls[0]?.[1].body).toContain('fcm/send/this');
      expect(unsubscribe).toHaveBeenCalledOnce();
      expect(router.post).toHaveBeenCalledOnce();
    },
  );

  it('signs out when the subscription cannot be removed', async () => {
    stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('offline')));
    stubSubscription(async () => ({
      endpoint: 'https://fcm.googleapis.com/x',
      unsubscribe: vi.fn().mockRejectedValue(new Error('no')),
    }));

    await useLogout().logout();

    expect(router.post).toHaveBeenCalledOnce();
  });

  it('signs out when the browser never answers', async () => {
    vi.useFakeTimers();
    stubSubscription(() => new Promise(() => undefined));

    const leaving = useLogout().logout();
    await vi.advanceTimersByTimeAsync(3000);
    await leaving;

    expect(router.post).toHaveBeenCalledOnce();
  });
});
