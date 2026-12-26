import { BarChart3, CalendarDays, FileText, Users } from '@lucide/vue';
import { useArgs } from 'storybook/preview-api';
import { expect, userEvent, within } from 'storybook/test';
import { ref, type ConcreteComponent } from 'vue';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { phoneStory } from '@/mocks/phoneStory';

import PageTabsGeneric from './PageTabs.vue';

/** Vue's `components` option does not accept a generic component's type. */
const PageTabs = PageTabsGeneric as unknown as ConcreteComponent;

type TabKey = 'overview' | 'meetings' | 'people' | 'documents';

const baseTabs = [
  { value: 'overview' as const, label: 'Apžvalga', icon: BarChart3 },
  { value: 'meetings' as const, label: 'Posėdžiai', icon: CalendarDays },
  { value: 'people' as const, label: 'Atstovai', icon: Users },
];

const allTabs = [
  ...baseTabs,
  { value: 'documents' as const, label: 'Dokumentai', icon: FileText },
];

const panelCopy: Record<TabKey, string> = {
  overview: 'Pagrindiniai kadencijos rodikliai ir apibendrinta padalinio veikla.',
  meetings: 'Visi užfiksuoti posėdžiai, darbotvarkės ir balsavimų rezultatai.',
  people: 'Studentų atstovai, jų kadencijos ir aktyvumas šį semestrą.',
  documents: 'Su padaliniu susieti protokolai, nuostatai ir kiti dokumentai.',
};

interface PageTabsArgs {
  modelValue: TabKey;
  label: string;
}

/**
 * Sticky page-level tab bar with an optional shared filter slot for non-record pages such as statistics views.
 * Use RecordPage sections for record pages and ui/tabs for local in-card tabs.
 */
const meta = preview.type<{ args: PageTabsArgs }>().meta({
  title: 'Admin UI/Shell/Page tabs',
  component: PageTabs,
  globals: { surface: 'admin' },
  argTypes: {
    modelValue: { control: 'inline-radio', options: ['overview', 'meetings', 'people'] },
    label: { control: 'text' },
  },
  args: {
    modelValue: 'overview',
    label: 'Statistikos skiltys',
  },
  parameters: { controls: { include: ['modelValue', 'label'] } },
});

export default meta;

export const Default = meta.story({
  render: (args) => {
    const [, updateArgs] = useArgs();

    return {
      components: { PageTabs },
      setup() {
        const select = (value: TabKey) => {
          args.modelValue = value;
          updateArgs({ modelValue: value });
        };

        return { args, baseTabs, panelCopy, select };
      },
      template: `
        <div class="bg-background p-6 text-foreground">
          <PageTabs :model-value="args.modelValue" :tabs="baseTabs" :label="args.label" @update:model-value="select">
            <p class="text-sm text-muted-foreground">{{ panelCopy[args.modelValue] }}</p>
          </PageTabs>
        </div>
      `,
    };
  },
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    const meetingsTab = canvas.getByRole('tab', { name: 'Posėdžiai' });
    await userEvent.click(meetingsTab);
    await expect(meetingsTab).toHaveAttribute('aria-selected', 'true');
    await userEvent.keyboard('{ArrowRight}');
    await expect(canvas.getByRole('tab', { name: 'Atstovai' })).toHaveAttribute('aria-selected', 'true');
  },
});

export const WithFilters = meta.story({
  render: () => ({
    components: { Button, PageTabs },
    setup() {
      const current = ref<TabKey>('overview');

      return { current, baseTabs, panelCopy };
    },
    template: `
      <div class="bg-background p-6 text-foreground">
        <PageTabs v-model="current" :tabs="baseTabs" label="Statistikos skiltys">
          <template #filters>
            <div class="flex flex-wrap items-center gap-2">
              <Button type="button" variant="outline" size="sm" voice="sentence">Kadencija: 2026–2027</Button>
              <Button type="button" variant="outline" size="sm" voice="sentence">Padalinys: VU SA MIF</Button>
            </div>
          </template>
          <p class="text-sm text-muted-foreground">{{ panelCopy[current] }}</p>
        </PageTabs>
      </div>
    `,
  }),
});

export const Phone = meta.story({
  ...phoneStory,
  render: () => ({
    components: { Button, PageTabs },
    setup() {
      const current = ref<TabKey>('overview');

      return { current, allTabs, panelCopy };
    },
    template: `
      <div class="bg-background p-4 text-foreground">
        <PageTabs v-model="current" :tabs="allTabs" label="Statistikos skiltys">
          <template #filters>
            <Button type="button" variant="outline" size="sm" voice="sentence" class="w-full justify-start">Kadencija: 2026–2027</Button>
          </template>
          <p class="text-sm text-muted-foreground">{{ panelCopy[current] }}</p>
        </PageTabs>
      </div>
    `,
  }),
});
