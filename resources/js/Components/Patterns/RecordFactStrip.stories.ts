import { CircleCheck, Globe } from '@lucide/vue';

import preview from '#storybook/preview';

import RecordFactStrip, { type RecordFact } from './RecordFactStrip.vue';

const problemFacts: RecordFact[] = [
  { key: 'occurred_at', size: 'short', label: 'Data', value: '2026-11-12' },
  { key: 'tenant', size: 'short', label: 'Padalinys', value: 'VU SA MIF' },
  { key: 'responsible', label: 'Atsakingas asmuo', value: 'Rūta Petraitė' },
  {
    key: 'categories',
    size: 'long',
    label: 'Kategorijos',
    value: 'Studijų kokybė, Egzaminų ir atsiskaitymų tvarka, Tvarkaraščiai',
  },
];

const metadataOnlyFacts: RecordFact[] = [
  { key: 'email', label: 'El. paštas', value: 'vardas.pavarde@vusa.lt' },
  { key: 'phone', label: 'Telefonas', value: '+370 600 00000' },
  { key: 'years', label: 'Veiklos metai', value: '2023–2026' },
  { key: 'login', label: 'Paskutinis prisijungimas', value: 'Šią savaitę' },
];

/**
 * Use this strip in a record header for facts worth seeing at a glance, such as a date, contact or related record.
 * Use the record's status line for its main status.
 */
const meta = preview.meta({
  title: 'Admin UI/Record parts/Fact strip',
  component: RecordFactStrip,
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="bg-background p-6"><story /></div>' })],
  args: { facts: problemFacts },
});

export default meta;

/** The problem record; most others use `Compact`. */
export const ProblemSummary = meta.story();

export const MetadataOnly = meta.story({
  args: { facts: metadataOnlyFacts },
});

/** Secondary state keeps its timestamp; the record's own status sits under its title. */
export const SecondaryStatus = meta.story({
  args: {
    facts: [
      { key: 'members', size: 'short', label: 'Gavėjai', value: 50 },
      {
        key: 'synced',
        label: 'Sinchronizuota',
        value: 'prieš 2 d.',
        status: { label: 'Pavyko', role: 'success', icon: CircleCheck },
      },
    ],
  },
});

/** Content-wide one-line cards whose icon and tint carry the state (the institution record). */
export const Compact = meta.story({
  args: {
    density: 'compact',
    facts: [
      {
        key: 'status',
        label: 'Veiklos būklė',
        status: { label: 'Aktyvi', role: 'success', icon: CircleCheck },
        detail: 'Paskutinis posėdis: 2026 m. lapkričio 23 d.',
      },
      {
        key: 'visibility',
        size: 'short',
        label: 'Posėdžiai',
        icon: Globe,
        value: 'Vieši posėdžiai',
      },
    ],
  },
});
