import { expect, userEvent, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import {
  siteDown,
  sitesUp,
  unavailableSites,
} from '@/Features/Admin/SystemStatus/externalSitesFixtures';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';

import SystemStatus from './SystemStatus.vue';

const healthyWork = {
  status: 'healthy',
  message: null,
  problems: [],
  details: [
    { key: 'Nepavykusios užduotys', value: '0' },
    { key: 'Paskutinė kopija', value: '2026-12-27 01:31' },
  ],
};
const status = {
  redis: { status: 'healthy', version: '7.2' },
  database: { status: 'healthy', tables: 148 },
  scheduler: { status: 'healthy', running: true },
  queue: { status: 'healthy', running: true },
  long_running_queue: { status: 'healthy', running: true },
  background_work: healthyWork,
};
const problems = [
  {
    name: 'database-backup',
    state: 'failing',
    last_success: '2026-12-25T01:31:00Z',
    last_failure: '2026-12-27T01:30:00Z',
    error:
      'Creating database backup...\nNot enough disk space for a backup: 310 MB free, 512 MB needed.',
  },
  {
    name: 'fetch-mailing-list-archives',
    state: 'skipped',
    last_success: '2026-12-26T22:00:00Z',
    last_failure: null,
    error: null,
  },
  {
    name: 'rep-metric-snapshot',
    state: 'late',
    last_success: null,
    last_failure: null,
    error: null,
  },
];

/**
 * Health of the platform's services, plus the scheduled tasks and jobs that failed, were skipped or are late.
 * Record-level problems belong on the record's own page instead.
 */
const meta = preview.meta({
  ...adminPage({ routeName: 'systemStatus' }),
  title: 'Admin/System/System status',
  component: SystemStatus as Component,
  globals: { surface: 'admin' },
  args: { lastUpdated: '2026-12-27T10:00:00Z', status },
});

export default meta;

export const Default = meta.story();

export const OtherSystems = meta.story({ args: { externalSites: sitesUp } });

export const OtherSystemDown = meta.story({ args: { externalSites: siteDown } });

export const OtherSystemDownPhone = meta.story({
  ...phoneStory,
  args: { externalSites: siteDown },
});

export const OtherSystemDownDarkCheck = meta.story({
  args: { externalSites: siteDown },
  globals: { theme: 'dark' },
  tags: ['variant', 'dark-check'],
});

/** UptimeRobot cannot be reached: the last known sites stay, but none counts as working. */
export const OtherSystemsUnavailable = meta.story({ args: { externalSites: unavailableSites } });

export const BackgroundProblems = meta.story({
  args: {
    status: {
      ...status,
      background_work: {
        ...healthyWork,
        status: 'warning',
        message: '3 darbai reikalauja dėmesio',
        problems,
      },
    },
  },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const error = await canvas.findByText(/Not enough disk space/);

    await expect(error).not.toBeVisible();
    await userEvent.click(canvas.getByText('Rodyti klaidą'));
    await expect(error).toBeVisible();
  },
});

export const BackgroundProblemsPhone = meta.story({
  ...phoneStory,
  args: BackgroundProblems.input.args,
});

export const BackgroundProblemsDarkCheck = meta.story({
  args: BackgroundProblems.input.args,
  globals: { theme: 'dark' },
  tags: ['variant', 'dark-check'],
});

export const MaintenanceRunsPhone = meta.story({
  ...phoneStory,
  args: {
    maintenanceRuns: [
      {
        id: 'active-run',
        action: 'sync-sharepoint-documents',
        state: 'running',
        stage: 'documents',
        completed: 12,
        total: 30,
        failed: 1,
        queued_at: '2026-12-27T09:55:00Z',
        finished_at: null,
      },
      {
        id: 'finished-run',
        action: 'reindex-search',
        state: 'completed',
        stage: 'search_settings',
        completed: 18,
        total: 18,
        failed: null,
        queued_at: '2026-12-27T09:30:00Z',
        finished_at: '2026-12-27T09:45:00Z',
      },
    ],
  },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await expect(canvas.getByRole('heading', { name: 'Priežiūros darbai' })).toBeVisible();
    await expect(canvas.getByText('12 / 30')).toBeVisible();
  },
});
