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
import LinkTabs from './LinkTabs.vue';
import PublicEmptyState from './PublicEmptyState.vue';
import PublicSearchInput from './PublicSearchInput.vue';
import PublicSortMenu from './PublicSortMenu.vue';
import ReadingSizeControl from './ReadingSizeControl.vue';
import SectionBand from './SectionBand.vue';
import SectionHeading from './SectionHeading.vue';
import ShareButton from './ShareButton.vue';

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
    LinkTabs,
    MediaFrame,
    PublicEmptyState,
    PublicSearchInput,
    PublicSortMenu,
    ReadingSizeControl,
    SectionHeading,
    ShareButton,
    TagChip,
  },
  globals: { surface: 'public' },
});

export default meta;

/** Categories and tags: document rows and news articles. */
export const Tags = meta
  .type<{ args: { label: string; variant: 'solid' | 'outline' | 'muted'; removable: boolean } }>()
  .story({
    argTypes: {
      label: { control: 'text' },
      variant: { control: 'inline-radio', options: ['solid', 'outline', 'muted'] },
      removable: { control: 'boolean' },
    },
    args: { label: 'Atstovavimas', variant: 'solid', removable: false },
    parameters: { controls: { include: ['label', 'variant', 'removable'] } },
    render: (args) => ({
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

/** `brand` for the one main action, `outline` beside it, `ghost` for the quietest. */
export const Buttons = meta
  .type<{ args: { size: 'sm' | 'default' | 'lg'; disabled: boolean } }>()
  .story({
    argTypes: {
      size: { control: 'inline-radio', options: ['sm', 'default', 'lg'] },
      disabled: { control: 'boolean' },
    },
    args: { size: 'default', disabled: false },
    parameters: { controls: { include: ['size', 'disabled'] } },
    render: (args) => ({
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

/** `sm` in event cards grouped by unit, `default` in event and meeting rows and on event photos, `lg` in an event page's hero. */
export const DatePlates = meta.story({
  render: () => ({
    components: { DatePlate, MediaFrame, SectionBand },
    template: `
      <SectionBand spacing="tight">
        <div class="flex flex-wrap items-start gap-8">
          <DatePlate :date="new Date(2026, 8, 3)" size="sm" />
          <DatePlate :date="new Date(2026, 8, 3)" />
          <DatePlate :date="new Date(2026, 8, 3)" size="lg" />
          <MediaFrame src="/images/placeholders/foto1.jpg" alt="" class="max-w-sm">
            <DatePlate :date="new Date(2026, 8, 12)" />
          </MediaFrame>
        </div>
      </SectionBand>
    `,
  }),
});

/**
 * A list without boxes: goals, a topic's pages, subpages and the site search. Events use `EventRow`
 * (Public/Calendar/Event row) in the same `HairlineList`.
 */
export const Hairlines = meta
  .type<{ args: { eyebrow: string; title: string; meta: string } }>()
  .story({
    argTypes: {
      eyebrow: { control: 'text' },
      title: { control: 'text' },
      meta: { control: 'text' },
    },
    args: {
      eyebrow: '',
      title: 'Studijų rezultatų vertinimo ir apeliavimo tvarka',
      meta: 'VU SA',
    },
    parameters: { controls: { include: ['eyebrow', 'title', 'meta'] } },
    render: (args) => ({
      components: { HairlineList, HairlineRow, SectionBand, TagChip },
      setup: () => ({ args }),
      template: `
      <SectionBand spacing="tight">
        <HairlineList as="ul">
          <HairlineRow as="li" :eyebrow="args.eyebrow || undefined" :title="args.title" :meta="args.meta || undefined" href="#" />
          <HairlineRow as="li" title="Individualių studijų pasirinkimo gidas" meta="VU SA MIF" href="#">
            <template #trailing><TagChip label="Gidas" variant="muted" /></template>
          </HairlineRow>
          <HairlineRow as="li" title="Eilutė be nuorodos" meta="Nereaguoja į pelę" />
        </HairlineList>
      </SectionBand>
    `,
    }),
  });

/** A section's heading inside a page. `rule` is off when the list below draws its own top line. */
export const SectionHeadings = meta
  .type<{ args: { title: string; count: number; rule: boolean } }>()
  .story({
    argTypes: {
      title: { control: 'text' },
      count: { control: 'number' },
      rule: { control: 'boolean' },
    },
    args: { title: 'Posėdžiai', count: 51, rule: true },
    parameters: { controls: { include: ['title', 'count', 'rule'] } },
    render: (args) => ({
      components: { HairlineList, HairlineRow, SectionBand, SectionHeading },
      setup: () => ({ args }),
      template: `
      <SectionBand spacing="tight">
        <div class="space-y-10">
          <SectionHeading :title="args.title" :count="args.count" :rule="args.rule">
            <template #trailing><a href="#" class="font-bold text-brand hover:underline">Visi posėdžiai</a></template>
          </SectionHeading>
          <div>
            <SectionHeading title="Dokumentai" :rule="false" class="mb-4" />
            <HairlineList as="ul">
              <HairlineRow as="li" title="Studijų rezultatų vertinimo tvarka" meta="VU SA" href="#" />
            </HairlineList>
          </div>
        </div>
      </SectionBand>
    `,
    }),
  });

/** Sibling pages in one row. Narrow the window to see it scroll sideways. */
export const Tabs = meta.story({
  render: () => ({
    components: { LinkTabs, SectionBand },
    setup: () => ({
      tabs: [
        'Visi kontaktai',
        'Padaliniai',
        'Studentų atstovai',
        'Programos, klubai, projektai',
        'VU SA dariniai',
      ].map((label, index) => ({ key: String(index), label, href: '#' })),
    }),
    template: `
      <SectionBand spacing="tight">
        <LinkTabs :tabs="tabs" active="2" label="Kontaktų puslapiai" />
      </SectionBand>
    `,
  }),
});

/** Photos in news, institutions and content pages: always in colour. */
export const Media = meta
  .type<{ args: { ratio: '16/10' | '16/9' | '4/3'; scrim: boolean } }>()
  .story({
    argTypes: {
      ratio: { control: 'inline-radio', options: ['16/10', '16/9', '4/3'] },
      scrim: { control: 'boolean' },
    },
    args: { ratio: '16/10', scrim: false },
    parameters: { controls: { include: ['ratio', 'scrim'] } },
    render: (args) => ({
      components: { MediaFrame, SectionBand },
      setup: () => ({ args }),
      template: `
      <SectionBand spacing="tight">
        <div class="max-w-md">
          <MediaFrame src="/images/placeholders/foto1.jpg" alt="Studentai paskaitoje" :ratio="args.ratio" :scrim="args.scrim" />
        </div>
      </SectionBand>
    `,
    }),
  });

/** `official` stands in the header and phone menu, `wordmark` in the footer. */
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
  render: (args) => ({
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
    await expect(
      await body.findByRole('menuitemradio', { name: 'Naujausi viršuje' }),
    ).toHaveAttribute('aria-checked', 'true');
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

export const ButtonPlayground = meta
  .type<{
    args: {
      variant: NonNullable<ButtonVariants['variant']>;
      voice: NonNullable<ButtonVariants['voice']>;
      size: 'xs' | 'sm' | 'default' | 'lg';
      disabled: boolean;
    };
  }>()
  .story({
    argTypes: {
      variant: {
        control: 'select',
        options: [
          'brand',
          'outline',
          'default',
          'secondary',
          'ghost',
          'destructive',
          'destructive-outline',
          'link',
          'success',
          'warning',
        ],
      },
      voice: { control: 'inline-radio', options: ['brand', 'sentence', 'plain'] },
      size: { control: 'inline-radio', options: ['xs', 'sm', 'default', 'lg'] },
      disabled: { control: 'boolean' },
    },
    args: { variant: 'brand', voice: 'brand', size: 'default', disabled: false },
    parameters: { controls: { include: ['variant', 'voice', 'size', 'disabled'] } },
    render: (args) => ({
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

export const WordmarkPlayground = meta
  .type<{
    args: { variant: 'official' | 'wordmark'; primaryLine: string; secondaryLine: string };
  }>()
  .story({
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
    render: (args) => ({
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

export const ListingControlsPlayground = meta
  .type<{
    args: { placeholder: string; query: string; sort: 'relevance' | 'newest' | 'oldest' };
  }>()
  .story({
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
