import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import LearningPathView from '../LearningPathView.vue';
import { path, step } from './fixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
beforeEach(() => vi.mocked(usePage).mockReturnValue(createMockPage()));

describe('LearningPathView', () => {
  it('shows every stage that has steps, with its rows and no disclosures', () => {
    const wrapper = mount(LearningPathView, {
      props: { path: path() },
      global: { stubs: commonStubs },
    });
    expect(wrapper.findAll('[data-stage]')).toHaveLength(3);
    expect(wrapper.get('[data-slot="current-stage"]').text()).toBe('learning.path.now');
    expect(wrapper.get('[data-slot="current-stage"]').attributes('aria-current')).toBe('step');
    expect(wrapper.findAll('details')).toHaveLength(0);
    expect(wrapper.findAll('[data-step]')).toHaveLength(3);
    expect(wrapper.text()).toContain('Pagrindas');
    expect(wrapper.text()).toContain('1/1');
    wrapper.unmount();
  });

  it('keeps meeting preparation a plain list without progress controls', () => {
    const wrapper = mount(LearningPathView, {
      props: { path: path() },
      global: { stubs: commonStubs },
    });
    const preparation = wrapper.get('[data-slot="meeting-prep"]');
    expect(preparation.text()).toContain('SPK');
    expect(preparation.text()).toContain('Read the agenda');
    expect(preparation.findAll('button, input')).toHaveLength(0);
    wrapper.unmount();
  });

  it('shows an empty state only when there are no steps and no setup list', async () => {
    const data = path();
    data.stages.forEach((stage) => {
      stage.steps = [];
    });
    const wrapper = mount(LearningPathView, {
      props: { path: { ...data, setup: [] } },
      global: { stubs: commonStubs },
    });
    expect(wrapper.get('[data-slot="empty-state"]').text()).toContain('learning.path.empty_title');
    await wrapper.setProps({ path: { ...data, setup: [step({ id: 'setup' })] } });
    expect(wrapper.find('[data-slot="empty-state"]').exists()).toBe(false);
    wrapper.unmount();
  });
});

it('starts with the first stage and ends with meeting preparation', () => {
  const data = path();
  data.meetingPrep[0]!.steps.push(step({ id: 'prep-two', title: 'Second preparation' }));
  const wrapper = mount(LearningPathView, {
    props: { path: data },
    global: { stubs: commonStubs },
  });
  const blocks = wrapper.findAll('[data-stage], [data-slot="meeting-prep"]');
  expect(blocks[0]!.attributes('data-stage')).toBe('before_start');
  expect(blocks.at(-1)!.attributes('data-slot')).toBe('meeting-prep');
  const prep = wrapper.get('[data-slot="meeting-prep"]');
  expect(prep.findAll('ol > li > span').map((number) => number.text())).toEqual(['1', '2']);
  wrapper.unmount();
});

it('groups task rows by audience in first-seen order', () => {
  const data = path();
  data.stages[0]!.steps = [
    step({ id: 'b-1', audienceLabel: 'B' }),
    step({ id: 'a', audienceLabel: 'A' }),
    step({ id: 'b-2', audienceLabel: 'B' }),
  ];
  const wrapper = mount(LearningPathView, {
    props: { path: data },
    global: { stubs: commonStubs },
  });
  const stage = wrapper.get('[data-stage="before_start"]');
  expect(stage.findAll('h3').map((heading) => heading.text())).toEqual(['B 0/2', 'A 0/1']);
  expect(stage.findAll('[data-step]').map((row) => row.attributes('data-step'))).toEqual([
    'b-1',
    'b-2',
    'a',
  ]);
  wrapper.unmount();
});
