import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import IndexLearningStep from '@/Pages/Admin/Learning/IndexLearningStep.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';
import {
  LearningAudienceType,
  LearningImportance,
  LearningStage,
  LearningStepArea,
  LearningStepKind,
} from '@/Types/enums';
import type { LearningLibraryStep } from '@/Types/learning';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const originalUrl = window.location.href;
const steps: LearningLibraryStep[] = [
  {
    id: 'guide',
    title: 'Read the guide',
    kind: LearningStepKind.MeetingPrep,
    area: LearningStepArea.Representation,
    audiences: [
      {
        id: 'a1',
        type: LearningAudienceType.Everyone,
        label: 'Visi',
        stage: LearningStage.BeforeStart,
        importance: LearningImportance.Essential,
      },
    ],
    audienceTypes: [LearningAudienceType.Everyone],
    order: 0,
    isActive: true,
    canUpdate: false,
  },
  {
    id: 'action',
    title: 'Meet your team',
    kind: LearningStepKind.Action,
    area: LearningStepArea.Representation,
    audiences: [
      {
        id: 'a2',
        type: LearningAudienceType.InstitutionType,
        label: 'Taryba',
        stage: LearningStage.BeforeStart,
        importance: LearningImportance.Recommended,
      },
    ],
    audienceTypes: [LearningAudienceType.InstitutionType],
    order: 1,
    isActive: true,
    canUpdate: true,
  },
];

beforeEach(() => {
  stubGlobal('route', (name: string) => `/mocked/${name}`);
  localStorage.clear();
  window.history.replaceState({}, '', '/mano/learning/library?view=rows');
  vi.mocked(usePage).mockReturnValue({ ...createMockPage(), url: '/mano/learning/library' });
  stubGlobal('matchMedia', (query: string) => ({
    matches: query.includes('min-width'),
    media: query,
    onchange: null,
    addListener: vi.fn(),
    removeListener: vi.fn(),
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
    dispatchEvent: vi.fn(),
  }));
});

afterEach(() => {
  localStorage.clear();
  window.history.replaceState({}, '', originalUrl);
});

function render(canCreate = false) {
  return mount(IndexLearningStep, {
    props: { steps, canCreate },
    global: {
      stubs: {
        ...commonStubs,
        Sheet: commonStubs.Dialog,
        SheetContent: commonStubs.DialogContent,
        SheetHeader: commonStubs.DialogHeader,
        SheetTitle: commonStubs.DialogTitle,
        SheetDescription: commonStubs.DialogDescription,
      },
    },
  });
}

const rowTitles = (wrapper: ReturnType<typeof render>) =>
  wrapper.findAll('[data-slot="collection-row"]').map((row) => row.get('a').text());

describe('learning library', () => {
  it('offers only the main splits as quick filters', async () => {
    const wrapper = render();
    await flushPromises();
    expect(
      wrapper.findAll('[data-filter-id]').map((chip) => chip.attributes('data-filter-id')),
    ).toEqual(['kind:action', 'kind:meeting_prep']);
    wrapper.unmount();
  });

  it.each([
    ['kind', 'action', 'Meet your team'],
    ['kind', 'meeting_prep', 'Read the guide'],
  ])('narrows rows with the %s quick filter', async (field, value, title) => {
    const filter = `${field}:${value}`;
    const wrapper = render();
    await flushPromises();
    expect(wrapper.find('[data-slot=learning-tabs]').exists()).toBe(false);
    expect(rowTitles(wrapper)).toEqual(['Read the guide', 'Meet your team']);

    await wrapper.get(`[data-filter-id="${filter}"]`).trigger('click');
    expect(rowTitles(wrapper)).toEqual([title]);
    expect(wrapper.get(`[data-filter-id="${filter}"]`).attributes('aria-pressed')).toBe('true');
    expect(new URLSearchParams(window.location.search).get(field)).toBe(value);

    await wrapper.get(`[data-filter-id="${filter}"]`).trigger('click');
    expect(rowTitles(wrapper)).toEqual(['Read the guide', 'Meet your team']);
    wrapper.unmount();
  });

  it('lets the active chips clear filters', async () => {
    const wrapper = render();
    await flushPromises();
    await wrapper.get('[data-filter-id="kind:action"]').trigger('click');
    expect(rowTitles(wrapper)).toEqual(['Meet your team']);
    expect(new URLSearchParams(window.location.search).get('kind')).toBe('action');
    const clear = wrapper
      .get('[data-slot="collection-active-chips"]')
      .findAll('button')
      .find((button) => button.text() === 'Išvalyti visus');
    expect(clear).toBeDefined();
    await clear!.trigger('click');
    expect(rowTitles(wrapper)).toEqual(['Read the guide', 'Meet your team']);
    expect(window.location.search).not.toContain('repeat=');
    expect(window.location.search).not.toContain('kind=');
    wrapper.unmount();
  });

  it('offers reordering only when every step may be changed', async () => {
    const wrapper = render();
    expect(wrapper.find('[data-testid="reorder-steps"]').exists()).toBe(false);
    await wrapper.setProps({ steps: steps.map((step) => ({ ...step, canUpdate: true })) });
    expect(wrapper.find('[data-testid="reorder-steps"]').exists()).toBe(true);
    wrapper.unmount();
  });

  it('uses the controller permission prop for the creation action', async () => {
    const wrapper = render();
    expect(wrapper.find('[data-slot="collection-create-action"]').exists()).toBe(false);
    await wrapper.setProps({ canCreate: true });
    expect(wrapper.get('[data-slot="collection-create-action"]').attributes('href')).toContain(
      'learningSteps.create',
    );
    wrapper.unmount();
  });
});

it('shows only two audience labels plus a remainder and uses the highest importance', async () => {
  const wrapper = render();
  const base = steps[1]!;
  await wrapper.setProps({
    steps: [
      {
        ...base,
        audiences: [
          { ...base.audiences[0]!, label: 'Viena', importance: LearningImportance.Optional },
          {
            ...base.audiences[0]!,
            id: 'a3',
            label: 'Antra',
            importance: LearningImportance.Essential,
          },
          {
            ...base.audiences[0]!,
            id: 'a4',
            label: 'Trečia',
            importance: LearningImportance.Recommended,
          },
        ],
      },
    ],
  });
  await flushPromises();
  const row = wrapper.get('[data-slot="collection-row"]');
  expect(row.text()).toContain('Viena, Antra +1');
  expect(row.text()).not.toContain('Trečia');
  expect(row.text()).toContain('learning.importance.essential');
  wrapper.unmount();
});
