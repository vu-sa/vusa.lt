import type { Decorator } from '@storybook/vue3-vite';
import { expect, userEvent, waitFor, within } from 'storybook/test';
import { defineComponent, onUnmounted, ref } from 'vue';

import preview from '#storybook/preview';
import { TooltipProvider } from '@/Components/ui/tooltip';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { formStage } from '@/mocks/formStory';
import { inDocsFrame } from '@/mocks/overlayStory';
import { withPageProps } from '@/mocks/withPageProps';

import type { GanttGroupBy } from './composables/useGanttSettings';
import GanttLegendModal from './GanttLegendModal.vue';
import MeetingsGantt from './MeetingsGantt.vue';
import type { GanttAgendaLoader } from './types';

const DAY = 24 * 60 * 60 * 1000;
const day = (offset: number) => new Date(Date.now() + offset * DAY).toISOString();

const institutions = [
  { id: 'senatas', name: 'VU Senatas', tenant_id: 1 },
  { id: 'mif', name: 'MIF taryba', tenant_id: 2 },
  { id: 'spk', name: 'Informatikos studijų programos komitetas', tenant_id: 2 },
];

const meeting = (
  id: number,
  institution: string,
  offset: number,
  extra: Record<string, unknown> = {},
) => ({
  id,
  institution_id: institution,
  start_time: day(offset),
  title: 'Posėdis',
  completion_status: 'complete' as const,
  authorized: true,
  ...extra,
});

const member = (
  id: string,
  name: string,
  institution: string,
  activityCategory: 'today' | 'week' | 'month' | 'stale' | 'never',
) => ({
  institution_id: institution,
  user: { id, name, activityCategory },
  start_date: day(-24),
  end_date: null,
});

/** Meetings of each institution over time: icons for meetings, striped bars for check-ins and gaps, faces for members. */
const meta = preview.meta({
  title: 'Admin UI/Charts/Meetings timeline',
  component: MeetingsGantt,
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  decorators: [
    withPageProps(defaultPageProps()),
    () => ({
      components: { TooltipProvider },
      template: '<TooltipProvider><div class="p-6"><story /></div></TooltipProvider>',
    }),
  ],
  args: {
    institutions,
    institutionNames: Object.fromEntries(institutions.map(({ id, name }) => [id, name])),
    tenantNames: { 1: 'VU SA', 2: 'VU SA MIF' },
    institutionPeriodicity: { senatas: 14, mif: 20, spk: 30 },
    meetings: [
      meeting(1, 'senatas', -20, { vote_alignment_status: 'all_match' }),
      meeting(2, 'senatas', -6, { vote_alignment_status: 'mixed' }),
      meeting(3, 'senatas', 8, { completion_status: 'no_items' }),
      meeting(4, 'mif', -16, { vote_alignment_status: 'all_mismatch' }),
      meeting(5, 'mif', -3, { completion_status: 'incomplete' }),
      meeting(6, 'spk', -12, { authorized: false }),
      meeting(7, 'spk', 5),
    ],
    gaps: [{ institution_id: 'spk', from: day(-9), until: day(2), mode: 'no_meetings' as const }],
    inactivePeriods: [{ institution_id: 'mif', from: day(6), until: day(20) }],
    dutyMembers: [
      member('u1', 'Ona Onaitė', 'senatas', 'today'),
      member('u2', 'Jonas Jonaitis', 'senatas', 'month'),
      member('u3', 'Rūta Rutkauskaitė', 'spk', 'never'),
    ],
    showActivityStatus: true,
  },
});

export default meta;

export const Default = meta.story();

/** The palette follows the theme without a redraw. */
export const DarkCheck = meta.story({ globals: { theme: 'dark' }, tags: ['dark-check'] });

export const Legend = meta.story({
  render: () => ({
    components: { GanttLegendModal },
    setup: () => ({ open: ref(true) }),
    template: '<GanttLegendModal :is-open="open" @update:is-open="open = $event" />',
  }),
});

const chartSettings =
  (groupBy: GanttGroupBy, zoom = 3): Decorator =>
  () => ({
    components: {
      ChartSettings: defineComponent({
        setup(_, { slots }) {
          if (inDocsFrame()) return () => slots.default?.();

          const previous = ['gantt-settings', 'gantt-zoom:v2'].map(
            (key) => [key, localStorage.getItem(key)] as const,
          );
          localStorage.setItem('gantt-settings', JSON.stringify({ groupBy }));
          localStorage.setItem('gantt-zoom:v2', String(zoom));
          onUnmounted(() => {
            for (const [key, value] of previous) {
              if (value === null) localStorage.removeItem(key);
              else localStorage.setItem(key, value);
            }
          });
          return () => slots.default?.();
        },
      }),
    },
    template: '<ChartSettings><story /></ChartSettings>',
  });

const chartParts = (canvas: HTMLElement) => {
  const chart = canvas.querySelector<HTMLElement>('[data-slot="meetings-gantt"]')!;
  return {
    chart,
    labels: chart.firstElementChild as HTMLElement,
    scroller: chart.querySelector<HTMLElement>('.overflow-auto')!,
    timeline: chart.querySelector<SVGSVGElement>('.overflow-auto > svg')!,
  };
};

const browserCheck = {
  decorators: [formStage()],
  globals: { viewport: { value: 'desktop', isRotated: false } },
  parameters: { docs: { story: { inline: false, height: '500px' } } },
};

export const MeetingTooltip = meta.story({
  ...browserCheck,
  decorators: [...browserCheck.decorators, chartSettings('none')],
  tags: ['variant'],
  args: {
    institutions: [institutions[0]!],
    meetings: [meeting(1, 'senatas', 0, { title: 'Senato posėdis', agenda_items_count: 2 })],
    gaps: [],
    dutyMembers: [],
    inactivePeriods: [],
    agendaLoader: undefined,
  },
  render: (args) => ({
    components: { MeetingsGantt },
    setup() {
      const finish = ref<(items: Awaited<ReturnType<GanttAgendaLoader>>) => void>();
      const agendaLoader: GanttAgendaLoader = () =>
        new Promise((resolve) => {
          finish.value = resolve;
        });

      return {
        args,
        agendaLoader,
        finishAgenda: () => finish.value?.([{ id: 'a1', title: 'Studijų programos keitimas' }]),
      };
    },
    template: `
      <div>
        <MeetingsGantt v-bind="args" :agenda-loader="agendaLoader" />
        <button type="button" class="sr-only focus:not-sr-only" @click="finishAgenda">Įkelti darbotvarkę</button>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const tooltip = () =>
      canvasElement.ownerDocument.body.querySelector<HTMLElement>('.gantt-unified-tooltip')!;
    const meeting = () => canvas.getByRole('link', { name: /Senato posėdis/ });
    await canvas.findByRole('link', { name: /Senato posėdis/ });
    const user = userEvent.setup();
    // A layout pass at any point redraws the chart and drops the hovered node's agenda, so the whole hover is retried.
    await waitFor(
      async () => {
        await user.unhover(meeting());
        await user.hover(meeting());
        expect(tooltip()).toBeVisible();
        expect(tooltip()).toHaveTextContent(/Kraunama darbotvarkė/i);
        // Complete the fixture response without moving the pointer off the meeting.
        canvas.getByRole('button', { name: 'Įkelti darbotvarkę' }).click();
        await waitFor(() => expect(tooltip()).toHaveTextContent('Studijų programos keitimas'), {
          timeout: 300,
        });
      },
      { timeout: 5000 },
    );

    await user.unhover(meeting());
    await waitFor(() => expect(tooltip()).not.toBeVisible());
    const meetingLink = await canvas.findByRole('link', { name: /Senato posėdis/ });
    meetingLink.focus();
    await waitFor(() => {
      expect(document.activeElement).toBe(meetingLink);
      expect(tooltip()).toBeVisible();
      expect(tooltip()).toHaveTextContent('Senato posėdis');
    });
  },
});

export const StickyTimelineLabels = meta.story({
  ...browserCheck,
  decorators: [...browserCheck.decorators, chartSettings('tenant')],
  tags: ['variant'],
  args: {
    institutions: Array.from({ length: 16 }, (_, index) => ({
      id: `row-${index}`,
      name: `Komitetas ${index + 1}`,
      tenant_id: 1,
    })),
    meetings: [],
    gaps: [],
    dutyMembers: [],
    inactivePeriods: [],
    height: '180px',
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const { labels, scroller } = chartParts(canvasElement);
    const group = within(labels).getByText('VU SA', { exact: true });
    const { top } = group.getBoundingClientRect();
    scroller.scrollTop = 120;

    await waitFor(() => {
      expect(scroller.scrollTop).toBe(120);
      expect(labels.scrollTop).toBe(scroller.scrollTop);
      expect(group.getBoundingClientRect().top).toBeCloseTo(top, 0);
    });
  },
});

const year = new Date().getFullYear();
const timelineBounds = { min: `${year - 1}-01-01`, max: `${year + 2}-01-01` };
const boundedZoom = 9;
const boundedWidth =
  ((Date.parse(timelineBounds.max) - Date.parse(timelineBounds.min)) / DAY) * boundedZoom;

export const BoundedTimelineKeyboard = meta.story({
  ...browserCheck,
  decorators: [...browserCheck.decorators, chartSettings('none', boundedZoom)],
  tags: ['variant'],
  args: {
    institutions: [institutions[0]!],
    meetings: [],
    gaps: [],
    dutyMembers: [],
    inactivePeriods: [],
    timelineBounds,
    height: '100%',
  },
  render: (args) => ({
    components: { MeetingsGantt },
    setup: () => ({ args }),
    template: '<div class="h-96"><MeetingsGantt v-bind="args" /></div>',
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const { chart, labels, scroller, timeline } = chartParts(canvasElement);
    await waitFor(() => expect(timeline.getBoundingClientRect().width).toBe(boundedWidth));
    const slider = within(canvasElement).getByRole('slider', { name: 'Mastelis' });
    slider.focus();
    const before = scroller.scrollLeft;
    await expect(before).toBeGreaterThan(0);
    await expect(before).toBeLessThan(scroller.scrollWidth - scroller.clientWidth - 63);
    // At maximum zoom the slider leaves the scale alone, so any movement came from the chart.
    await userEvent.keyboard('{ArrowRight}');
    await expect(scroller.scrollLeft).toBe(before);

    scroller.scrollLeft = 0;
    await waitFor(() => expect(scroller.scrollLeft).toBe(0));
    await new Promise<void>((resolve) => {
      requestAnimationFrame(() => requestAnimationFrame(() => resolve()));
    });
    await expect(timeline.getBoundingClientRect().width).toBe(boundedWidth);
    await expect(timeline.getBoundingClientRect().height).toBe(28);
    // Overlay browsers add a clearance strip. With classic scrollbars there is no strip.
    const clearance = chart.querySelector<HTMLElement>('[data-slot="gantt-scrollbar-clearance"]');
    const stripHeight = clearance?.getBoundingClientRect().height ?? 0;
    await expect(getComputedStyle(labels.querySelector('.grid')!).paddingBottom).toBe(
      `${stripHeight}px`,
    );
    await expect(stripHeight === 0 || stripHeight === 14).toBe(true);
    await expect(chart.getBoundingClientRect().height).toBeLessThan(
      chart.ownerDocument.documentElement.clientHeight,
    );
    await expect(scroller.scrollHeight).toBeLessThanOrEqual(scroller.clientHeight);
  },
});
