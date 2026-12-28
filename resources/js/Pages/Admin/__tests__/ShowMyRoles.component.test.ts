import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import ShowMyRoles from '@/Pages/Admin/ShowMyRoles.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const term = (overrides: Record<string, unknown> = {}) => ({
  id: 't1',
  dutyName: 'Studentų atstovas',
  dutyHref: null,
  institutionName: 'VU MIF studentų atstovybė',
  institutionHref: null,
  tenant: 'VU SA MIF',
  representsTenant: null,
  startDate: '2026-02-01',
  endDate: null,
  isExOfficio: false,
  roles: [{ title: 'Studentų atstovas', description: null }],
  ...overrides,
});

const emptyAccess = {
  isSuperAdmin: false,
  directRoles: [],
  current: [],
  upcoming: [],
  ended: [],
  history: [],
};

function mountPage(access: Record<string, unknown>, workspaces: unknown[] = []) {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({ adminNavigation: { workspaces } }) as ReturnType<typeof usePage>,
  );

  return mount(ShowMyRoles, { props: { access: { ...emptyAccess, ...access } as never } });
}

beforeEach(() => {
  vi.clearAllMocks();
});

describe('ShowMyRoles', () => {
  it('renders sections in the prescribed order: current, upcoming, capabilities, direct, ended, history', () => {
    const wrapper = mountPage(
      {
        current: [term({ id: 'cur' })],
        upcoming: [term({ id: 'upc', startDate: '2026-09-01' })],
        directRoles: ['Koordinatorius'],
        ended: [term({ id: 'end', endDate: '2025-06-01' })],
        history: [
          {
            kind: 'started',
            dutyName: 'Studentų atstovas',
            institutionName: 'VU MIF',
            date: '2026-02-01',
            effectiveOn: '2026-02-01',
            isExOfficio: false,
          },
        ],
      },
      [
        {
          key: 'atstovavimas',
          label: 'shell.workspaces.atstovavimas.title',
          sections: [
            {
              key: 'posedziai',
              label: 'shell.sections.posedziai',
              routeName: 'meetings.index',
              routeParams: {},
            },
          ],
        },
      ],
    );

    const order = wrapper
      .findAll('[data-section]')
      .map((section) => section.attributes('data-section'));
    expect(order).toEqual(['current', 'upcoming', 'capabilities', 'direct', 'ended', 'history']);
    wrapper.unmount();
  });

  it('starts current duties open while upcoming and ended start closed', () => {
    const wrapper = mountPage({
      current: [term({ id: 'cur' })],
      upcoming: [term({ id: 'upc', startDate: '2026-09-01' })],
      ended: [term({ id: 'end', endDate: '2025-06-01' })],
    });

    expect(
      wrapper
        .get('[data-testid="current-duties"] [data-testid="term-toggle"]')
        .attributes('aria-expanded'),
    ).toBe('true');
    expect(
      wrapper
        .get('[data-testid="upcoming-duties"] [data-testid="term-toggle"]')
        .attributes('aria-expanded'),
    ).toBe('false');
    expect(
      wrapper
        .get('[data-testid="ended-duties"] [data-testid="term-toggle"]')
        .attributes('aria-expanded'),
    ).toBe('false');
    wrapper.unmount();
  });

  it('preserves the institution and dates of ended assignments without requiring an institution link', () => {
    const wrapper = mountPage({
      ended: [term({ institutionName: 'Neaktyvi institucija', endDate: '2026-10-15' })],
    });

    const row = wrapper.get('[data-testid="ended-duties"] [data-slot="my-duty-term"]');
    expect(row.text()).toContain('Neaktyvi institucija');
    expect(row.text()).toContain('2026-10-15');
    expect(row.find('a').exists()).toBe(false);
    wrapper.unmount();
  });

  it('lists the current duty with its institution, term and roles', () => {
    const wrapper = mountPage({ current: [term()] });

    const row = wrapper.get('[data-testid="current-duties"] [data-slot="my-duty-term"]');
    expect(row.text()).toContain('Studentų atstovas');
    expect(row.text()).toContain('VU MIF studentų atstovybė');
    expect(row.text()).toContain('2026-02-01');
    wrapper.unmount();
  });

  it('shows a holders responsibility description only when present', () => {
    const wrapper = mountPage({
      current: [
        term({
          roles: [
            { title: 'Koordinavimas', description: 'Padėk atstovams.' },
            { title: 'Komunikacija', description: null },
          ],
        }),
      ],
    });

    const roles = wrapper.findAll('[data-testid="term-responsibility"]');
    const descriptions = wrapper.findAll('[data-testid="term-responsibility-description"]');
    expect(roles).toHaveLength(2);
    expect(roles[0]!.text()).toContain('Koordinavimas');
    expect(roles[1]!.text()).toContain('Komunikacija');
    expect(descriptions).toHaveLength(1);
    expect(descriptions[0]!.text()).toContain('Padėk atstovams.');
    wrapper.unmount();
  });

  it('marks ex-officio seats and cross-tenant representation', () => {
    const wrapper = mountPage({
      current: [term({ isExOfficio: true, representsTenant: 'VU SA ChGF' })],
    });

    expect(wrapper.text()).toContain('access.term.ex_officio');
    expect(wrapper.text()).toContain('access.term.represents');
    wrapper.unmount();
  });

  it('links a duty only when the server said the user may open it', () => {
    const linked = mountPage({ current: [term({ dutyHref: '/mano/duties/1' })] });
    const plain = mountPage({ current: [term()] });

    expect(linked.find('a[href="/mano/duties/1"]').exists()).toBe(true);
    expect(plain.find('[data-testid="current-duties"] a').exists()).toBe(false);
    linked.unmount();
    plain.unmount();
  });

  it('hides upcoming and ended sections when empty and gathers remaining empty sections in the status list', async () => {
    const wrapper = mountPage({});
    await nextTick();

    expect(wrapper.find('[data-testid="current-duties"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="upcoming-duties"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="ended-duties"]').exists()).toBe(false);

    const statusText = wrapper.get('[data-slot="overview-status-list"]').text();
    expect(statusText).toContain('access.current.empty');
    expect(statusText).not.toContain('access.upcoming.title');
    expect(statusText).not.toContain('access.ended.title');
    wrapper.unmount();
  });

  it('shows what the user can open, straight from the navigation catalog', () => {
    const wrapper = mountPage({}, [
      {
        key: 'atstovavimas',
        label: 'shell.workspaces.atstovavimas.title',
        sections: [
          {
            key: 'posedziai',
            label: 'shell.sections.posedziai',
            routeName: 'meetings.index',
            routeParams: {},
          },
        ],
      },
    ]);

    const links = wrapper.findAll('[data-testid="capabilities"] a');
    expect(links).toHaveLength(1);
    expect(links[0]!.attributes('href')).toContain('meetings.index');
    wrapper.unmount();
  });

  it('says so for a super admin instead of listing every section', () => {
    const wrapper = mountPage({ isSuperAdmin: true });

    expect(wrapper.find('[data-testid="super-admin"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="capabilities"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('lists the dated changes, each in its own words, and collapses when there are none', () => {
    const history = [
      {
        kind: 'started',
        dutyName: 'Studentų atstovas',
        institutionName: 'VU MIF',
        date: '2026-09-01',
        effectiveOn: '2026-09-01',
        isExOfficio: false,
      },
      {
        kind: 'ended',
        dutyName: 'Kita pareigybė',
        institutionName: null,
        date: '2026-03-31',
        effectiveOn: '2026-04-01',
        isExOfficio: false,
      },
    ];

    const wrapper = mountPage({ history });
    const rows = wrapper.findAll('[data-testid="access-history"] [data-slot="access-change"]');

    expect(rows).toHaveLength(2);
    expect(rows[0]!.text()).toContain('2026-09-01');
    expect(rows[0]!.text()).toContain('access.history.started');
    expect(rows[0]!.text()).toContain('VU MIF');
    expect(rows[1]!.text()).toContain('access.history.ended');
    wrapper.unmount();

    const empty = mountPage({});
    expect(empty.find('[data-testid="access-history"]').exists()).toBe(false);
    empty.unmount();
  });
});
