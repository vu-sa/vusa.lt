import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import InstitutionReportScreen from '@/Components/ActionWindow/screens/InstitutionReportScreen.vue';
import {
  createActionWindowProvider,
  type ActionWindowContext,
} from '@/Composables/useActionWindow';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const lookup = vi.hoisted(() => ({
  abilities: { recordMeeting: true, reportActivity: true } as Record<string, boolean>,
  error: null as string | null,
  isFinished: true,
}));

vi.mock('@/Composables/useApi', async () => {
  const { ref: vueRef } = await import('vue');
  return {
    useApi: () => ({
      data: vueRef(lookup.error ? null : { 1: lookup.abilities }),
      error: vueRef(lookup.error),
      isFinished: vueRef(lookup.isFinished),
    }),
  };
});

const mountScreen = () => {
  let window!: ActionWindowContext;

  const wrapper = mount(
    defineComponent({
      setup() {
        window = createActionWindowProvider();
        window.open({ flow: 'institution.report', institution: { id: '1', name: 'VU SA MIF' } });
        return () => h(InstitutionReportScreen);
      },
    }),
    { global: { stubs: { ...commonStubs } } },
  );

  return { wrapper, window };
};

const choices = (wrapper: ReturnType<typeof mount>) =>
  wrapper.findAll('[data-slot="action-choice-button"]');

describe('InstitutionReportScreen.vue', () => {
  beforeEach(() => {
    Object.assign(lookup, {
      abilities: { recordMeeting: true, reportActivity: true },
      error: null,
      isFinished: true,
    });
  });

  it.each([
    ['recordMeeting', 'meeting.type'],
    ['reportActivity', 'checkin.until'],
  ])('offers only what the server allows (%s)', async (ability, screen) => {
    lookup.abilities = { [ability]: true };
    const { wrapper, window } = mountScreen();

    expect(choices(wrapper)).toHaveLength(1);
    await choices(wrapper)[0]!.trigger('click');
    expect(window.current.value.id).toBe(screen);
  });

  it('offers nothing before the server answers, or when neither is allowed', () => {
    lookup.isFinished = false;
    expect(choices(mountScreen().wrapper)).toHaveLength(0);

    Object.assign(lookup, { isFinished: true, abilities: {} });
    expect(choices(mountScreen().wrapper)).toHaveLength(0);
  });

  it('offers both when the check itself fails', () => {
    lookup.error = 'offline';
    expect(choices(mountScreen().wrapper)).toHaveLength(2);
  });

  it('opens on the report choice for the named institution', () => {
    const { wrapper, window } = mountScreen();

    expect(window.current.value.id).toBe('institution.report');
    expect(wrapper.text()).toContain('VU SA MIF');
  });

  it('records a meeting without asking for the institution again', async () => {
    const { wrapper, window } = mountScreen();

    await choices(wrapper)[0]!.trigger('click');

    expect(window.current.value.id).toBe('meeting.type');
  });

  it('marks a period without meetings', async () => {
    const { wrapper, window } = mountScreen();

    await choices(wrapper)[1]!.trigger('click');

    expect(window.current.value.id).toBe('checkin.until');
  });
});
