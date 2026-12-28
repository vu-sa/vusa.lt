import { BarChart3, CalendarDays, FileText, Users } from '@lucide/vue';
import { useArgs } from 'storybook/preview-api';
import { expect, fireEvent, userEvent, waitFor, within } from 'storybook/test';
import { ref, type ConcreteComponent } from 'vue';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import PageTabsGeneric from './PageTabs.vue';
import TabStripGeneric from './TabStrip.vue';

/** Vue's `components` option does not accept a generic component's type. */
const PageTabs = PageTabsGeneric as unknown as ConcreteComponent;
const TabStrip = TabStripGeneric as unknown as ConcreteComponent;

type TabKey = 'overview' | 'meetings' | 'people' | 'documents';

const baseTabs = [
  { value: 'overview' as const, label: 'Apžvalga', icon: BarChart3 },
  { value: 'meetings' as const, label: 'Posėdžiai', icon: CalendarDays },
  { value: 'people' as const, label: 'Atstovai', icon: Users },
];

const allTabs = [...baseTabs, { value: 'documents' as const, label: 'Dokumentai', icon: FileText }];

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
 * Plaukiojanti statistikos skilčių juosta su bendrų filtrų vieta.
 * Įrašo skiltys rodomos toje pačioje juostoje per RecordPage.
 */
const meta = preview.type<{ args: PageTabsArgs }>().meta({
  title: 'Admin UI/Shell/Page tabs',
  component: PageTabs,
  subcomponents: { TabStrip },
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
    await expect(canvas.getByRole('tab', { name: 'Atstovai' })).toHaveAttribute(
      'aria-selected',
      'true',
    );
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

/** Įrašo skirtukai gali rodyti, kiek įrašų yra kiekvienoje skiltyje. */
export const WithCounts = meta.story({
  tags: ['variant'],
  render: () => ({
    components: { TabStrip },
    setup() {
      const current = ref<TabKey>('overview');
      const tabs = baseTabs.map((tab, index) => ({
        ...tab,
        id: `counts-tab-${tab.value}`,
        panelId: `counts-panel-${tab.value}`,
        count: [null, 8, 12][index],
      }));

      return { current, tabs, panelCopy };
    },
    template: `
      <div class="p-6">
        <TabStrip v-model="current" :tabs label="Įrašo skyriai" />
        <section
          v-for="tab in tabs"
          v-show="tab.value === current"
          :id="tab.panelId"
          :key="tab.value"
          :aria-labelledby="tab.id"
          role="tabpanel"
          class="pt-6 text-sm text-muted-foreground"
        >
          {{ panelCopy[tab.value] }}
        </section>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    const canvas = within(canvasElement);
    await userEvent.click(canvas.getByRole('tab', { name: /Posėdžiai\s*8/ }));
    await expect(canvas.getByRole('tabpanel', { name: /Posėdžiai\s*8/ })).toBeVisible();
  },
});

export const Overflow = meta.story({
  render: () => ({
    components: { TabStrip },
    setup() {
      const current = ref('overview');
      const tabs = allTabs.map((tab) => ({
        ...tab,
        id: `overflow-tab-${tab.value}`,
        panelId: `overflow-panel-${tab.value}`,
      }));
      return { current, tabs, panelCopy };
    },
    template: `
      <div class="w-72 max-w-full p-6">
        <TabStrip v-model="current" :tabs label="Įrašo skyriai" />
        <section
          v-for="tab in tabs"
          v-show="tab.value === current"
          :id="tab.panelId"
          :key="tab.value"
          :aria-labelledby="tab.id"
          role="tabpanel"
        >{{ panelCopy[tab.value] }}</section>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    const list = canvas.getByRole('tablist');
    const next = await canvas.findByRole('button', { name: 'Tolesni skirtukai' });
    await expect(next).toHaveAttribute('tabindex', '-1');
    await expect(canvas.queryByRole('button', { name: 'Ankstesni skirtukai' })).toBeNull();
    await userEvent.click(next);
    await waitFor(() => expect(list.scrollLeft).toBeGreaterThan(0));

    const wheel = new WheelEvent('wheel', { deltaY: 1000, bubbles: true, cancelable: true });
    await fireEvent(list, wheel);
    await expect(wheel.defaultPrevented).toBe(true);
    await waitFor(() =>
      expect(canvas.queryByRole('button', { name: 'Tolesni skirtukai' })).toBeNull(),
    );
    const atEnd = new WheelEvent('wheel', { deltaY: 100, bubbles: true, cancelable: true });
    await fireEvent(list, atEnd);
    await expect(atEnd.defaultPrevented).toBe(false);

    canvas.getByRole('tab', { name: 'Apžvalga' }).focus();
    await userEvent.keyboard('{End}');
    await expect(canvas.getByRole('tab', { name: 'Dokumentai' })).toHaveFocus();
    await expect(canvas.getByRole('tabpanel', { name: 'Dokumentai' })).toBeVisible();
  },
});
