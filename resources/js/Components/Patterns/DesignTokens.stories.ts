import { CalendarClock } from '@lucide/vue';
import { expect, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import DesignTokens from '@/Components/Shared/DesignTokens.vue';
import { Badge } from '@/Components/ui/badge';
import { controlVariants } from '@/Components/ui/control';
import { entityTypeRegistry, FAMILY, familyColor } from '@/Constants/entityTypes';
import {
  contentStatuses,
  reservationResourceStatuses,
  taskStatuses,
} from '@/Constants/statusIcons';

import EntityTypeMark from './EntityTypeMark.vue';
import PreviewChipList from './PreviewChipList.vue';
import StatusBadge from './StatusBadge.vue';
import StatusMark from './StatusMark.vue';
import StatusText from './StatusText.vue';

/**
 * Every colour, typeface, size, corner and tag in Mano VU SA, read from `resources/css`. Swatches paint with the
 * page's own variables, so switch Theme in the toolbar to see the dark values.
 */
const meta = preview.meta({
  title: 'Admin UI/Foundations/Design tokens',
  component: DesignTokens,
  globals: { surface: 'admin' },
  parameters: { controls: { disable: true } },
});

export default meta;

export const Colours = meta.story({
  args: { show: 'colours', surface: 'admin' },
  play: async ({ canvasElement }) => {
    // A token the sheet cannot paint would leave a see-through swatch.
    await waitFor(() =>
      expect(canvasElement.querySelectorAll('[data-token]').length).toBeGreaterThan(50),
    );
    const unpainted = [...canvasElement.querySelectorAll<HTMLElement>('[data-token]')]
      .filter((swatch) => getComputedStyle(swatch).backgroundColor === 'rgba(0, 0, 0, 0)')
      .map((swatch) => swatch.dataset.token);
    await expect(unpainted).toEqual([]);
  },
});

export const TypeAndCorners = meta.story({ args: { show: 'type', surface: 'admin' } });

/** The six roles a state can take, each on a real state from `Constants/statuses.ts`. */
export const Statuses = meta.story({
  render: () => ({
    components: { StatusBadge, StatusText },
    setup: () => ({
      roles: [
        ['neutral', 'Draft, cancelled, archived', contentStatuses.draft],
        ['info', 'Submitted, upcoming', reservationResourceStatuses.created],
        ['progress', 'In progress', reservationResourceStatuses.lent],
        ['attention', 'Needs an action or a missing fact', taskStatuses.due_soon],
        ['success', 'Done, approved', taskStatuses.completed],
        ['danger', 'Overdue, rejected, failed', taskStatuses.overdue],
      ],
    }),
    template: `
      <ul class="max-w-2xl divide-y divide-border bg-background p-6 text-foreground">
        <li v-for="[role, use, status] in roles" :key="role" class="grid grid-cols-[6rem_1fr] items-center gap-x-4 gap-y-1 py-3 sm:grid-cols-[6rem_9rem_9rem_1fr]">
          <span class="text-sm font-medium">{{ role }}</span>
          <StatusBadge :status voice="sentence" />
          <StatusText :status class="text-xs" />
          <span class="text-xs text-muted-foreground">{{ use }}</span>
        </li>
      </ul>
    `,
  }),
});

/** Eight families of records, in the toned colour the admin paints. Related types share one. */
export const Categories = meta.story({
  render: () => ({
    components: { EntityTypeMark },
    setup: () => ({
      families: Object.entries(FAMILY).map(([name, category]) => ({
        name,
        category,
        color: familyColor(category),
        types: Object.values(entityTypeRegistry).filter(
          (definition) => definition.category === category,
        ),
      })),
    }),
    template: `
      <ul class="grid gap-x-8 gap-y-6 bg-background p-6 text-foreground sm:grid-cols-2 lg:grid-cols-4">
        <li v-for="family in families" :key="family.name" class="space-y-2">
          <p class="flex items-center gap-2 text-sm font-semibold" :style="{ color: family.color }">
            <span class="size-3 shrink-0" :style="{ background: family.color }" aria-hidden="true" />
            {{ family.name }} · cat-{{ family.category }}
          </p>
          <EntityTypeMark v-for="definition in family.types" :key="definition.type" :type="definition.type" class="flex" />
        </li>
      </ul>
    `,
  }),
});

/** Every small tag the admin draws. Pick one by what it says, not by how it looks. */
export const Tags = meta.story({
  render: () => ({
    components: {
      Badge,
      CalendarClock,
      EntityTypeMark,
      PreviewChipList,
      StatusBadge,
      StatusMark,
      StatusText,
    },
    setup: () => ({
      ReservationIcon: entityTypeRegistry.reservation.icon,
      approved: taskStatuses.completed,
      controlVariants,
      late: taskStatuses.overdue,
      lent: reservationResourceStatuses.lent,
      people: [
        { id: 1, name: 'Ona Onaitė', initials: 'OO' },
        { id: 2, name: 'Jonas Jonaitis', initials: 'JJ' },
      ],
    }),
    template: `
      <dl class="max-w-3xl divide-y divide-border bg-background p-6 text-sm text-foreground [&>div]:grid [&>div]:gap-x-6 [&>div]:gap-y-2 [&>div]:py-4 sm:[&>div]:grid-cols-[14rem_1fr] [&_dd]:flex [&_dd]:flex-wrap [&_dd]:items-center [&_dd]:gap-2">
        <div>
          <dt>A state<span class="block text-xs text-muted-foreground">StatusBadge</span></dt>
          <dd><StatusBadge :status="lent" /><StatusBadge :status="late" /></dd>
        </div>
        <div>
          <dt>A state inside a line of text<span class="block text-xs text-muted-foreground">StatusText</span></dt>
          <dd class="text-xs text-muted-foreground">Projektorius · <StatusText :status="lent" /></dd>
        </div>
        <div>
          <dt>A state on the record's own icon<span class="block text-xs text-muted-foreground">StatusMark</span></dt>
          <dd><StatusMark :icon="ReservationIcon" :status="approved" /> Kalėdinis protmūšis</dd>
        </div>
        <div>
          <dt>What kind of record<span class="block text-xs text-muted-foreground">EntityTypeMark</span></dt>
          <dd><EntityTypeMark type="reservation" /><EntityTypeMark type="meeting" /></dd>
        </div>
        <div>
          <dt>A unit or a count<span class="block text-xs text-muted-foreground">Badge secondary</span></dt>
          <dd><Badge variant="secondary">VU SA MIF</Badge><Badge variant="secondary" class="tabular-nums">12</Badge></dd>
        </div>
        <div>
          <dt>A property<span class="block text-xs text-muted-foreground">Badge outline</span></dt>
          <dd><Badge variant="outline">Naujas narys</Badge><Badge variant="outline"><CalendarClock class="size-3" aria-hidden="true" />Kitas laikotarpis</Badge></dd>
        </div>
        <div>
          <dt>A count or a change that judges<span class="block text-xs text-muted-foreground">Badge success, warning, destructive</span></dt>
          <dd><Badge variant="success">Pridėta</Badge><Badge variant="warning">3</Badge><Badge variant="destructive">Pašalinta</Badge></dd>
        </div>
        <div>
          <dt>Names that lead somewhere<span class="block text-xs text-muted-foreground">PreviewChipList</span></dt>
          <dd><PreviewChipList :items="people" /></dd>
        </div>
        <div>
          <dt>A filter to press<span class="block text-xs text-muted-foreground">controlVariants</span></dt>
          <dd>
            <button type="button" aria-pressed="false" :class="controlVariants({ size: 'sm', voice: 'sentence' })">Visi</button>
            <button type="button" aria-pressed="true" :class="controlVariants({ size: 'sm', voice: 'sentence', active: true })">Mano padalinio</button>
          </dd>
        </div>
        <div>
          <dt>An inline text link<span class="block text-xs text-muted-foreground">u-link</span></dt>
          <dd class="gap-4">
            <a href="#link" class="u-link text-foreground" @click.prevent>Institucija</a>
            <a href="#muted" class="u-link text-xs text-muted-foreground hover:text-foreground" @click.prevent>Plačiau</a>
            <a href="#brand" class="u-link text-brand" @click.prevent>Rezervacijų taisyklės</a>
          </dd>
        </div>
      </dl>
    `,
  }),
});

/** Automated dark-mode contrast check for status roles on the admin surface. */
export const StatusesDarkCheck = Statuses.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

/** Automated dark-mode contrast check for entity categories on the admin surface. */
export const CategoriesDarkCheck = Categories.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});

/** Automated dark-mode contrast check for every kind of tag. */
export const TagsDarkCheck = Tags.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
