import { useArgs } from 'storybook/preview-api';
import { expect, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { TagChip } from '@/Components/Brand';
import DatePlate from '@/Components/Brand/DatePlate.vue';
import MediaFrame from '@/Components/Brand/MediaFrame.vue';
import CheckControl from '@/Components/Shared/CheckControl.vue';
import { Button, type ButtonVariants } from '@/Components/ui/button';

import AccessibilityMenu from './AccessibilityMenu.vue';
import HairlineList from './HairlineList.vue';
import HairlineRow from './HairlineRow.vue';
import HeaderWordmark from './HeaderWordmark.vue';
import PublicEmptyState from './PublicEmptyState.vue';
import PublicSearchInput from './PublicSearchInput.vue';
import PublicSortMenu from './PublicSortMenu.vue';
import ReadingSizeControl from './ReadingSizeControl.vue';
import SectionBand from './SectionBand.vue';
import ShareButton from './ShareButton.vue';
import StatCell from './StatCell.vue';

/**
 * The public primitives, side by side. Check here before building a new public component, and
 * switch Theme in the toolbar to confirm every token adapts cleanly.
 */
const meta = preview.meta({
  title: 'Public/Base/Primitives',
  component: SectionBand,
  subcomponents: {
    AccessibilityMenu,
    DatePlate,
    HairlineList,
    HairlineRow,
    HeaderWordmark,
    MediaFrame,
    PublicEmptyState,
    PublicSearchInput,
    PublicSortMenu,
    ReadingSizeControl,
    ShareButton,
    StatCell,
    TagChip,
  },
  globals: { surface: 'public' },
});

export default meta;

/** A 1×1 transparent GIF: stories must not depend on the network to render. */
const PIXEL = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

export const Tags = meta.type<{ args: { label: string; variant: 'solid' | 'outline' | 'muted'; removable: boolean } }>().story({
  argTypes: {
    label: { control: 'text' },
    variant: { control: 'inline-radio', options: ['solid', 'outline', 'muted'] },
    removable: { control: 'boolean' },
  },
  args: { label: 'Atstovavimas', variant: 'solid', removable: false },
  parameters: { controls: { include: ['label', 'variant', 'removable'] } },
  render: args => ({
    components: { TagChip, SectionBand },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <div class="flex flex-wrap items-center gap-3">
          <TagChip :label="args.label" :variant="args.variant" :removable="args.removable" />
          <TagChip label="Renginiai" variant="outline" />
          <TagChip label="Gidai" variant="muted" />
          <TagChip label="Su nuoroda" href="#" variant="muted" />
          <TagChip label="Pašalinamas filtras" variant="muted" removable />
        </div>
      </SectionBand>
    `,
  }),
});

export const Buttons = meta.type<{ args: { size: 'sm' | 'default' | 'lg'; disabled: boolean } }>().story({
  argTypes: {
    size: { control: 'inline-radio', options: ['sm', 'default', 'lg'] },
    disabled: { control: 'boolean' },
  },
  args: { size: 'default', disabled: false },
  parameters: { controls: { include: ['size', 'disabled'] } },
  render: args => ({
    components: { Button, SectionBand },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <div class="flex flex-wrap items-center gap-3">
          <Button variant="brand" :size="args.size" :disabled="args.disabled">SUŽINOK DAUGIAU</Button>
          <Button variant="outline" voice="brand" :size="args.size" :disabled="args.disabled">Rodyti daugiau</Button>
          <Button variant="ghost" voice="brand" :size="args.size" :disabled="args.disabled">Atšaukti</Button>
        </div>
      </SectionBand>
    `,
  }),
});

export const DatePlates = meta.story({
  render: () => ({
    components: { DatePlate, MediaFrame, SectionBand },
    setup: () => ({ PIXEL }),
    template: `
      <SectionBand spacing="tight">
        <div class="flex items-start gap-8">
          <DatePlate :date="new Date(2026, 8, 3)" />
          <MediaFrame :src="PIXEL" alt="" class="max-w-sm">
            <div class="p-3"><DatePlate :date="new Date(2026, 8, 12)" /></div>
          </MediaFrame>
        </div>
      </SectionBand>
    `,
  }),
});

/** The hairline row idiom that replaces boxed cards for lists. */
export const Hairlines = meta.story({
  render: () => ({
    components: { HairlineList, HairlineRow, DatePlate, SectionBand, TagChip },
    template: `
      <SectionBand spacing="tight">
        <HairlineList>
          <HairlineRow
            eyebrow="Renginiai"
            title="„AD ASTRA“ kviečia atrasti daugiau nei studijas"
            meta="Penktadienį, 4 rugsėjo · 12:00 · VU Didysis Kiemas"
            href="#"
          >
            <template #leading><DatePlate :date="new Date(2026, 8, 4)" /></template>
            <template #trailing><TagChip label="Festivalis" variant="muted" /></template>
          </HairlineRow>
          <HairlineRow
            eyebrow="Gidai"
            title="Gyvenimas VU bendrabutyje: ką verta žinoti prieš įsikuriant"
            meta="2026 m. rugpjūčio 12 d."
            href="#"
          >
            <template #leading><DatePlate :date="new Date(2026, 7, 12)" /></template>
          </HairlineRow>
        </HairlineList>
      </SectionBand>
    `,
  }),
});

/** Hairline-divided stats strip — no boxes; the numbers carry it. */
export const Stats = meta.story({
  render: () => ({
    components: { StatCell, SectionBand },
    template: `
      <SectionBand spacing="tight">
        <div class="grid divide-y divide-border border-y border-border sm:grid-cols-3 sm:divide-x sm:divide-y-0">
          <StatCell value="30+" label="Metų" description="Atstovaujame VU studentų interesams." />
          <StatCell value="16" label="Padalinių" />
          <StatCell value="1000+" label="Savanorių" />
        </div>
      </SectionBand>
    `,
  }),
});

/** Landscape by default and grayscale by house rule. */
export const Media = meta.type<{ args: { ratio: '16/10' | '16/9' | '4/3'; grayscale: boolean; scrim: boolean } }>().story({
  argTypes: {
    ratio: { control: 'inline-radio', options: ['16/10', '16/9', '4/3'] },
    grayscale: { control: 'boolean' },
    scrim: { control: 'boolean' },
  },
  args: { ratio: '16/10', grayscale: true, scrim: false },
  parameters: { controls: { include: ['ratio', 'grayscale', 'scrim'] } },
  render: args => ({
    components: { MediaFrame, SectionBand },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <div class="max-w-md">
          <MediaFrame src="/images/placeholders/foto1.jpg" alt="Studentai paskaitoje" :ratio="args.ratio" :grayscale="args.grayscale" :scrim="args.scrim" />
        </div>
      </SectionBand>
    `,
  }),
});

/** Both marks: `official` ships today; `wordmark` is the redesign's. */
export const Wordmarks = meta.story({
  render: () => ({
    components: { HeaderWordmark, SectionBand },
    template: `
      <SectionBand spacing="tight">
        <div class="flex flex-wrap items-center gap-12">
          <HeaderWordmark variant="official" />
          <HeaderWordmark variant="wordmark" />
        </div>
      </SectionBand>
    `,
  }),
});

/** The public square on/off control (used instead of pill-shaped `ui/switch`). */
export const Checks = meta.story({
  render: () => ({
    components: { CheckControl, SectionBand },
    data: () => ({ contrast: true, underline: false }),
    template: `
      <SectionBand spacing="tight">
        <div class="max-w-sm border-y border-border">
          <CheckControl v-model="contrast" label="Didelis kontrastas" class="border-b border-border" />
          <CheckControl v-model="underline" label="Pabraukti nuorodas" />
        </div>
      </SectionBand>
    `,
  }),
});

/** Reader preferences popover — changing a setting rescales the page. */
export const Accessibility = meta.story({
  render: () => ({
    components: { AccessibilityMenu, SectionBand },
    template: `
      <SectionBand spacing="tight">
        <div class="flex items-center gap-4">
          <AccessibilityMenu />
          <p class="text-sm text-muted-foreground">Skaitytojo nustatymai išsaugomi naršyklėje.</p>
        </div>
      </SectionBand>
    `,
  }),
});

/** Article reading-size stepper — scales `p` and `li` while leaving headings intact. */
export const ReadingSize = meta.story({
  render: () => ({
    components: { ReadingSizeControl, SectionBand },
    template: `
      <SectionBand spacing="tight">
        <div class="max-w-2xl">
          <ReadingSizeControl>
            <h3 class="mb-3 text-xl font-bold text-foreground">Antraštė nesikeičia</h3>
            <p class="leading-relaxed text-muted-foreground">
              Vilniaus universiteto Studentų atstovybė vienija studentus (-es) visuose fakultetuose
              ir atstovauja jų interesams universiteto sprendimų priėmimo organuose.
            </p>
          </ReadingSizeControl>
        </div>
      </SectionBand>
    `,
  }),
});

/** Native share sheet when available, clipboard copy with toast otherwise. */
export const Share = meta.type<{ args: { title: string; variant: 'outline' | 'brand' } }>().story({
  argTypes: {
    title: { control: 'text' },
    variant: { control: 'inline-radio', options: ['outline', 'brand'] },
  },
  args: { title: 'Pradedama kandidatų registracija', variant: 'outline' },
  parameters: { controls: { include: ['title', 'variant'] } },
  render: args => ({
    components: { SectionBand, ShareButton },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <ShareButton :title="args.title" :variant="args.variant" />
      </SectionBand>
    `,
  }),
});

/** Listing controls: search field, keyboard-accessible sort menu, and empty state. */
export const ListingControls = meta.story({
  play: async ({ canvasElement }) => {
    const trigger = within(canvasElement).getByRole('button', { name: 'Rikiuoti' });
    const body = within(canvasElement.ownerDocument.body);
    trigger.focus();
    await userEvent.keyboard('{Enter}');

    const relevance = await body.findByRole('menuitemradio', { name: 'Pagal aktualumą' });
    const newest = body.getByRole('menuitemradio', { name: 'Naujausi viršuje' });
    await waitFor(() => expect(relevance).toHaveFocus());
    await userEvent.keyboard('{ArrowDown}{ArrowDown}{ArrowUp}');
    await expect(newest).toHaveFocus();
    await expect(relevance).toHaveAttribute('aria-checked', 'true');
    await expect(newest).toHaveAttribute('aria-checked', 'false');

    await userEvent.keyboard(' ');
    await waitFor(() => expect(trigger).toHaveFocus());
    await expect(trigger).toHaveAttribute('aria-expanded', 'false');
    await userEvent.keyboard('{ArrowDown}');
    await expect(await body.findByRole('menuitemradio', { name: 'Naujausi viršuje' })).toHaveAttribute('aria-checked', 'true');
    await userEvent.keyboard('{Escape}');
    await waitFor(() => expect(trigger).toHaveFocus());
    await expect(trigger).toHaveAttribute('aria-expanded', 'false');
  },
  render: () => ({
    components: { PublicEmptyState, PublicSearchInput, PublicSortMenu, SectionBand, Button },
    setup() {
      const query = ref('Studentų atstovai');
      const sort = ref('relevance');
      const sortOptions = [
        { value: 'relevance', label: 'Pagal aktualumą' },
        { value: 'newest', label: 'Naujausi viršuje' },
        { value: 'oldest', label: 'Seniausi viršuje' },
      ];

      return { query, sort, sortOptions };
    },
    template: `
      <SectionBand spacing="tight">
        <div class="flex flex-col gap-6">
          <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <PublicSearchInput v-model="query" placeholder="Ieškoti naujienų..." />
            <PublicSortMenu v-model="sort" :options="sortOptions" default-value="relevance" />
          </div>
          <PublicEmptyState title="Naujienų nerasta" description="Pabandyk kitą paieškos frazę arba išvalyk filtrus.">
            <Button voice="brand" variant="outline" size="sm">Išvalyti filtrus</Button>
          </PublicEmptyState>
        </div>
      </SectionBand>
    `,
  }),
});

export const ButtonPlayground = meta.type<{
  args: {
    variant: NonNullable<ButtonVariants['variant']>;
    voice: NonNullable<ButtonVariants['voice']>;
    size: 'xs' | 'sm' | 'default' | 'lg';
    disabled: boolean;
  };
}>().story({
  argTypes: {
    variant: { control: 'select', options: ['brand', 'outline', 'default', 'secondary', 'ghost', 'destructive', 'destructive-outline', 'link', 'success', 'warning'] },
    voice: { control: 'inline-radio', options: ['brand', 'sentence', 'plain'] },
    size: { control: 'inline-radio', options: ['xs', 'sm', 'default', 'lg'] },
    disabled: { control: 'boolean' },
  },
  args: { variant: 'brand', voice: 'brand', size: 'default', disabled: false },
  parameters: { controls: { include: ['variant', 'voice', 'size', 'disabled'] } },
  render: args => ({
    components: { Button, SectionBand },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <Button :variant="args.variant" :voice="args.voice" :size="args.size" :disabled="args.disabled">
          Sužinok daugiau
        </Button>
      </SectionBand>
    `,
  }),
});

export const RowPlayground = meta.type<{
  args: { title: string; eyebrow: string; meta: string };
}>().story({
  argTypes: {
    title: { control: 'text' },
    eyebrow: { control: 'text' },
    meta: { control: 'text' },
  },
  args: {
    eyebrow: 'Renginiai',
    title: '„AD ASTRA“ kviečia atrasti daugiau nei studijas',
    meta: 'Penktadienį, 4 rugsėjo · 12:00 · VU Didysis Kiemas',
  },
  parameters: { controls: { include: ['title', 'eyebrow', 'meta'] } },
  render: args => ({
    components: { DatePlate, HairlineList, HairlineRow, SectionBand },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <HairlineList>
          <HairlineRow
            :eyebrow="args.eyebrow || undefined"
            :title="args.title"
            :meta="args.meta || undefined"
            href="#"
          >
            <template #leading><DatePlate :date="new Date(2026, 8, 4)" /></template>
          </HairlineRow>
        </HairlineList>
      </SectionBand>
    `,
  }),
});

export const StatPlayground = meta.type<{
  args: { value: number; label: string };
}>().story({
  argTypes: {
    value: { control: 'number' },
    label: { control: 'text' },
  },
  args: { value: 16, label: 'Padalinių' },
  parameters: { controls: { include: ['value', 'label'] } },
  render: args => ({
    components: { SectionBand, StatCell },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <div class="max-w-xs border-y border-border">
          <StatCell :value="args.value" :label="args.label" />
        </div>
      </SectionBand>
    `,
  }),
});

export const WordmarkPlayground = meta.type<{
  args: { variant: 'official' | 'wordmark'; primaryLine: string; secondaryLine: string };
}>().story({
  argTypes: {
    variant: { control: 'inline-radio', options: ['official', 'wordmark'] },
    primaryLine: { control: 'text' },
    secondaryLine: { control: 'text' },
  },
  args: {
    variant: 'wordmark',
    primaryLine: 'Vilniaus universiteto',
    secondaryLine: 'Studentų atstovybė',
  },
  parameters: { controls: { include: ['variant', 'primaryLine', 'secondaryLine'] } },
  render: args => ({
    components: { HeaderWordmark, SectionBand },
    setup: () => ({ args }),
    template: `
      <SectionBand spacing="tight">
        <HeaderWordmark
          :variant="args.variant"
          :primary-line="args.primaryLine"
          :secondary-line="args.secondaryLine"
        />
      </SectionBand>
    `,
  }),
});

export const ListingControlsPlayground = meta.type<{
  args: { placeholder: string; query: string; sort: 'relevance' | 'newest' | 'oldest' };
}>().story({
  argTypes: {
    placeholder: { control: 'text' },
    query: { control: 'text' },
    sort: { control: 'inline-radio', options: ['relevance', 'newest', 'oldest'] },
  },
  args: {
    placeholder: 'Ieškoti naujienų...',
    query: 'Studentų atstovai',
    sort: 'relevance',
  },
  parameters: { controls: { include: ['placeholder', 'query', 'sort'] } },
  render: (args) => {
    const [, updateArgs] = useArgs();
    const sortOptions = [
      { value: 'relevance' as const, label: 'Pagal aktualumą' },
      { value: 'newest' as const, label: 'Naujausi viršuje' },
      { value: 'oldest' as const, label: 'Seniausi viršuje' },
    ];

    return {
      components: { PublicSearchInput, PublicSortMenu, SectionBand },
      setup() {
        function updateQuery(query: string): void {
          args.query = query;
          updateArgs({ query });
        }

        function updateSort(sort: 'relevance' | 'newest' | 'oldest'): void {
          args.sort = sort;
          updateArgs({ sort });
        }

        return { args, sortOptions, updateQuery, updateSort };
      },
      template: `
        <SectionBand spacing="tight">
          <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <PublicSearchInput :model-value="args.query" :placeholder="args.placeholder" @update:model-value="updateQuery" />
            <PublicSortMenu :model-value="args.sort" :options="sortOptions" default-value="relevance" @update:model-value="updateSort" />
          </div>
        </SectionBand>
      `,
    };
  },
});
