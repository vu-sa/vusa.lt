import preview from '#storybook/preview';
import { representativeWorkspaces } from '@/mocks/adminPageStory';
import { withPageProps } from '@/mocks/withPageProps';
import { at, dayAt } from '@/Pages/Admin/recordPageFixtures';
import { InstitutionScope } from '@/Types/enums';
import type { ImageData } from '@/Types/media';

import AttentionQueue from './AttentionQueue.vue';
import CreateShortcuts from './CreateShortcuts.vue';
import HomeHero from './HomeHero.vue';
import HomeInstitutionsSection from './HomeInstitutionsSection.vue';
import InstitutionAttentionList from './InstitutionAttentionList.vue';
import QuickAccess from './QuickAccess.vue';
import RecentlyEditedList from './RecentlyEditedList.vue';
import SiteContentLists from './SiteContentLists.vue';
import type {
  HomeCalendarPreview,
  HomeMeeting,
  HomeNewsPreview,
  HomeRecentRecord,
  InstitutionActivityInsight,
} from './types';
import UpcomingMeetingsList from './UpcomingMeetingsList.vue';

const tasks = () => [
  {
    id: '1',
    name: 'Užpildyti darbotvarkę',
    due_date: at(-3),
    is_overdue: true,
    taskable_type: 'meeting',
    taskable_id: 'm1',
    taskable: { id: 'm1', name: 'Senato posėdis' },
  },
  {
    id: '2',
    name: 'Patvirtinti rezervaciją',
    due_date: at(2),
    is_overdue: false,
    taskable_type: 'reservation',
    taskable_id: 'r1',
    taskable: { id: 'r1', name: 'Projektorius' },
  },
  {
    id: '3',
    name: 'Fiksuoti posėdį',
    due_date: at(20),
    is_overdue: false,
    taskable_type: 'institution',
    taskable_id: 'i1',
    taskable: { id: 'i1', name: 'VU MIF studentų atstovybė' },
  },
];

const institutionRows = (): InstitutionActivityInsight[] => [
  {
    id: 'inst-req-multi',
    name: 'MIF taryba',
    governance_scope: InstitutionScope.University,
    is_active: true,
    can_record: false,
    is_followed: false,
    activity_request: {
      id: 'req-1',
      campaign_type: 'activity_confirmation',
      period_start: dayAt(-64),
      period_end: dayAt(-30),
      expires_at: at(5),
      answer_url: '#',
      incomplete_meetings_count: null,
      pending_count: 3,
    },
  },
  {
    id: 'inst-req-followed',
    name: 'VU Senato studijų komitetas',
    governance_scope: InstitutionScope.University,
    is_active: true,
    can_record: false,
    is_followed: true,
    activity_request: {
      id: 'req-2',
      campaign_type: 'missing_meetings',
      period_start: dayAt(-35),
      period_end: dayAt(0),
      expires_at: at(9),
      answer_url: '#',
      incomplete_meetings_count: 2,
      pending_count: 1,
    },
  },
  {
    id: 'inst-overdue',
    name: 'Informatikos SPK',
    governance_scope: InstitutionScope.University,
    is_active: true,
    tracks_periodicity: true,
    can_record: true,
    is_followed: false,
    status: 'overdue',
    requires_action: true,
    priority: 50,
    effective_days_since_activity: 48,
  },
  {
    id: 'inst-approaching-followed',
    name: 'Programų sistemų SPK',
    governance_scope: InstitutionScope.University,
    is_active: true,
    tracks_periodicity: true,
    can_record: true,
    is_followed: true,
    status: 'approaching',
    requires_action: true,
    priority: 30,
    effective_days_since_activity: 26,
  },
  {
    id: 'inst-followed-only',
    name: 'VU Senatas',
    governance_scope: InstitutionScope.University,
    is_active: true,
    tracks_periodicity: true,
    can_record: false,
    is_followed: true,
    status: 'healthy',
    requires_action: false,
    priority: 0,
    effective_days_since_activity: 11,
  },
];

const meetings = (): HomeMeeting[] => [
  {
    id: 'm1',
    title: 'MIF tarybos posėdis',
    start_time: at(2),
    institution_name: 'MIF taryba',
    institution_id: 'inst-1',
    tenant_id: 3,
    institution_is_active: true,
    is_followed: false,
  },
  {
    id: 'm2',
    title: 'VU Senato posėdis',
    start_time: at(5),
    institution_name: 'VU Senatas',
    institution_id: 'inst-2',
    tenant_id: 1,
    institution_is_active: true,
    is_followed: true,
  },
  {
    id: 'm3',
    title: 'Informatikos SPK posėdis',
    start_time: at(9),
    institution_name: 'Informatikos SPK',
    institution_id: 'inst-3',
    tenant_id: 3,
    institution_is_active: true,
    is_followed: false,
  },
  {
    id: 'm4',
    title: 'VU SA Parlamento posėdis',
    start_time: at(14),
    institution_name: 'VU SA Parlamentas',
    institution_id: 'inst-4',
    tenant_id: 1,
    institution_is_active: true,
    is_followed: true,
  },
  {
    id: 'm5',
    title: 'Akademinių reikalų komisijos posėdis',
    start_time: at(21),
    institution_name: 'Akademinių reikalų komisija',
    institution_id: 'inst-5',
    tenant_id: 1,
    institution_is_active: true,
    is_followed: false,
  },
];

const leadPhoto: ImageData = {
  id: 1,
  url: '/images/placeholders/foto1.jpg',
  thumb: '/images/placeholders/foto1.jpg',
  srcset: null,
  width: 1600,
  height: 900,
  focal_point: null,
  alt: null,
  author: null,
};

const events = (): HomeCalendarPreview[] => [
  {
    id: 1,
    title: 'Pirmakursių stovykla',
    date: at(8),
    end_date: at(10),
    is_all_day: true,
    public_url: '#',
  },
  {
    id: 2,
    title: 'Studentų atstovų mokymai',
    date: at(15),
    end_date: null,
    is_all_day: false,
    public_url: '#',
  },
  {
    id: 3,
    title: 'VU SA Parlamento posėdis',
    date: at(22),
    end_date: null,
    is_all_day: false,
    public_url: '#',
  },
];

const news = (): HomeNewsPreview[] => [
  {
    id: 1,
    title: 'Prasideda socialinių stipendijų prašymų teikimas',
    permalink: 'stipendijos',
    lang: 'lt',
    publish_time: at(-2),
    image: leadPhoto,
    public_url: '#',
  },
  {
    id: 2,
    title: 'Renkami studentų atstovai fakultetų tarybose',
    permalink: 'atstovai',
    lang: 'lt',
    publish_time: at(-9),
    image: null,
    public_url: '#',
  },
  {
    id: 3,
    title: 'Paskelbti akademinio sąžiningumo tyrimo rezultatai',
    permalink: 'tyrimas',
    lang: 'lt',
    publish_time: at(-16),
    image: null,
    public_url: '#',
  },
];

const recentRecords = (): HomeRecentRecord[] => [
  {
    type: 'meeting',
    id: 'm1',
    title: 'Senato posėdis',
    href: '/mano/meetings/m1',
    changed_at: at(-0.1),
  },
  {
    type: 'institution',
    id: 'i1',
    title: 'VU MIF taryba',
    href: '/mano/institutions/i1',
    governance_scope: InstitutionScope.University,
    changed_at: at(-2),
  },
  {
    type: 'news',
    id: 'n1',
    title: 'Socialinių stipendijų tvarka',
    href: '/mano/news/n1/edit',
    changed_at: at(-5),
  },
];

/** Pradžia (admin home) blocks: hero, quick actions, quick access, unified institutions, meetings, site content, recently edited and tasks. */
const meta = preview.meta({
  title: 'Admin/Home and account/Home parts',
  component: HomeInstitutionsSection,
  subcomponents: {
    HomeHero,
    CreateShortcuts,
    QuickAccess,
    InstitutionAttentionList,
    UpcomingMeetingsList,
    SiteContentLists,
    RecentlyEditedList,
    AttentionQueue,
  },
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  decorators: [withPageProps({ adminNavigation: { workspaces: representativeWorkspaces } })],
});

export default meta;

export const Hero = meta.story({
  render: () => ({
    components: { HomeHero },
    setup: () => ({
      image: { url: '/images/placeholders/foto1.jpg', srcset: null, focalPoint: '50% 35%' },
    }),
    template:
      '<div class="max-w-5xl bg-background p-6 text-foreground"><HomeHero greeting="Labas, Ieva" :image height="medium" /></div>',
  }),
});

export const QuickActions = meta.story({
  render: () => ({
    components: { CreateShortcuts },
    setup: () => ({
      draft: {
        name: 'Pirmakursių stovykla',
        count: 3,
        start_time: Date.parse(at(8)),
        end_time: Date.parse(at(10)),
      },
    }),
    template: `
      <div class="grid max-w-4xl gap-8 bg-background p-6 text-foreground md:grid-cols-2">
        <CreateShortcuts />
        <CreateShortcuts :reservation-draft="draft" />
      </div>`,
  }),
});

export const QuickAccessTiles = meta.story({
  render: () => ({
    components: { QuickAccess },
    setup: () => ({
      registrationForms: [
        { key: 'member' as const, href: '/mano/forms/1' },
        { key: 'student_rep' as const, href: '/mano/forms/2' },
      ],
    }),
    template:
      '<div class="max-w-5xl bg-background p-6 text-foreground"><QuickAccess :registration-forms="registrationForms" /></div>',
  }),
});

/** Every row kind in Pradžia's merged Institucijos panel: multiple pending requests, request + followed, own overdue, own approaching + followed, and followed only. */
export const Institutions = meta.story({
  render: () => ({
    components: { HomeInstitutionsSection },
    setup: () => ({ rows: institutionRows() }),
    template: `
      <div class="max-w-3xl bg-background p-6 text-foreground">
        <HomeInstitutionsSection :institutions="rows" :followed-total="3" :requests-total="4" />
      </div>`,
  }),
});

export const Meetings = meta.story({
  render: () => ({
    components: { UpcomingMeetingsList },
    setup: () => ({ meetings: meetings() }),
    template:
      '<div class="max-w-3xl bg-background p-6 text-foreground"><UpcomingMeetingsList :meetings="meetings" :total="7" href="/mano/meetings" /></div>',
  }),
});

export const SiteContent = meta.story({
  render: () => ({
    components: { SiteContentLists },
    setup: () => ({ events: events(), news: news() }),
    template:
      '<div class="max-w-5xl bg-background p-6 text-foreground"><SiteContentLists :events="events" :news="news" /></div>',
  }),
});

export const RecentlyEdited = meta.story({
  render: () => ({
    components: { RecentlyEditedList },
    setup: () => ({ records: recentRecords() }),
    template:
      '<div class="max-w-3xl bg-background p-6 text-foreground"><RecentlyEditedList :records="records" /></div>',
  }),
});

export const AttentionQueueWithTasks = meta.story({
  render: () => ({
    components: { AttentionQueue },
    setup: () => ({ tasks: tasks(), stats: { total: 3, overdue: 1, dueSoon: 1 } }),
    template:
      '<div class="max-w-3xl bg-background p-6 text-foreground"><AttentionQueue :tasks="tasks" :stats="stats" more-href="/mano/tasks" /></div>',
  }),
});

export const AttentionQueueEmpty = meta.story({
  tags: ['variant'],
  render: () => ({
    components: { AttentionQueue },
    setup: () => ({ stats: { total: 0, overdue: 0, dueSoon: 0 } }),
    template:
      '<div class="max-w-3xl bg-background p-6 text-foreground"><AttentionQueue :tasks="[]" :stats="stats" more-href="/mano/tasks" /></div>',
  }),
});

export const AttentionQueueDarkCheck = AttentionQueueWithTasks.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
