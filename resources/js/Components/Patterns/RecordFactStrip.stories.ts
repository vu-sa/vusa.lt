import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { CircleCheck, CircleDashed, Globe, TriangleAlert } from '@lucide/vue';

import RecordFactStrip, { type RecordFact } from './RecordFactStrip.vue';

const meta: Meta<typeof RecordFactStrip> = {
  title: 'Patterns/RecordFactStrip',
  component: RecordFactStrip,
  tags: ['autodocs'],
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
};

export default meta;
type Story = StoryObj<typeof RecordFactStrip>;

const institutionFacts: RecordFact[] = [
  {
    key: 'status',
    label: 'Būsena',
    status: { label: 'Aktyvi', role: 'success', icon: CircleCheck },
    detail: 'Kitas posėdis spalio 15 d.',
  },
  {
    key: 'type',
    group: 'status',
    label: 'VU SA organas',
    value: 'Taryba',
    detail: 'Vieši posėdžiai',
    surfaceClass: 'bg-brand/5',
    borderClass: 'border-brand/25',
    labelClass: 'text-brand',
  },
  { key: 'tenant', label: 'Padalinys', value: 'MIF' },
  { key: 'members', label: 'Nariai · 5', value: '5 atstovai' },
  { key: 'managers', label: 'Koordinatoriai', value: 'Rūta Petraitė' },
];

const meetingFacts: RecordFact[] = [
  {
    key: 'status',
    label: 'Būsena',
    status: { label: 'Neužpildyta', role: 'attention', icon: CircleDashed },
  },
  {
    key: 'visibility',
    group: 'status',
    label: 'Matomumas',
    labelIcon: Globe,
    tone: 'success',
    value: 'Matoma vusa.lt',
  },
  { key: 'time', label: 'Laikas', value: 'prieš 2 d. · 12:00' },
  {
    key: 'institution',
    label: 'Institucija',
    value: 'Vilniaus universiteto Matematikos ir informatikos fakulteto taryba',
    truncate: true,
  },
  { key: 'people', label: 'Atstovai', value: 'Jonas Jonaitis' },
];

const metadataOnlyFacts: RecordFact[] = [
  { key: 'email', label: 'El. paštas', value: 'vardas.pavarde@vusa.lt' },
  { key: 'phone', label: 'Telefonas', value: '+370 600 00000' },
  { key: 'years', label: 'Veiklos metai', value: '2023–2026' },
  { key: 'login', label: 'Paskutinis prisijungimas', value: 'Šią savaitę' },
];

export const InstitutionSummary: Story = {
  args: { facts: institutionFacts },
  render: args => ({
    components: { RecordFactStrip },
    setup: () => ({ args }),
    template: '<div class="bg-background p-6"><RecordFactStrip v-bind="args" /></div>',
  }),
};

export const MeetingSummaryWithEllipsis: Story = {
  args: { facts: meetingFacts },
  render: args => ({
    components: { RecordFactStrip },
    setup: () => ({ args }),
    template: '<div class="bg-background p-6"><RecordFactStrip v-bind="args" /></div>',
  }),
};

export const MetadataOnly: Story = {
  args: { facts: metadataOnlyFacts },
  render: args => ({
    components: { RecordFactStrip },
    setup: () => ({ args }),
    template: '<div class="bg-background p-6"><RecordFactStrip v-bind="args" /></div>',
  }),
};

export const OverdueAlert: Story = {
  args: {
    facts: [
      {
        key: 'status',
        label: 'Būsena',
        status: { label: 'Vėluoja', role: 'danger', icon: TriangleAlert },
        detail: 'Paskutinis posėdis prieš 45 d.',
      },
      { key: 'tenant', label: 'Padalinys', value: 'TSP' },
      { key: 'responsible', label: 'Atsakingas asmuo', value: 'Ieva Kazlauskaitė' },
    ],
  },
  render: args => ({
    components: { RecordFactStrip },
    setup: () => ({ args }),
    template: '<div class="bg-background p-6"><RecordFactStrip v-bind="args" /></div>',
  }),
};
