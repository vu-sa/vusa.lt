import { router, usePoll } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import { ConfirmDialog } from '@/Components/Patterns';
import { unavailableSites } from '@/Features/Admin/SystemStatus/externalSitesFixtures';
import SystemStatus from '@/Pages/Admin/SystemStatus.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const props = {
  lastUpdated: '2026-09-23T10:00:00Z',
  status: {
    redis: { status: 'healthy', connected: true, version: '7.2' },
    typesense: { status: 'error', error: 'Connection refused' },
  },
  deviceMetrics: {
    records: [
      {
        date: '2026-09-22',
        phone_logins: 5,
        tablet_logins: 1,
        desktop_logins: 9,
        pwa_launches: 2,
        total_logins: 15,
      },
    ],
    summary: {
      days: 30,
      total_logins: 15,
      total_phone: 5,
      total_tablet: 1,
      total_desktop: 9,
      total_pwa_launches: 2,
      phone_percentage: 33.3,
      tablet_percentage: 6.7,
      desktop_percentage: 60,
    },
  },
  listMetrics: {
    days: 30,
    total: 14,
    records: [
      { list: 'meetings', rows: 8, table: 2, preview: 0, cards: 0, total: 10 },
      { list: 'custom-list', rows: 0, table: 4, preview: 0, cards: 0, total: 4 },
    ],
  },
};

describe('SystemStatus', () => {
  it('refreshes the status snapshot, device metrics, list metrics and timestamp on request', async () => {
    vi.mocked(router.reload).mockClear();
    const wrapper = mount(SystemStatus, { props });

    await wrapper
      .findAll('button')
      .find((button) => button.text().includes('Atnaujinti'))!
      .trigger('click');

    expect(router.reload).toHaveBeenCalledOnce();
    expect(router.reload).toHaveBeenCalledWith({
      only: [
        'status',
        'externalSites',
        'deviceMetrics',
        'listMetrics',
        'lastUpdated',
        'maintenanceRuns',
      ],
    });
  });

  it('renders every check from the eagerly loaded status prop', () => {
    const wrapper = mount(SystemStatus, { props });

    expect(wrapper.text()).toContain('Redis');
    expect(wrapper.text()).toContain('Connection refused');
    expect(wrapper.findAll('article')).toHaveLength(2);
  });

  it('marks a service unused in this environment as disabled, not unknown', () => {
    const wrapper = mount(SystemStatus, {
      props: { ...props, status: { reverb: { status: 'disabled' } } },
    });

    expect(wrapper.get('article').text()).toContain('Išjungta');
    expect(wrapper.get('article').text()).not.toContain('Nežinoma');
  });

  it('lists each key with its date and links to where the dates are kept', () => {
    const wrapper = mount(SystemStatus, {
      props: {
        ...props,
        status: {
          key_expiry: {
            status: 'warning',
            message: 'Baigiasi',
            details: [{ key: 'SharePoint', value: '2027-01-16 (liko 20 d.)' }],
            last_check: '2026-12-27',
          },
        },
      },
    });
    const card = wrapper.get('article');

    expect(card.findAll('dt').map((term) => term.text())).toEqual(['SharePoint']);
    expect(card.get('dd').text()).toBe('2027-01-16 (liko 20 d.)');
    expect(card.get('a').attributes('href')).toContain('settings.keys.edit');
  });

  it('lists background problems with the error only where there is one', () => {
    const problem = { last_success: null, last_failure: null, error: null };
    const wrapper = mount(SystemStatus, {
      props: {
        ...props,
        status: {
          background_work: {
            status: 'warning',
            problems: [
              { ...problem, name: 'database-backup', state: 'failing', error: 'Disk full' },
              { ...problem, name: 'meeting-reminders', state: 'late' },
            ],
          },
        },
      },
    });
    const rows = wrapper.findAll('[data-testid="background-problems"] li');

    expect(rows.map((row) => row.find('pre').exists())).toEqual([true, false]);
    expect(rows[0]!.text()).toContain('sistema.background.states.failing');
    expect(rows[1]!.text()).toContain('sistema.background.never');
  });

  it('hides the background section while everything runs', () => {
    const wrapper = mount(SystemStatus, {
      props: { ...props, status: { background_work: { status: 'healthy', problems: [] } } },
    });

    expect(wrapper.find('[data-testid="background-problems"]').exists()).toBe(false);
  });

  it('lists the monitored sites with links to UptimeRobot and never shows a stale site as working', () => {
    const wrapper = mount(SystemStatus, {
      props: { ...props, externalSites: unavailableSites },
    });
    const section = wrapper.get('[data-testid="external-sites"]');

    expect(section.findAll('a').map((link) => link.attributes('href'))).toEqual([
      'https://dashboard.uptimerobot.com/monitors',
      'https://dashboard.uptimerobot.com/monitors/1',
      'https://dashboard.uptimerobot.com/monitors/2',
      'https://dashboard.uptimerobot.com/monitors/3',
      'https://dashboard.uptimerobot.com/monitors/4',
    ]);
    expect(section.text()).toContain('Nežinoma');
    expect(section.text()).not.toContain('Veikia');
    expect(section.text()).toContain('sistema.external_sites.unavailable');
  });

  it('hides the monitored sites when UptimeRobot is not configured', () => {
    const wrapper = mount(SystemStatus, { props: { ...props, externalSites: null } });

    expect(wrapper.find('[data-testid="external-sites"]').exists()).toBe(false);
  });

  it('shows the device split with a row per day', () => {
    const wrapper = mount(SystemStatus, { props });
    const section = wrapper.get('[data-testid="device-metrics"]');

    expect(section.text()).toContain('60%');
    expect(section.findAll('tbody tr')).toHaveLength(1);
  });

  it('shows list usage per view with dashes for zero and raw keys for unmapped lists', () => {
    const wrapper = mount(SystemStatus, { props });
    const section = wrapper.get('[data-testid="list-metrics"]');
    const rows = section.findAll('tbody tr');

    expect(section.text()).toContain('14');
    expect(rows).toHaveLength(2);
    expect(rows[0]!.findAll('td').map((cell) => cell.text())).toEqual([
      'shell.sections.posedziai',
      '8',
      '2',
      '—',
      '—',
      '10',
    ]);
    expect(rows[1]!.findAll('td').map((cell) => cell.text())).toEqual([
      'custom-list',
      '—',
      '4',
      '—',
      '—',
      '4',
    ]);
  });

  it('hides the list usage table when there are no opens yet', () => {
    const wrapper = mount(SystemStatus, {
      props: { ...props, listMetrics: { days: 30, total: 0, records: [] } },
    });
    const section = wrapper.get('[data-testid="list-metrics"]');

    expect(section.text()).toContain('0');
    expect(section.find('table').exists()).toBe(false);
  });

  it('hides maintenance when the user may not run it', () => {
    const wrapper = mount(SystemStatus, { props: { ...props, maintenanceActions: [] } });

    expect(wrapper.find('[data-testid="maintenance-actions"]').exists()).toBe(false);
  });

  it('polls while checks are running and stops after the final result', async () => {
    const poll = { start: vi.fn(), stop: vi.fn(), polling: ref(false) };
    vi.mocked(usePoll).mockReturnValueOnce(poll);
    const run = {
      id: 'run',
      action: 'sync-sharepoint-documents',
      state: 'running' as const,
      stage: 'documents' as const,
      completed: 1,
      total: 3,
      failed: 0,
      queued_at: props.lastUpdated,
      finished_at: null,
    };
    const wrapper = mount(SystemStatus, { props: { ...props, maintenanceRuns: [run] } });

    expect(poll.start).toHaveBeenCalledOnce();
    expect(wrapper.text()).toContain('sistema.maintenance.runs.states.running');

    await wrapper.setProps({
      maintenanceRuns: [{ ...run, state: 'failed', completed: 3, failed: 1 }],
    });

    expect(poll.stop).toHaveBeenCalledOnce();
    expect(wrapper.text()).toContain('sistema.background.states.failing');
    expect(wrapper.text()).toContain('sistema.maintenance.runs.failed_count');
  });

  it('posts the confirmed maintenance action', async () => {
    const wrapper = mount(SystemStatus, {
      props: {
        ...props,
        maintenanceActions: [
          { action: 'refresh-public-content', queued: false, disruptive: false },
          { action: 'reindex-search', queued: true, disruptive: true },
        ],
      },
    });

    const rows = wrapper.findAll('[data-testid="maintenance-actions"] li');
    expect(rows).toHaveLength(2);

    await rows[1].get('button').trigger('click');
    const dialog = wrapper.findComponent(ConfirmDialog);
    expect(dialog.props('open')).toBe(true);
    expect(dialog.props('destructive')).toBe(true);

    dialog.vm.$emit('confirm');

    expect(router.post).toHaveBeenCalledWith(
      expect.anything(),
      { action: 'reindex-search' },
      expect.objectContaining({ preserveScroll: true }),
    );
  });
});
