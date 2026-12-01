import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { CircleCheck } from '@lucide/vue';

import RecordFactStrip, { type RecordFact } from './RecordFactStrip.vue';

const meta: Meta<typeof RecordFactStrip> = {
  title: 'Record pages/Components/Facts',
  component: RecordFactStrip,
  tags: ['autodocs'],
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
};

export default meta;
type Story = StoryObj<typeof RecordFactStrip>;

const institutionFacts: RecordFact[] = [
  {
    key: 'type',
    label: 'VU SA organas',
    value: 'Taryba',
    detail: 'Vieši posėdžiai',
    labelClass: 'text-brand',
  },
  { key: 'tenant', size: 'short', label: 'Padalinys', value: 'MIF' },
  { key: 'members', label: 'Nariai · 5', value: '5 atstovai' },
  { key: 'managers', label: 'Koordinatoriai', value: 'Rūta Petraitė' },
];

const meetingFacts: RecordFact[] = [
  {
    key: 'visibility',
    label: 'Matomumas',
    value: 'Matoma vusa.lt',
  },
  { key: 'time', size: 'short', label: 'Laikas', value: 'prieš 2 d. · 12:00' },
  {
    key: 'institution',
    label: 'Institucija',
    value: 'Vilniaus universiteto Matematikos ir informatikos fakulteto taryba',
    size: 'long',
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

export const MeetingWithLongName: Story = {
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

/** A secondary state keeps the value it happened at. The record's own status sits under its title. */
export const SecondaryStatus: Story = {
  args: {
    facts: [
      { key: 'members', size: 'short', label: 'Gavėjai', value: 50 },
      { key: 'synced', label: 'Sinchronizuota', value: 'prieš 2 d.', status: { label: 'Pavyko', role: 'success', icon: CircleCheck } },
    ],
  },
  render: args => ({
    components: { RecordFactStrip },
    setup: () => ({ args }),
    template: '<div class="bg-background p-6"><RecordFactStrip v-bind="args" /></div>',
  }),
};
