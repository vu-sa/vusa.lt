import preview from '#storybook/preview';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { withPageProps } from '@/mocks/withPageProps';
import type { BadgeVariants } from '@/Components/ui/badge';
import TableFrame from '@/Components/Collection/TableFrame.vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';

import {
  CellTooltip,
  DateCell,
  TagList,
  TruncatedBadge,
  TruncatedLink,
  TruncatedText,
} from './cells';

const DAY = 24 * 60 * 60 * 1000;
const daysAgo = (days: number) => new Date(Date.now() - days * DAY).toISOString();

const sampleTags = [
  { id: 1, title: { lt: 'Akademinė informacija', en: 'Academic information' } },
  { id: 2, title: { lt: 'Senatas', en: 'Senate' } },
  { id: 3, title: { lt: 'Stipendijos', en: 'Scholarships' } },
  { id: 4, title: { lt: 'Studijų kokybė', en: 'Study quality' } },
  { id: 5, title: { lt: 'Tarptautiniai ryšiai', en: 'International relations' } },
];

const BADGE_VARIANTS: NonNullable<BadgeVariants['variant']>[] = [
  'secondary',
  'outline',
  'default',
  'success',
  'warning',
  'destructive',
];

interface TableCellsArgs {
  text: string;
  lines: 1 | 2 | 3;
  containerWidth: number;
  dateMode: 'absolute' | 'relative';
  badgeVariant: NonNullable<BadgeVariants['variant']>;
  maxVisibleTags: number;
}

/**
 * Use these parts for truncated text, links, tags or dates in table cells.
 * Their tooltips reveal clipped text or the full date behind a relative one.
 */
const meta = preview.type<{ args: TableCellsArgs }>().meta({
  title: 'Admin UI/Lists and tables/Table cells',
  component: TruncatedText,
  subcomponents: { TruncatedLink, TruncatedBadge, DateCell, TagList, CellTooltip },
  globals: { surface: 'admin' },
  decorators: [withPageProps(defaultPageProps()), () => ({ template: '<div class="p-6"><story /></div>' })],
  argTypes: {
    text: { control: 'text' },
    lines: { control: 'inline-radio', options: [1, 2, 3] },
    containerWidth: { control: { type: 'range', min: 120, max: 400, step: 20 } },
    dateMode: { control: 'inline-radio', options: ['absolute', 'relative'] },
    badgeVariant: { control: 'select', options: BADGE_VARIANTS },
    maxVisibleTags: { control: { type: 'range', min: 1, max: 5, step: 1 } },
  },
  args: {
    text: 'Matematikos ir informatikos fakulteto studijų programų komiteto posėdis dėl rudens semestro tvarkaraščio',
    lines: 1,
    containerWidth: 220,
    dateMode: 'relative',
    badgeVariant: 'secondary',
    maxVisibleTags: 2,
  },
  parameters: {
    controls: { include: ['text', 'lines', 'containerWidth', 'dateMode', 'badgeVariant', 'maxVisibleTags'] },
  },
});

export default meta;

/** Shrink `containerWidth` to see truncation and hover tooltips activate automatically. */
export const Playground = meta.story({
  render: args => ({
    components: {
      DateCell,
      Table,
      TableBody,
      TableCell,
      TableFrame,
      TableHead,
      TableHeader,
      TableRow,
      TagList,
      TruncatedBadge,
      TruncatedLink,
      TruncatedText,
    },
    setup: () => ({ args, sampleTags, recentDate: daysAgo(2) }),
    template: `
      <div class="max-w-4xl"><TableFrame>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Nuoroda</TableHead>
              <TableHead>Aprašymas</TableHead>
              <TableHead>Žymeklis</TableHead>
              <TableHead>Data</TableHead>
              <TableHead>Žymos</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow>
              <TableCell :style="{ width: args.containerWidth + 'px', maxWidth: args.containerWidth + 'px' }">
                <TruncatedLink href="#record" :text="args.text" :lines="args.lines" />
              </TableCell>
              <TableCell :style="{ width: args.containerWidth + 'px', maxWidth: args.containerWidth + 'px' }">
                <TruncatedText :text="args.text" :lines="args.lines" />
              </TableCell>
              <TableCell class="max-w-36">
                <TruncatedBadge :text="args.text" :variant="args.badgeVariant" />
              </TableCell>
              <TableCell class="whitespace-nowrap">
                <DateCell :date="recentDate" :mode="args.dateMode" />
              </TableCell>
              <TableCell class="max-w-64">
                <TagList :items="sampleTags" :max-visible="args.maxVisibleTags" />
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </TableFrame></div>
    `,
  }),
});

/** Fixed comparison of truncation clamp depths, external links, empty fallbacks and date modes. */
export const CellGallery = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: {
      DateCell,
      Table,
      TableBody,
      TableCell,
      TableFrame,
      TableHead,
      TableHeader,
      TableRow,
      TagList,
      TruncatedBadge,
      TruncatedLink,
      TruncatedText,
    },
    setup: () => ({
      sampleTags,
      yesterday: daysAgo(1),
      fixedDate: '2026-09-14T09:30:00Z',
    }),
    template: `
      <div class="max-w-4xl"><TableFrame>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Komponentas</TableHead>
              <TableHead>Įprastas</TableHead>
              <TableHead>Trumpinamas / tuščias</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow>
              <TableCell class="font-medium">TruncatedText</TableCell>
              <TableCell class="max-w-52"><TruncatedText text="Trumpas įrašas" /></TableCell>
              <TableCell class="max-w-52 space-y-2">
                <TruncatedText text="Labai ilgas posėdžio darbotvarkės klausimo pavadinimas, netelpantis vienoje eilutėje." :lines="2" />
                <TruncatedText :text="null" />
              </TableCell>
            </TableRow>
            <TableRow>
              <TableCell class="font-medium">TruncatedLink</TableCell>
              <TableCell class="max-w-52"><TruncatedLink href="#internal" text="VU Senatas" /></TableCell>
              <TableCell class="max-w-52">
                <TruncatedLink href="https://www.vusa.lt" external text="Išorinė nuoroda į Vilniaus universiteto Studentų atstovybės svetainę" />
              </TableCell>
            </TableRow>
            <TableRow>
              <TableCell class="font-medium">TruncatedBadge</TableCell>
              <TableCell class="max-w-40"><TruncatedBadge text="VU SA MIF" variant="outline" /></TableCell>
              <TableCell class="max-w-40"><TruncatedBadge text="Tarptautinių santykių ir politikos mokslų institutas" variant="secondary" /></TableCell>
            </TableRow>
            <TableRow>
              <TableCell class="font-medium">DateCell</TableCell>
              <TableCell><DateCell :date="fixedDate" mode="absolute" /></TableCell>
              <TableCell><DateCell :date="yesterday" mode="relative" /></TableCell>
            </TableRow>
            <TableRow>
              <TableCell class="font-medium">TagList</TableCell>
              <TableCell><TagList :items="sampleTags.slice(0, 2)" :max-visible="3" /></TableCell>
              <TableCell><TagList :items="sampleTags" :max-visible="2" /></TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </TableFrame></div>
    `,
  }),
});
