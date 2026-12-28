import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { knowledge, path, step } from '@/Features/Admin/Learning/__tests__/fixtures';
import ShowLearningPath from '@/Pages/Admin/Learning/ShowLearningPath.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { LearningImportance } from '@/Types/enums';

const openActionWindow = vi.hoisted(() => vi.fn());
vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useActionWindow', () => ({
  useActionWindow: () => ({ open: openActionWindow }),
}));
beforeEach(() => {
  vi.clearAllMocks();
  vi.mocked(usePage).mockReturnValue(createMockPage());
});

function render(
  data = path(),
  reading = { items: [] as ReturnType<typeof knowledge>[], selfLearned: [] as never[] },
) {
  return mount(ShowLearningPath, {
    props: { path: data, reading, coordinators: [] },
    global: { stubs: commonStubs },
  });
}

describe('ShowLearningPath', () => {
  it('opens the setup checklist while something is left and folds it when all is done', () => {
    const open = render();
    expect(open.get('[data-slot="learning-setup"]').text()).toContain('1/2');
    expect(open.findAll('[data-slot="learning-setup"] [data-step]')).toHaveLength(2);
    open.unmount();

    const data = path();
    data.setup = [step({ id: 'a', state: 'done' }), step({ id: 'b', state: 'skipped' })];
    const finished = render(data);
    expect(finished.get('[data-slot="learning-setup"]').text()).toContain('2/2');
    expect(finished.findAll('[data-slot="learning-setup"] [data-step]')).toHaveLength(0);
    finished.unmount();
  });

  it('gives every step with its own controls a way to them, and records a meeting in place', async () => {
    const data = path();
    data.stages[1]!.steps = [
      step({
        id: 'record',
        key: 'record_first_meeting',
        actionLabel: 'Fiksuoti',
        recordsMeeting: true,
      }),
    ];
    const wrapper = render(data);
    expect(
      wrapper.get('[data-step="setup-open"] [data-slot="learning-step-action"]').attributes('href'),
    ).toBe(route('learningSteps.show', 'setup-open'));
    await wrapper.get('[data-step="record"] [data-slot="learning-step-action"]').trigger('click');
    expect(openActionWindow).toHaveBeenCalledWith({ flow: 'meeting.create' });
    wrapper.unmount();
  });

  it('lists the assigned reading by importance with finished articles last', () => {
    const wrapper = render(path(), {
      items: [
        knowledge({ id: 'optional', importance: LearningImportance.Optional }),
        knowledge({ id: 'read', state: 'done', importance: LearningImportance.Essential }),
        knowledge({ id: 'unread', importance: LearningImportance.Essential }),
      ],
      selfLearned: [],
    });
    const reading = wrapper.get('[data-slot="learning-reading"]');
    expect(reading.findAll('[data-group]').map((group) => group.attributes('data-group'))).toEqual([
      'essential',
      'optional',
    ]);
    expect(reading.findAll('[data-step]').map((row) => row.attributes('data-step'))).toEqual([
      'unread',
      'read',
      'optional',
    ]);
    wrapper.unmount();
  });
});
