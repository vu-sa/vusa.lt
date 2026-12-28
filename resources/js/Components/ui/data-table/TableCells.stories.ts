import preview from '#storybook/preview';
import TableFrame from '@/Components/Collection/TableFrame.vue';
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/Components/ui/table';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { withPageProps } from '@/mocks/withPageProps';

import { CellTooltip, DateCell, TruncatedText } from './cells';

const DAY = 24 * 60 * 60 * 1000;
const daysAgo = (days: number) => new Date(Date.now() - days * DAY).toISOString();

interface TableCellsArgs {
  text: string;
  lines: 1 | 2 | 3;
  containerWidth: number;
  dateMode: 'absolute' | 'relative';
}

/**
 * Use these parts for truncated text, links, tags or dates in table cells.
 * Their tooltips reveal clipped text or the full date behind a relative one.
 */
const meta = preview.type<{ args: TableCellsArgs }>().meta({
  title: 'Admin UI/Lists and tables/Table cells',
  component: TruncatedText,
  subcomponents: { DateCell, CellTooltip },
  globals: { surface: 'admin' },
  decorators: [
    withPageProps(defaultPageProps()),
    () => ({ template: '<div class="p-6"><story /></div>' }),
  ],
  argTypes: {
    text: { control: 'text' },
    lines: { control: 'inline-radio', options: [1, 2, 3] },
    containerWidth: { control: { type: 'range', min: 120, max: 400, step: 20 } },
    dateMode: { control: 'inline-radio', options: ['absolute', 'relative'] },
  },
  args: {
    text: 'Matematikos ir informatikos fakulteto studijų programų komiteto posėdis dėl rudens semestro tvarkaraščio',
    lines: 1,
    containerWidth: 220,
    dateMode: 'relative',
  },
  parameters: {
    controls: { include: ['text', 'lines', 'containerWidth', 'dateMode'] },
  },
});

export default meta;

/** Shrink `containerWidth` to see truncation and hover tooltips activate automatically. */
export const Playground = meta.story({
  render: (args) => ({
    components: {
      DateCell,
      Table,
      TableBody,
      TableCell,
      TableFrame,
      TableHead,
      TableHeader,
      TableRow,
      TruncatedText,
    },
    setup: () => ({ args, recentDate: daysAgo(2) }),
    template: `
      <div class="max-w-4xl"><TableFrame>
        <Table>
          <TableHeader>
            <TableRow>
              <TableHead>Aprašymas</TableHead>
              <TableHead>Data</TableHead>
            </TableRow>
          </TableHeader>
          <TableBody>
            <TableRow>
              <TableCell :style="{ width: args.containerWidth + 'px', maxWidth: args.containerWidth + 'px' }">
                <TruncatedText :text="args.text" :lines="args.lines" />
              </TableCell>
              <TableCell class="whitespace-nowrap">
                <DateCell :date="recentDate" :mode="args.dateMode" />
              </TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </TableFrame></div>
    `,
  }),
});

/** Fixed comparison of truncation clamp depths, empty fallbacks and date modes. */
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
      TruncatedText,
    },
    setup: () => ({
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
              <TableCell class="font-medium">DateCell</TableCell>
              <TableCell><DateCell :date="fixedDate" mode="absolute" /></TableCell>
              <TableCell><DateCell :date="yesterday" mode="relative" /></TableCell>
            </TableRow>
          </TableBody>
        </Table>
      </TableFrame></div>
    `,
  }),
});
