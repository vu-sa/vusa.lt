import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import StudyScopeSelect from '@/Components/AdminForms/StudyScopeSelect.vue';

import ImportReview from '../ImportReview.vue';
import type { ImportItem, ImportPreview } from '../types';
import { useImportDecisions } from '../useImportDecisions';

const item = (overrides: Partial<ImportItem> = {}): ImportItem => ({
  key: '6121CX001',
  state_code: '6121CX001',
  name: 'Chemija',
  name_en: 'Chemistry',
  degree: 'BA',
  tenant: 'VU SA CHGF',
  languages: ['lt'],
  language_note: null,
  restores: false,
  deregistered_on: null,
  changes: [],
  programs: [],
  ...overrides,
});

const preview = (overrides: Partial<ImportPreview> = {}): ImportPreview => ({
  fingerprint: 'abc',
  sources: {
    registry: { count: 2, latest_change: '2025-08-19' },
    admission: { count: 1, unmatched: [] },
  },
  undecided: [
    {
      id: 'p1',
      name: 'Informatika',
      degree: 'BA',
      tenant: 'VU SA MIF',
      terms_count: 3,
      current_terms_count: 0,
      candidates: ['6121BX004', '6211BX003'],
      parts: { state_codes: [], degrees: [], unrecognised: [] },
    },
  ],
  combined: [],
  new: [item()],
  changed: [],
  linked: [],
  deregistered: [],
  not_listed: [],
  unchanged_count: 4,
  tenants: [{ id: 7, name: 'VU SA TSPMI' }],
  official: [
    { state_code: '6121BX004', name: 'Informatika', degree: 'BA', tenant: null },
    { state_code: '6211BX003', name: 'Informatika', degree: 'MA', tenant: null },
  ],
  ...overrides,
});

const render = (data = preview()) => {
  const state = useImportDecisions(data);

  return { state, wrapper: mount(ImportReview, { props: { preview: data, state } }) };
};

const openGroup = async (wrapper: ReturnType<typeof render>['wrapper'], name: string) => {
  await wrapper.get(`[data-testid="import-group-${name}"] button`).trigger('click');
};

describe('ImportReview', () => {
  it('names the listed programmes that have no clear state code', async () => {
    const { wrapper } = render(
      preview({
        sources: {
          registry: null,
          admission: { count: 1, unmatched: ['Dalyko pedagogika: istorija'] },
        },
      }),
    );
    await openGroup(wrapper, 'unmatched');

    expect(wrapper.get('[data-testid="import-group-unmatched"]').text()).toContain(
      'Dalyko pedagogika: istorija',
    );
  });

  it('leaves an unclear programme undecided until someone links it', async () => {
    const { wrapper, state } = render();
    expect(state.undecidedCount.value).toBe(1);
    expect(state.payload().decisions).toEqual({});

    await wrapper.get('[data-testid="import-undecided"] select').setValue('link:6211BX003');

    expect(state.undecidedCount.value).toBe(0);
    expect(state.payload().decisions).toEqual({ p1: { action: 'link', state_code: '6211BX003' } });
  });

  it('clears a decision when the choice is taken back', async () => {
    const { wrapper, state } = render();
    const select = wrapper.get('[data-testid="import-undecided"] select');
    await select.setValue('retire');
    expect(state.appliedCount.value).toBe(2);
    await select.setValue('');

    expect(state.payload().decisions).toEqual({});
    expect(state.appliedCount.value).toBe(1);
  });

  it('sends an unticked programme as skipped', async () => {
    const { wrapper, state } = render();
    await openGroup(wrapper, 'new');
    await wrapper.get('[data-testid="import-item"] [role="checkbox"]').trigger('click');

    expect(state.payload().skipped).toEqual(['6121CX001']);
    expect(state.appliedCount.value).toBe(0);
  });

  it('asks for the language the list left unclear', async () => {
    const { wrapper, state } = render(
      preview({
        undecided: [],
        new: [item({ languages: null, language_note: 'vykdoma rusų k.' })],
      }),
    );
    expect(state.payload().languages).toEqual({});

    await wrapper.get('[data-testid="import-item"] [data-language="en"]').trigger('click');
    await wrapper.get('[data-testid="import-item"] [data-language="lt"]').trigger('click');

    expect(state.payload().languages).toEqual({ '6121CX001': ['lt', 'en'] });
  });

  it('holds back a new programme until its missing unit is chosen', async () => {
    const { wrapper, state } = render(preview({ undecided: [], new: [item({ tenant: null })] }));
    expect(state.appliedCount.value).toBe(0);

    await wrapper.get('[data-testid="import-item"] select').setValue('7');

    expect(state.appliedCount.value).toBe(1);
    expect(state.payload().tenants).toEqual({ '6121CX001': 7 });
  });

  it('splits a joined programme unless it is unticked', async () => {
    const joined = {
      key: 'split:p2',
      id: 'p2',
      name: 'Informatika/Magistrantai',
      tenant: null,
      terms_count: 2,
      current_terms_count: 0,
      state_codes: ['6121BX004'],
      degrees: ['MA'],
    };
    const { wrapper, state } = render(preview({ new: [], combined: [joined] }));
    expect(state.appliedCount.value).toBe(1);

    await openGroup(wrapper, 'combined');
    expect(wrapper.get('[data-testid="import-combined"]').text()).toContain('6121BX004');
    await wrapper.get('[data-testid="import-combined"] [role="checkbox"]').trigger('click');

    expect(state.payload().skipped).toEqual(['split:p2']);
    expect(state.appliedCount.value).toBe(0);
  });

  it('starts a manual split from the recognised parts and counts it once something is chosen', async () => {
    const program = {
      ...preview().undecided[0]!,
      parts: { state_codes: ['6121BX004'], degrees: [], unrecognised: ['Biofizika'] },
    };
    const { wrapper, state } = render(preview({ undecided: [program] }));
    expect(wrapper.get('[data-testid="import-undecided"]').text()).toContain('Biofizika');

    await wrapper.get('[data-testid="import-undecided"] select').setValue('split');
    expect(state.payload().decisions).toEqual({
      p1: { action: 'split', state_codes: ['6121BX004'], degrees: [] },
    });

    const select = wrapper.getComponent(StudyScopeSelect);
    select.vm.$emit('update:degrees', ['MA']);
    select.vm.$emit('update:programIds', []);
    expect(state.payload().decisions).toEqual({
      p1: { action: 'split', state_codes: [], degrees: ['MA'] },
    });

    select.vm.$emit('update:degrees', []);
    expect(state.payload().decisions).toEqual({});
    expect(state.undecidedCount.value).toBe(1);
  });

  it('hides groups with nothing in them', () => {
    const { wrapper } = render();

    expect(wrapper.find('[data-testid="import-group-changed"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="import-group-new"]').exists()).toBe(true);
  });
});
