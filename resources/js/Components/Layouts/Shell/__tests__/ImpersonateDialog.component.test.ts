import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import ImpersonateDialog from '@/Components/Layouts/Shell/ImpersonateDialog.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';
import { reloadDocument } from '@/Utils/reloadDocument';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Utils/reloadDocument', () => ({ reloadDocument: vi.fn() }));

const { stubGlobal, restoreGlobals } = scopedGlobals();
const fetchMock = vi.fn();
const respond = (body: unknown, status = 200) => ({
  ok: status < 300,
  status,
  json: async () => body,
});

const ona = {
  id: 'u1',
  name: 'Ona Dabartinė',
  email: 'ona@vusa.lt',
  current_duties: [
    { id: 'd1', name: 'Koordinatorė', institution: 'MIF SA' },
    { id: 'd2', name: 'Narė', institution: null },
  ],
};

async function searchFor(text: string) {
  const wrapper = mount(ImpersonateDialog, {
    props: { open: true },
    global: { stubs: commonStubs },
  });
  await wrapper.get('input').setValue(text);
  await vi.advanceTimersByTimeAsync(300);
  await flushPromises();

  return wrapper;
}

const pick = async (wrapper: Awaited<ReturnType<typeof searchFor>>) => {
  await wrapper
    .findAll('button')
    .find((button) => button.text().includes(ona.name))!
    .trigger('click');
  await flushPromises();
};

describe('ImpersonateDialog', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    vi.useFakeTimers();
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        app: { env: 'local' },
        auth: { user: { name: 'Admin', isSuperAdmin: true }, impersonating: null },
      }),
    );
    stubGlobal(
      'route',
      vi.fn((name: string) => `/routes/${name}`),
    );
    stubGlobal('fetch', fetchMock);
    fetchMock.mockResolvedValue(respond({ success: true, data: [ona] }));
  });

  afterEach(() => {
    vi.useRealTimers();
    restoreGlobals();
  });

  it("lists each result's current duties", async () => {
    const wrapper = await searchFor('Koord');

    expect(wrapper.findAll('[data-slot="impersonation-duty"]').map((duty) => duty.text())).toEqual([
      'Koordinatorė · MIF SA',
      'Narė',
    ]);
  });

  it('becomes the chosen member with a full reload', async () => {
    await pick(await searchFor('Ona'));

    expect(fetchMock).toHaveBeenLastCalledWith(
      '/routes/api.v1.admin.impersonate.start',
      expect.objectContaining({ method: 'POST' }),
    );
    expect(reloadDocument).toHaveBeenCalledOnce();
  });

  it('shows an API failure without reloading', async () => {
    const wrapper = await searchFor('Ona');
    fetchMock.mockResolvedValue(respond({ success: false, message: 'Could not start' }, 409));
    await pick(wrapper);

    expect(wrapper.get('[role="alert"]').text()).toBe('Could not start');
    expect(reloadDocument).not.toHaveBeenCalled();
  });
});
