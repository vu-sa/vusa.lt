import { ref } from 'vue';

import preview from '#storybook/preview';
import { TooltipProvider } from '@/Components/ui/tooltip';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { withPageProps } from '@/mocks/withPageProps';

import GanttLegendModal from './GanttLegendModal.vue';
import MeetingsGantt from './MeetingsGantt.vue';

const DAY = 24 * 60 * 60 * 1000;
const day = (offset: number) => new Date(Date.now() + offset * DAY).toISOString();

const institutions = [
  { id: 'senatas', name: 'VU Senatas', tenant_id: 1 },
  { id: 'mif', name: 'MIF taryba', tenant_id: 2 },
  { id: 'spk', name: 'Informatikos studijų programos komitetas', tenant_id: 2 },
];

const meeting = (id: number, institution: string, offset: number, extra: Record<string, unknown> = {}) => ({
  id,
  institution_id: institution,
  start_time: day(offset),
  title: 'Posėdis',
  completion_status: 'complete' as const,
  authorized: true,
  ...extra,
});

const member = (id: string, name: string, institution: string, activityCategory: 'today' | 'week' | 'month' | 'stale' | 'never') => ({
  institution_id: institution,
  user: { id, name, activityCategory },
  start_date: day(-24),
  end_date: null,
});

/** Meetings of each institution over time: icons for meetings, striped bars for check-ins and gaps, faces for members. */
const meta = preview.meta({
  title: 'Admin/Statistics/Meetings timeline',
  component: MeetingsGantt,
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  decorators: [withPageProps(defaultPageProps()), () => ({ components: { TooltipProvider }, template: '<TooltipProvider><div class="p-6"><story /></div></TooltipProvider>' })],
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
