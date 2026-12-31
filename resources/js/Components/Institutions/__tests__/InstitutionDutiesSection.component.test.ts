import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach } from 'vite-plus/test';
import { ref } from 'vue';

import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs, stubPopover, stubPopoverContent } from '@/tests/stubs';
import type { UserWithPivot } from '@/Types/DutyAssignment';

import InstitutionDutiesSection from '../InstitutionDutiesSection.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useFeatureSpotlight', () => ({
  useFeatureSpotlight: () => ({
    isDismissed: ref(spotlightDismissed.value),
    dismiss: spotlightDismiss,
  }),
}));

const spotlightDismissed = vi.hoisted(() => ({ value: true }));
const spotlightDismiss = vi.hoisted(() => vi.fn());

vi.stubGlobal('route', (name?: string) =>
  name === undefined ? { current: () => false } : `/mocked/${name}`,
);

const stubs = {
  ...commonStubs,
  SpotlightPopover: {
    name: 'SpotlightPopover',
    props: ['isDismissed'],
    template: '<div data-testid="spotlight" :data-dismissed="isDismissed"><slot /></div>',
  },
  Popover: stubPopover,
  PopoverTrigger: { template: '<div><slot /></div>' },
  PopoverContent: stubPopoverContent,
  EmptyState: {
    props: ['title', 'actionLabel'],
    template:
      '<div data-testid="empty">{{ title }}<span v-if="actionLabel">{{ actionLabel }}</span></div>',
  },
};

const duties = [
  { id: 'a', name: 'Pirmininkas', current_users: [] },
  { id: 'b', name: 'Sekretorius', current_users: [] },
  { id: 'c', name: 'Iždininkas', current_users: [] },
];

const mountSection = (props: Record<string, unknown> = {}) =>
  mount(InstitutionDutiesSection, {
    props: { duties, institutionId: 'inst-1', canManage: true, ...props },
    global: { stubs },
  });

const button = (wrapper: ReturnType<typeof mount>, label: string) =>
  wrapper
    .findAll('button')
    .find((b) => b.text().includes(label) || b.attributes('aria-label')?.includes(label));

describe('InstitutionDutiesSection', () => {
  beforeEach(() => {
    vi.mocked(router.post).mockClear?.();
  });

  it('calls an empty duty vacant only while it is in use', () => {
    const wrapper = mountSection({
      duties: [duties[0], { ...duties[1], is_active: false }],
      canManage: false,
    });
    const rows = wrapper.findAll('[data-slot="institution-duty-row"]');

    expect(rows[0]!.text()).toContain('Neužimta');
    expect(rows[1]!.text()).not.toContain('Neužimta');
  });

  it('names the last member of an empty duty, in use or archived', () => {
    const last_members = [
      {
        id: 'u1',
        name: 'Rokas Urbonas',
        profile_photo_path: null,
        profile_photo_focal_point: null,
        end_date: '2024-11-04',
      },
    ];
    const wrapper = mountSection({
      duties: [
        { ...duties[0], last_members },
        { ...duties[1], is_active: false, last_members },
        duties[2],
      ],
      canManage: false,
    });
    const rows = wrapper.findAll('[data-slot="institution-duty-row"]');

    expect(rows[0]!.text()).toContain('Neužimta');
    expect(rows[0]!.get('[data-slot="last-duty-members"]').text()).toContain('Rokas Urbonas');
    expect(rows[1]!.get('[data-slot="last-duty-members"]').text()).toContain('Rokas Urbonas');
    expect(rows[2]!.find('[data-slot="last-duty-members"]').exists()).toBe(false);
  });

  it.each<{ names: string[]; overrides?: Partial<UserWithPivot>; fixed: string | null }>([
    { names: ['Rūta', 'Ona'], fixed: 'Pirmininkė' },
    { names: ['Jonas', 'Petras'], fixed: 'Pirmininkas' },
    { names: ['Rūta', 'Jonas'], fixed: null },
    { names: [], fixed: null },
    { names: ['Rūta', 'Alex'], fixed: null },
    { names: ['Rūta'], overrides: { duty_pronouns: { en: 'he/him' } }, fixed: 'Pirmininkas' },
    { names: ['Rūta'], overrides: { duty_pronouns: { lt: 'jie/jų' } }, fixed: null },
    {
      names: ['Rūta'],
      overrides: { pivot: { id: 'term-1', use_original_duty_name: true } },
      fixed: null,
    },
  ])('renders the titles for $names using the current holders', ({ names, overrides, fixed }) => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' } }));
    const current_users = names.map((name, index) => ({ id: String(index), name, ...overrides }));
    const wrapper = mountSection({ duties: [{ id: 'a', name: 'Pirmininkas', current_users }] });
    const title = wrapper.get('[data-collection-open]');

    expect(title.find('[data-testid="duty-gender-pair"]').exists()).toBe(fixed === null);
    if (fixed) {
      expect(title.text()).toBe(fixed);
      expect(title.attributes('title')).toBe(fixed);
    }
  });

  it('shows the English duty title as written', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'en' } }));
    const wrapper = mountSection({
      duties: [
        {
          id: 'a',
          name: { lt: 'Pirmininkas', en: 'Chair' },
          current_users: [{ id: '1', name: 'Rūta' }],
        },
      ],
    });

    expect(wrapper.get('[data-collection-open]').text()).toBe('Chair');
    expect(wrapper.find('[data-testid="duty-gender-pair"]').exists()).toBe(false);
  });

  it('lists the duties and offers to create the first one when there are none', () => {
    expect(mountSection().findAll('[data-slot="institution-duty-row"]')).toHaveLength(3);

    const empty = mountSection({ duties: [], canCreate: true });
    expect(empty.find('[data-testid="empty"]').exists()).toBe(true);
    expect(empty.text()).toContain('Sukurti pirmą pareigybę');
  });

  it('hides ordering, creating and assigning from someone who may not update the institution', () => {
    const wrapper = mountSection({ canManage: false });

    expect(button(wrapper, 'Keisti tvarką')).toBeUndefined();
    expect(wrapper.text()).not.toContain('entity_actions.new:duty');
    expect(wrapper.text()).not.toContain('Pridėti asmenį');
  });

  it('says how full a duty is and where to write, but not the institution it belongs to', () => {
    const wrapper = mountSection({
      duties: [
        {
          id: 'a',
          name: 'Pirmininkas',
          email: 'pirm@vusa.lt',
          places_to_occupy: 2,
          current_users: [
            { id: 'u1', name: 'Rūta', pivot: { id: 't1', start_date: '2025-09-01' } },
          ],
        },
        { id: 'b', name: 'Sekretorius', current_users: [] },
      ],
    });
    const rows = wrapper.findAll('[data-slot="institution-duty-row"]');

    expect(rows[0]!.text()).toContain('Užimta :count iš :places');
    expect(rows[0]!.text()).toContain('pirm@vusa.lt');
    expect(rows[1]!.find('.text-status-attention').text()).toBe('Neužimta');
  });

  it('names whoever starts next, also on a vacant duty', () => {
    const next = (id: string, name: string, start_date: string) => ({
      id,
      name,
      pivot: { id: `t-${id}`, start_date },
    });
    const wrapper = mountSection({
      duties: [
        {
          id: 'a',
          name: 'Pirmininkas',
          current_users: [],
          upcoming_users: [next('1', 'Rūta', '2027-07-01'), next('2', 'Jonas', '2028-07-01')],
        },
        { id: 'b', name: 'Sekretorius', current_users: [], upcoming_users: [] },
      ],
    });
    const rows = wrapper.findAll('[data-slot="institution-duty-row"]');

    expect(rows[0]!.text()).toContain('dutiables.next_holders');
    expect(rows[1]!.text()).not.toContain('dutiables.next_holders');
  });

  it("edits a holder's term from the avatars and assigns from the row", async () => {
    const holder = { id: 'u1', name: 'Rūta', pivot: { id: 't1', start_date: '2025-09-01' } };
    const wrapper = mountSection({
      duties: [{ id: 'a', name: 'Pirmininkas', current_users: [holder] }],
    });

    await wrapper.get('[data-slot="duty-holders-trigger"]').trigger('click');
    await button(wrapper, 'entity_actions.edit:dutiable')!.trigger('click');
    expect(wrapper.emitted('edit-term')?.[0]).toEqual([
      expect.objectContaining({ id: 'a' }),
      holder,
    ]);

    await wrapper.get('[data-slot="institution-duty-row"] [data-action="assign"]').trigger('click');
    expect(wrapper.emitted('assign')?.[0]).toEqual([expect.objectContaining({ id: 'a' })]);
  });

  it('does not offer ordering for a single duty', () => {
    expect(button(mountSection({ duties: [duties[0]] }), 'Keisti tvarką')).toBeUndefined();
  });

  it('moves a duty with the arrow buttons and only enables saving once the order changed', async () => {
    const wrapper = mountSection();

    await button(wrapper, 'Keisti tvarką')!.trigger('click');
    expect(button(wrapper, 'Išsaugoti tvarką')!.attributes('disabled')).toBeDefined();

    await wrapper
      .find('[data-key="b"]')
      .findAll('button')
      .find((b) => b.attributes('aria-label') === 'Perkelti aukščiau')!
      .trigger('click');

    expect(wrapper.findAll('[data-key]').map((row) => row.attributes('data-key'))).toEqual([
      'b',
      'a',
      'c',
    ]);
    expect(button(wrapper, 'Išsaugoti tvarką')!.attributes('disabled')).toBeUndefined();
  });

  it('cannot move the first duty up or the last one down', async () => {
    const wrapper = mountSection();
    await button(wrapper, 'Keisti tvarką')!.trigger('click');

    const up = wrapper
      .find('[data-key="a"]')
      .findAll('button')
      .find((b) => b.attributes('aria-label') === 'Perkelti aukščiau')!;
    const down = wrapper
      .find('[data-key="c"]')
      .findAll('button')
      .find((b) => b.attributes('aria-label') === 'Perkelti žemiau')!;

    expect(up.attributes('disabled')).toBeDefined();
    expect(down.attributes('disabled')).toBeDefined();
  });

  it('saves the new order as id + position to the reorder route', async () => {
    const wrapper = mountSection();

    await button(wrapper, 'Keisti tvarką')!.trigger('click');
    await wrapper
      .find('[data-key="a"]')
      .findAll('button')
      .find((b) => b.attributes('aria-label') === 'Perkelti žemiau')!
      .trigger('click');
    await button(wrapper, 'Išsaugoti tvarką')!.trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/mocked/institutions.reorderDuties',
      {
        duties: [
          { id: 'b', order: 0 },
          { id: 'a', order: 1 },
          { id: 'c', order: 2 },
        ],
      },
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('leaves order mode without saving when cancelled', async () => {
    const wrapper = mountSection();

    await button(wrapper, 'Keisti tvarką')!.trigger('click');
    await button(wrapper, 'common.cancel')!.trigger('click');

    expect(router.post).not.toHaveBeenCalled();
    expect(button(wrapper, 'Keisti tvarką')).toBeDefined();
  });

  it('points a manager at the holders on the first duty only, and stops once they open it', async () => {
    spotlightDismissed.value = false;
    const holder = { id: 'u1', name: 'Rūta', pivot: { id: 't1', start_date: '2025-09-01' } };
    const wrapper = mountSection({
      duties: [
        { id: 'a', name: 'Pirmininkas', current_users: [holder] },
        { id: 'b', name: 'Narys', current_users: [] },
      ],
    });

    expect(wrapper.findAll('[data-testid="spotlight"]')).toHaveLength(1);
    // Opening the holders is engaging the feature, so the hint goes away.
    wrapper.findComponent({ name: 'DutyHoldersPopover' }).vm.$emit('opened');
    expect(spotlightDismiss).toHaveBeenCalled();

    expect(mountSection({ canManage: false }).find('[data-testid="spotlight"]').exists()).toBe(
      false,
    );
    spotlightDismissed.value = true;
  });
});

it('keeps an overview preview free of management actions', () => {
  const wrapper = mount(InstitutionDutiesSection, {
    props: { institutionId: '1', duties: [], preview: true },
    global: { stubs: commonStubs },
  });
  expect(wrapper.text()).toContain('entity_actions.all:duty');
  expect(wrapper.text()).not.toContain('entity_actions.new:duty');
});

it('does not offer duty creation just because institution management is allowed', () => {
  const wrapper = mountSection({ duties: [], canManage: true, canCreate: false });
  expect(wrapper.text()).not.toContain('Sukurti pirmą pareigybę');
  expect(wrapper.text()).not.toContain('entity_actions.new:duty');
});

it('keeps duty rows and holder controls when entering order mode', async () => {
  const wrapper = mountSection();
  const before = wrapper.findAll('[data-slot="institution-duty-row"]').map((row) => row.text());
  await button(wrapper, 'Keisti tvarką')!.trigger('click');
  expect(wrapper.findAll('[data-slot="institution-duty-row"]')).toHaveLength(3);
  expect(wrapper.findAll('.handle')).toHaveLength(3);
  expect(wrapper.text()).toContain('Pirmininkas');
  expect(before).toHaveLength(3);
});

it('shows the total and the number of duties outside the preview', () => {
  const wrapper = mountSection({ preview: true, canManage: false, totalCount: 8 });
  expect(wrapper.get('[data-slot="overview-section-count"]').text()).toBe('8');
  expect(wrapper.text()).toContain('entity_actions.all:duty · +5');
});

it('points out reordering when a link asks for it, until it is used', async () => {
  const wrapper = mountSection({ highlightReorder: true });
  expect(button(wrapper, 'Keisti tvarką')!.attributes('data-attention')).toBe('true');

  await button(wrapper, 'Keisti tvarką')!.trigger('click');
  await button(wrapper, 'common.cancel')!.trigger('click');
  expect(button(wrapper, 'Keisti tvarką')!.attributes('data-attention')).toBeUndefined();

  expect(button(mountSection(), 'Keisti tvarką')!.attributes('data-attention')).toBeUndefined();
});

it('switches to the deleted duties and offers to restore them', async () => {
  const wrapper = mountSection({
    trashedDuties: [
      {
        id: 'x',
        name: 'Revizorius',
        deleted_at: '2026-01-05T10:00:00+02:00',
        holders: [{ id: 'u', name: 'Ona', deleted: true }],
      },
    ],
  });
  expect(wrapper.text()).not.toContain('Revizorius');

  await wrapper.get('[data-slot="duties-trash-toggle"]').trigger('click');

  const row = wrapper.get('[data-slot="institution-trashed-duty-row"]');
  expect(row.text()).toContain('Revizorius');
  expect(row.text()).toContain('Ona');
  expect(wrapper.text()).not.toContain('Pirmininkas');
});

it('has no trash toggle without deleted duties', () => {
  expect(mountSection().find('[data-slot="duties-trash-toggle"]').exists()).toBe(false);
});

describe('merging duties', () => {
  const mergeDialog = {
    name: 'MergeRecordsDialog',
    props: ['open', 'records', 'extraPayload'],
    emits: ['close', 'merged'],
    template: '<div data-testid="merge-dialog" :data-open="open" />',
  };
  const mountMerging = (props: Record<string, unknown> = {}) =>
    mount(InstitutionDutiesSection, {
      props: { duties, institutionId: 'inst-1', canManage: true, canMerge: true, ...props },
      global: { stubs: { ...stubs, MergeRecordsDialog: mergeDialog } },
    });

  it('is offered only to whoever may merge, and only with two duties in use', () => {
    const archived = duties.slice(1).map((duty) => ({ ...duty, is_active: false }));

    expect(button(mountMerging(), 'Sujungti pareigybes')).toBeDefined();
    expect(button(mountMerging({ canMerge: false }), 'Sujungti pareigybes')).toBeUndefined();
    expect(
      button(mountMerging({ duties: [duties[0], ...archived] }), 'Sujungti pareigybes'),
    ).toBeUndefined();
  });

  it('hands the selected duties to the merge dialog and stops selecting afterwards', async () => {
    const wrapper = mountMerging({
      duties: [
        { ...duties[0], email: 'a@vusa.lt', current_users: [{ id: 'u', name: 'Ona' }] },
        duties[1],
        { ...duties[2], is_active: false },
      ],
    });
    await button(wrapper, 'Sujungti pareigybes')!.trigger('click');

    const boxes = wrapper.findAll('[role="checkbox"]');
    expect(boxes).toHaveLength(2);
    const submit = () => wrapper.get('[data-slot="duties-merge-selected"]');
    await boxes[0]!.trigger('click');
    expect(submit().attributes('disabled')).toBeDefined();
    await boxes[1]!.trigger('click');
    await submit().trigger('click');

    const dialog = wrapper.findComponent({ name: 'MergeRecordsDialog' });
    expect(dialog.props('open')).toBe(true);
    expect(dialog.props('extraPayload')).toEqual({ stay: true });
    expect(dialog.props('records')).toEqual([
      { id: 'a', label: expect.any(String), context: 'Ona · a@vusa.lt' },
      { id: 'b', label: 'Sekretorius', context: 'Neužimta' },
    ]);

    dialog.vm.$emit('merged');
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[role="checkbox"]').exists()).toBe(false);
  });
});
