import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { resetOrnamentBadges } from '@/Features/Admin/Seasons/avatar/useOrnamentBadges';
import { createMockPage } from '@/tests/helpers/createMockPage';

import { provideAvatarStack } from '../avatarStack';
import UserAvatar from '../UserAvatar.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const inSeason = (season: unknown) =>
  vi.mocked(usePage).mockReturnValue(createMockPage({ season }) as ReturnType<typeof usePage>);
const badges = {
  7: { kind: 'bulb-vusa', color: '#bb061e', second_color: null, finish: 'plywood' },
};
const respond = () =>
  vi.mocked(fetch).mockResolvedValue(
    new Response(JSON.stringify({ success: true, data: badges }), {
      status: 200,
      headers: { 'Content-Type': 'application/json' },
    }),
  );

async function render(props: Record<string, unknown>, stacked = false) {
  const wrapper = mount(
    stacked
      ? defineComponent({
          setup: () => {
            provideAvatarStack();
            return () => h(UserAvatar, props);
          },
        })
      : defineComponent({ setup: () => () => h(UserAvatar, props) }),
  );
  await flushPromises();
  await vi.dynamicImportSettled();
  await flushPromises();
  return wrapper;
}

const hasBadge = (wrapper: ReturnType<typeof mount>) =>
  wrapper.find('[data-slot="avatar-ornament-badge"]').exists();

describe('UserAvatar ornament badge', () => {
  beforeEach(() => {
    resetOrnamentBadges();
    respond();
  });
  afterEach(() => vi.mocked(fetch).mockReset());

  it('shows the hung ornament on a single avatar in season', async () => {
    inSeason({ key: 'advent', year: 2026, treeLocked: false });
    const wrapper = await render({ user: { id: 7, name: 'Ieva' }, size: 40 });

    expect(hasBadge(wrapper)).toBe(true);
    expect(wrapper.get('[data-slot="avatar-ornament-badge"]').attributes('data-kind')).toBe(
      'bulb-vusa',
    );
  });

  it.each([
    ['small avatars', { user: { id: 7, name: 'Ieva' }, size: 24 }, false],
    ['avatars in a stack', { user: { id: 7, name: 'Ieva' }, size: 40 }, true],
    ['users without an id', { user: { name: 'Ieva' }, size: 40 }, false],
    ['someone who hung nothing', { user: { id: 8, name: 'Jonas' }, size: 40 }, false],
  ])('leaves out %s', async (_, props, stacked) => {
    inSeason({ key: 'advent', year: 2026, treeLocked: false });

    expect(hasBadge(await render(props, stacked))).toBe(false);
  });

  it('skips badge loading for an empty user id', async () => {
    inSeason({ key: 'advent', year: 2026, treeLocked: false });
    const wrapper = await render({ user: { id: '', name: 'Ieva' }, size: 40 });

    expect(hasBadge(wrapper)).toBe(false);
    expect(fetch).not.toHaveBeenCalled();
  });

  it('retries badge loading for the next avatar after a failed request', async () => {
    inSeason({ key: 'advent', year: 2026, treeLocked: false });
    vi.mocked(fetch).mockResolvedValueOnce(new Response(null, { status: 503 }));
    const first = await render({ user: { id: 7, name: 'Ieva' }, size: 40 });
    expect(hasBadge(first)).toBe(false);

    const next = await render({ user: { id: 7, name: 'Ieva' }, size: 40 });

    expect(fetch).toHaveBeenCalledTimes(2);
    expect(hasBadge(next)).toBe(true);
    expect(hasBadge(first)).toBe(true);
  });

  it('asks for nothing outside the season', async () => {
    inSeason(null);
    const wrapper = await render({ user: { id: 7, name: 'Ieva' }, size: 40 });

    expect(hasBadge(wrapper)).toBe(false);
    expect(fetch).not.toHaveBeenCalled();
  });
});
