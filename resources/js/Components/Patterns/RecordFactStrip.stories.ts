import { CircleCheck, Globe } from '@lucide/vue';

import preview from '#storybook/preview';

import RecordFactStrip, { type RecordFact } from './RecordFactStrip.vue';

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
  { key: 'visibility', label: 'Matomumas', value: 'Matoma vusa.lt' },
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

/** Key-fact mini-cards displayed in `RecordPage` headers. */
const meta = preview.meta({
  title: 'Admin/Patterns/RecordFactStrip',
  component: RecordFactStrip,
  globals: { surface: 'admin' },
  parameters: { a11y: { test: 'error' } },
  decorators: [() => ({ template: '<div class="bg-background p-6"><story /></div>' })],
  args: { facts: institutionFacts },
});

export default meta;

export const InstitutionSummary = meta.story();

export const MeetingWithLongName = meta.story({
  args: { facts: meetingFacts },
});

export const MetadataOnly = meta.story({
  args: { facts: metadataOnlyFacts },
});

/** Secondary state keeps its timestamp; the record's own status sits under its title. */
export const SecondaryStatus = meta.story({
  args: {
    facts: [
      { key: 'members', size: 'short', label: 'Gavėjai', value: 50 },
      { key: 'synced', label: 'Sinchronizuota', value: 'prieš 2 d.', status: { label: 'Pavyko', role: 'success', icon: CircleCheck } },
    ],
  },
});

/** Content-wide one-line cards whose icon and tint carry the state (the institution record). */
export const Compact = meta.story({
  args: {
    density: 'compact',
    facts: [
      { key: 'status', label: 'Veiklos būklė', status: { label: 'Aktyvi', role: 'success', icon: CircleCheck }, detail: 'Paskutinis posėdis: 2026 m. lapkričio 23 d.' },
      { key: 'visibility', size: 'short', label: 'Posėdžiai', icon: Globe, value: 'Vieši posėdžiai' },
    ],
  },
});
