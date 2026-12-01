import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { expect, userEvent, waitFor } from 'storybook/test';

import { sampleAdventRoster } from '@/Features/Admin/Seasons/tree/ornament/sampleAdventRoster';
import { sampleEmblems } from '@/Features/Admin/Seasons/tree/ornament/sampleEmblems';
import { ORNAMENT_CATEGORIES } from '@/Features/Admin/Seasons/tree/ornament/types';
import { parseDate, todayIso } from '@/Utils/dateTime';
import type { AdventData, AllowedLooks, SeasonRewardsData, TreeOrnamentData } from '@/Features/Admin/Seasons/tree/live/types';

import ShowSeasonTree from './ShowSeasonTree.vue';

const ornament = (id: string, name: string, tenant: string, rest: Partial<TreeOrnamentData>): TreeOrnamentData => ({
  id,
  user: { id: `u-${id}`, name },
  tenant,
  kind: 'bulb',
  emblem: null,
  color: '#d94a3d',
  second_color: null,
  finish: 'plywood',
  cord: 'twine',
  border: 'straw',
  string_length: 50,
  x: 0.5,
  y: 0.5,
  greeting: null,
  greeting_hidden: false,
  hearts: 0,
  hung_at: '2026-12-05T18:40:00+02:00',
  ...rest,
});

const ornaments: TreeOrnamentData[] = [
  ornament('a', 'Gabija Petrauskaitė', 'VU SA MIF', { kind: 'straw', color: null, x: 0.47, y: 0.28, string_length: 40, greeting: 'Ramių švenčių visiems atstovams!', hearts: 4 }),
  ornament('b', 'Lukas Jankauskas', 'VU SA FsF', { color: '#d94a3d', x: 0.56, y: 0.43, string_length: 58, greeting: 'Ačiū už metus, iki sesijos!', hearts: 2 }),
  ornament('c', 'Austėja Kazlauskė', 'VU SA', { color: '#3f86c9', second_color: '#d9579b', x: 0.39, y: 0.58, string_length: 46 }),
  ornament('d', 'Mantas Vaitkus', 'VU SA EVAF', { kind: 'straw-garden', color: null, x: 0.64, y: 0.69, string_length: 66, greeting: 'Gražių švenčių ir sėkmės egzaminuose.', hearts: 7 }),
  ornament('e', 'Ieva Stankevičiūtė', 'VU SA ChGF', { color: '#5aa469', x: 0.3, y: 0.8, string_length: 38 }),
  ornament('f', 'Jonas Žukauskas', 'VU SA KF', { kind: 'straw-tall', color: null, x: 0.72, y: 0.82, string_length: 52, greeting: 'Happy holidays from KF!', hearts: 3 }),
  ornament('g', 'Emilija', 'VU SA', { kind: 'paper-star', color: null, x: 0.54, y: 0.34 }),
  ornament('h', 'Tomas', 'VU SA', { kind: 'felt-mitten', color: null, x: 0.47, y: 0.51 }),
  ornament('i', 'Ugnė', 'VU SA', { kind: 'ceramic-bell', color: null, x: 0.53, y: 0.66 }),
  ornament('j', 'Paulius', 'VU SA', { kind: 'wood-bird', color: null, x: 0.42, y: 0.77 }),
  ornament('k', 'Rūta', 'VU SA IF', { kind: 'logo-if', color: null, x: 0.6, y: 0.55, string_length: 44 }),
  ornament('l', 'Dovydas', 'VU SA KnF', { kind: 'logo-knf', color: null, finish: 'gilded', cord: 'ribbon', border: 'snow', x: 0.36, y: 0.68, string_length: 40, greeting: 'Linkėjimai iš Kauno!' }),
  ornament('m', 'Karolina', 'VU SA MF', { kind: 'logo-mf', color: null, finish: 'stained-glass', cord: 'gold', border: 'juosta', x: 0.58, y: 0.86, string_length: 56, greeting: 'Šviesių švenčių!' }),
  ornament('n', 'Simas', 'VU SA GMC', { kind: 'logo-gmc', color: null, finish: 'porcelain', cord: 'candy', x: 0.45, y: 0.42, string_length: 36 }),
];

const everyone: AllowedLooks = { finish: ['plywood'], cord: ['twine'], border: ['straw'] };
const personal: AllowedLooks = { finish: ['plywood', 'gilded', 'porcelain'], cord: ['twine', 'candy', 'ribbon'], border: ['straw', 'snow', 'fir'] };

/** Earned the personal tier; the padalinys is two institutions short. */
const rewards: SeasonRewardsData = {
  personal: { unlocked: true, green: 3, total: 3 },
  padalinys: { unlocked: false, tenant: null, tenants: [{ name: 'VU SA MIF', green: 15, total: 21, needed: 2 }] },
  tasks: { mine: true, padalinys: true },
};

/** Today is the 10th door, whatever day Storybook runs on; five doors are already open. */
const advent: AdventData = (() => {
  const midnight = parseDate(`${todayIso()} 00:00`)!;
  const openedDays = [1, 2, 3, 5, 8];
  return {
    today: 10,
    doors: sampleAdventRoster.map((kind, index) => {
      const day = index + 1;
      const opened = openedDays.includes(day);
      return {
        day,
        kind: opened ? kind : null,
        opensAt: new Date(midnight.getTime() + (day - 10) * 86_400_000).toISOString(),
        opened,
        empty: kind === null,
      };
    }),
  };
})();

const allowedKinds = [...ORNAMENT_CATEGORIES.flatMap(category => category.kinds), ...advent.doors.flatMap(door => door.kind ? [door.kind] : [])];

const meta: Meta<typeof ShowSeasonTree> = {
  title: 'Seasons/Tree page',
  component: ShowSeasonTree,
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
  args: {
    year: 2026,
    locked: true,
    locksAt: '2026-12-24T00:00:00+02:00',
    ornaments,
    emblems: sampleEmblems,
    heartedIds: [],
    mine: { ornament: null, allowedKinds, allowedLooks: personal, adjustUntil: null, rehangAt: null },
    advent,
    rewards,
    canModerate: false,
    me: { id: 'me', name: 'Test User' },
  },
};

export default meta;
type Story = StoryObj<typeof meta>;

/** `locked: false` would try to join the live channel, which Storybook has no server for. */
export const Open: Story = { args: { locked: false } };
export const OpenDark: Story = { args: { locked: false }, globals: { surface: 'admin', theme: 'dark' } };
export const Locked: Story = {};

const mine = { ...ornaments[2]!, user: { id: 'me', name: 'Test User' } };
const withMine = [...ornaments.filter(other => other.id !== 'c'), mine];
const hung = { ornament: mine, allowedKinds, allowedLooks: personal, adjustUntil: null, rehangAt: null };

/** Your ornament is hung: "Rasti mano" swings it and lights it up for a moment, without opening it. */
export const FindMine: Story = {
  args: { locked: false, ornaments: withMine, mine: hung },
  play: async ({ canvasElement }) => {
    await userEvent.click(canvasElement.querySelector<HTMLElement>('[data-slot="tree-find-mine"]')!);
    await waitFor(() => expect(canvasElement.querySelector('[data-slot="ornament-lit"]')).not.toBeNull());
  },
};

/** The last day before the lock reads "today at 24:00". */
export const LastDay: Story = {
  args: {
    locked: false,
    locksAt: (() => {
      const midnight = new Date();
      midnight.setHours(24, 0, 0, 0);
      return midnight.toISOString();
    })(),
  },
};

/** The box opens the whole collection, VU SA logos included, with the materials, strings and card borders earned so far. */
export const ChooseOrnament: Story = {
  args: { locked: false, mine: { ornament: null, allowedKinds, allowedLooks: personal, adjustUntil: null, rehangAt: null } },
  play: async ({ canvasElement }) => {
    await userEvent.click(canvasElement.querySelector<HTMLElement>('[data-slot="ornament-box"]')!);
    await waitFor(() => expect(document.querySelector('[data-slot="ornament-chooser"]')).not.toBeNull());
    await expect(document.querySelector('[data-category="vusa"] button[data-kind="logo-kendo"]')).toBeInTheDocument();
    await expect(document.querySelector('[data-category="clubs"]')).not.toBeInTheDocument();
    for (const kind of ['paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird', 'logo-kendo', 'logo-knf']) {
      const option = document.querySelector<HTMLElement>(`[data-slot="ornament-chooser"] button[data-kind="${kind}"]`)!;
      await userEvent.click(option);
      await expect(option).toHaveAttribute('aria-pressed', 'true');
    }
  },
};

/** Nothing earned yet: the finer looks are locked, with exactly what is missing under them. */
export const LooksLocked: Story = {
  args: {
    locked: false,
    mine: { ornament: null, allowedKinds, allowedLooks: everyone, adjustUntil: null, rehangAt: null },
    rewards: {
      personal: { unlocked: false, green: 1, total: 2 },
      padalinys: { unlocked: false, tenant: null, tenants: [{ name: 'VU SA MIF', green: 15, total: 21, needed: 2 }] },
      tasks: { mine: true, padalinys: true },
    },
  },
  play: async ({ canvasElement }) => {
    await userEvent.click(canvasElement.querySelector<HTMLElement>('[data-slot="ornament-box"]')!);
    await waitFor(() => expect(document.querySelector('[data-slot="ornament-looks"]')).not.toBeNull());
    await userEvent.click(document.querySelector<HTMLElement>('[data-slot="ornament-chooser"] button[data-kind="logo-knf"]')!);
    await userEvent.click(document.querySelector<HTMLElement>('[data-look="finish"] [data-option="stained-glass"]')!);
    await expect(document.querySelector('[data-look="finish"] [data-slot="ornament-look-note"]')?.textContent).toContain('15');
  },
};

/** The advent calendar: today's door glows; opening one shows what was behind it. */
export const AdventCalendar: Story = {
  args: { locked: false },
  play: async ({ canvasElement }) => {
    await userEvent.click(canvasElement.querySelector<HTMLElement>('[data-slot="advent-open"]')!);
    await waitFor(() => expect(document.querySelector('[data-slot="advent-calendar"]')).not.toBeNull());
    await userEvent.click(document.querySelector<HTMLElement>('[data-slot="advent-calendar"] button[data-day="1"]')!);
    const reveal = await waitFor(() => {
      const dialog = document.querySelector('[data-slot="advent-inspect"]');
      expect(dialog).toBeInTheDocument();
      return dialog!;
    });
    await expect(reveal).toHaveTextContent('KnF pelėda');
    await expect(reveal).not.toHaveTextContent('Jau tavo dėžutėje.');
    await expect(reveal.querySelector('[data-slot="advent-choose"]')).toBeVisible();
  },
};

/** Your own ornament opens in a dialog framed in your card border, where the greeting is written. */
export const WriteGreeting: Story = {
  args: { locked: false, ornaments: withMine, mine: hung },
  play: async ({ canvasElement }) => {
    const ownLine = [...canvasElement.querySelectorAll<HTMLElement>('[data-slot="tree-timeline"] li > button:first-child')]
      .find(line => line.textContent?.includes('Test User'))!;
    await userEvent.click(ownLine);
    await waitFor(() => expect(document.querySelector('[data-slot="ornament-greeting-form"]')).not.toBeNull());
  },
};

/** On a phone: pinch with two fingers, or use the zoom buttons in the corner. */
export const Phone: Story = {
  args: { locked: false, ornaments: withMine, mine: hung },
  globals: { surface: 'admin', viewport: { value: 'mobile1', isRotated: false } },
};

/** Carrying with the keyboard: arrows move the ornament, Enter hangs it, Esc cancels. */
export const KeyboardPlacement: Story = {
  args: { locked: false },
  play: async ({ canvasElement }) => {
    const slot = (name: string) => canvasElement.querySelector<HTMLElement>(`[data-slot="${name}"]`)!;
    await userEvent.click(slot('tree-hang'));
    await userEvent.keyboard('{ArrowUp}{ArrowUp}{ArrowLeft}');
    await expect(slot('tree-placement-status').textContent?.trim()).not.toBe('');
  },
};

interface WeatherArgs {
  snowSettled: number;
  snowfall: 0 | 1 | 2 | 3;
  cloudCover: number;
  wind: number;
}

/**
 * Try the season and the weather: drag "snowSettled" 0–100 (Dec 1 → Dec 24), pick how hard it is
 * snowing in Vilnius and how windy it is; switch the theme in the toolbar.
 */
export const SeasonAndWeather: StoryObj<WeatherArgs> = {
  name: 'Season and weather (controls)',
  args: { snowSettled: 60, snowfall: 2, cloudCover: 60, wind: 6 },
  argTypes: {
    snowSettled: { control: { type: 'range', min: 0, max: 100, step: 1 }, description: 'Snow settled on the branches (season progress, %)' },
    snowfall: { control: { type: 'inline-radio' }, options: [0, 1, 2, 3], description: 'Snowing now: none, light, moderate, heavy' },
    cloudCover: { control: { type: 'range', min: 0, max: 100, step: 5 }, description: 'Cloud cover, % of the sky' },
    wind: { control: { type: 'range', min: 0, max: 15, step: 0.5 }, description: 'Wind in m/s (drifts the falling snow)' },
  },
  render: args => ({
    components: { ShowSeasonTree },
    setup: () => ({ args, base: meta.args }),
    template: `
      <ShowSeasonTree
        v-bind="base"
        :locked="false"
        :snow-cover="args.snowSettled / 100"
        :weather="{ city: 'vilnius', snow: Number(args.snowfall), condition: Number(args.snowfall) > 0 ? 'snow' : (args.cloudCover > 30 ? 'cloudy' : 'clear'), cloudCover: args.cloudCover, wind: args.wind, isDay: true, temperature: -3, feelsLike: -8 }"
      />
    `,
  }),
};
