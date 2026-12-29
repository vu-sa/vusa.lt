import { expect, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';

import CadenceHistory from './CadenceHistory.vue';
import { groupTermsByCadence } from './formerTermsByCadence';
import MemberTermRow from './MemberTermRow.vue';

const cadences = [2026, 2025, 2024, 2023].map((year) => ({
  id: `c-${year}`,
  label: `${year}–${year + 1}`,
  start_date: `${year}-07-01`,
  end_date: `${year + 1}-06-30`,
}));

const term = (id: string, name: string, start: string, end: string | null, years: number[]) => ({
  key: id,
  id,
  name,
  pivot: { id, start_date: start, end_date: end },
  cadences: years.map((year) => ({ id: `c-${year}` })),
});

/** Terms by cadence, on the duty, member and study programme pages. */
const meta = preview.meta({
  title: 'Admin/Cadences/Cadence history',
  component: CadenceHistory as Component,
  globals: { surface: 'admin' },
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { CadenceHistory, MemberTermRow },
    setup: () => ({
      groups: groupTermsByCadence(
        [
          term('t-1', 'Austėja Petraitytė', '2024-07-01', null, [2026, 2025, 2024]),
          term('t-2', 'Jonas Kazlauskas', '2026-07-01', '2026-10-31', [2026]),
          term('t-3', 'Ieva Jankauskaitė', '2023-07-01', '2024-06-30', [2023]),
        ],
        cadences,
      ),
    }),
    template: `
      <div class="max-w-3xl p-6">
        <CadenceHistory :groups with-dates>
          <template #default="{ item }"><MemberTermRow :user="item" :can-manage="false" hide-contacts /></template>
        </CadenceHistory>
      </div>
    `,
  }),
});

export default meta;

/** An ended term is dimmed in the running cadence too; a running one is not dimmed in earlier ones. */
export const Default = meta.story({
  play: async ({ canvasElement }) => {
    const rows = within(canvasElement)
      .getAllByText('Austėja Petraitytė')
      .map((name) => name.closest('li'));
    await expect(rows).toHaveLength(3);
    for (const row of rows) await expect(row).not.toHaveClass('text-muted-foreground');
    await expect(within(canvasElement).getByText('Jonas Kazlauskas').closest('li')).toHaveClass(
      'text-muted-foreground',
    );
  },
});

export const DarkCheck = Default.extend({ tags: ['dark-check'], globals: { theme: 'dark' } });
