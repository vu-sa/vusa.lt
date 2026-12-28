import { usePage } from '@inertiajs/vue3';
import { flushPromises } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';

import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { reloadDocument } from '@/Utils/reloadDocument';

import { useImpersonation } from '../useImpersonation';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Utils/reloadDocument', () => ({ reloadDocument: vi.fn() }));
vi.mock('vue-sonner', () => ({ toast: { error: vi.fn() } }));

const { stubGlobal, restoreGlobals } = scopedGlobals();
const fetchMock = vi.fn();
const respond = (body: unknown, status = 200) => ({
  ok: status < 300,
  status,
  json: async () => body,
});

const signIn = (
  env: string,
  isSuperAdmin: boolean,
  impersonating: { impersonator_name: string } | null = null,
) =>
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      app: { env },
      auth: { user: { name: 'Ona', isSuperAdmin }, impersonating },
    }),
  );

beforeEach(() => {
  vi.clearAllMocks();
  stubGlobal(
    'route',
    vi.fn((name: string) => `/routes/${name}`),
  );
  stubGlobal('fetch', fetchMock);
});
afterEach(restoreGlobals);

describe('useImpersonation', () => {
  it.each([
    { env: 'local', admin: true, impersonating: null, allowed: true },
    { env: 'staging', admin: true, impersonating: null, allowed: true },
    { env: 'production', admin: true, impersonating: null, allowed: false },
    { env: 'staging', admin: false, impersonating: null, allowed: false },
    { env: 'staging', admin: true, impersonating: { impersonator_name: 'Admin' }, allowed: false },
  ])(
    'is offered in $env to a super admin ($admin) who is not impersonating: $allowed',
    ({ env, admin, impersonating, allowed }) => {
      signIn(env, admin, impersonating);

      expect(useImpersonation().canImpersonate.value).toBe(allowed);
    },
  );

  it("returns with a full reload, so the persistent layout drops the member's state", async () => {
    signIn('staging', false, { impersonator_name: 'Admin' });
    fetchMock.mockResolvedValue(respond({ success: true }));

    await useImpersonation().stop();

    expect(fetchMock).toHaveBeenCalledWith(
      '/routes/api.v1.admin.impersonate.stop',
      expect.objectContaining({ method: 'POST' }),
    );
    expect(reloadDocument).toHaveBeenCalledOnce();
  });

  it('says why returning failed and stays on the page', async () => {
    signIn('staging', false, { impersonator_name: 'Admin' });
    fetchMock.mockResolvedValue(respond({ success: false, message: 'Could not return' }, 422));

    await useImpersonation().stop();
    await flushPromises();

    expect(toast.error).toHaveBeenCalledWith('Could not return');
    expect(reloadDocument).not.toHaveBeenCalled();
  });
});
