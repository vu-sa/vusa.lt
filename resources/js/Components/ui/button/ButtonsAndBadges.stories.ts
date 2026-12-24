import { ChevronsUpDown, Plus, Trash2 } from '@lucide/vue';

import preview from '#storybook/preview';
import { Badge, type BadgeVariants } from '@/Components/ui/badge';

import Button from './Button.vue';
import type { ButtonVariants } from './variants';

const BUTTON_VARIANTS: NonNullable<ButtonVariants['variant']>[] = [
  'brand',
  'default',
  'outline',
  'secondary',
  'ghost',
  'field',
  'destructive',
  'destructive-outline',
  'success',
  'warning',
  'link',
  'brand-outline-on-dark',
];

const BUTTON_SIZES: NonNullable<ButtonVariants['size']>[] = [
  'xs',
  'sm',
  'default',
  'lg',
  'icon-xs',
  'icon-sm',
  'icon',
  'icon-lg',
];

const BADGE_VARIANTS: NonNullable<BadgeVariants['variant']>[] = [
  'default',
  'secondary',
  'outline',
  'success',
  'warning',
  'destructive',
  'rose',
  'emerald',
  'amber',
  'sky',
  'zinc',
];

/**
 * Token-driven `Button` and `Badge` primitives shared across Mano VU SA.
 * `brand` buttons default to uppercase; other variants stay sentence case unless `voice="brand"` is set.
 */
const meta = preview.meta({
  title: 'Admin/Forms/Building blocks/Buttons and badges',
  component: Button,
  subcomponents: { Badge },
  globals: { surface: 'admin' },
  decorators: [() => ({ template: '<div class="p-6"><story /></div>' })],
});

export default meta;

export const ButtonPlayground = meta.type<{
  args: {
    label: string;
    variant: NonNullable<ButtonVariants['variant']>;
    voice: NonNullable<ButtonVariants['voice']>;
    size: NonNullable<ButtonVariants['size']>;
    disabled: boolean;
    loading: boolean;
    withIcon: boolean;
  };
}>().story({
  argTypes: {
    label: { control: 'text' },
    variant: { control: 'select', options: BUTTON_VARIANTS },
    voice: { control: 'inline-radio', options: ['sentence', 'brand', 'plain'] },
    size: { control: 'select', options: BUTTON_SIZES },
    disabled: { control: 'boolean' },
    loading: { control: 'boolean' },
    withIcon: { control: 'boolean' },
  },
  args: {
    label: 'Išsaugoti pakeitimus',
    variant: 'brand',
    voice: 'brand',
    size: 'default',
    disabled: false,
    loading: false,
    withIcon: true,
  },
  parameters: {
    controls: { include: ['label', 'variant', 'voice', 'size', 'disabled', 'loading', 'withIcon'] },
  },
  render: args => ({
    components: { Button, ChevronsUpDown, Plus },
    setup() {
      const isIcon = () => args.size.startsWith('icon');

      return { args, isIcon };
    },
    template: `
      <div :class="args.variant === 'brand-outline-on-dark' ? 'inline-block rounded-md bg-ink p-4' : 'inline-block'">
        <Button
          type="button"
          :variant="args.variant"
          :voice="args.voice"
          :size="args.size"
          :disabled="args.disabled"
          :data-loading="args.loading ? '' : undefined"
          :aria-label="isIcon() ? args.label : undefined"
        >
          <Plus v-if="args.withIcon || isIcon()" aria-hidden="true" />
          <span v-if="!isIcon()">{{ args.label }}</span>
          <ChevronsUpDown v-if="args.variant === 'field' && !isIcon()" class="text-muted-foreground" aria-hidden="true" />
        </Button>
      </div>
    `,
  }),
});

export const BadgePlayground = meta.type<{
  args: {
    label: string;
    variant: NonNullable<BadgeVariants['variant']>;
    size: NonNullable<BadgeVariants['size']>;
    voice: NonNullable<BadgeVariants['voice']>;
  };
}>().story({
  argTypes: {
    label: { control: 'text' },
    variant: { control: 'select', options: BADGE_VARIANTS },
    size: { control: 'inline-radio', options: ['default', 'tiny'] },
    voice: { control: 'inline-radio', options: ['sentence', 'brand'] },
  },
  args: {
    label: 'VU SA MIF',
    variant: 'secondary',
    size: 'default',
    voice: 'sentence',
  },
  parameters: {
    controls: { include: ['label', 'variant', 'size', 'voice'] },
  },
  render: args => ({
    components: { Badge },
    setup: () => ({ args }),
    template: '<Badge :variant="args.variant" :size="args.size" :voice="args.voice">{{ args.label }}</Badge>',
  }),
});

/** Fixed overview of every button variant, voice and size. */
export const AllButtons = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Button, ChevronsUpDown, Plus, Trash2 },
    template: `
      <div class="flex max-w-3xl flex-col gap-6">
        <section class="flex flex-col gap-2">
          <h2 class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Variantai</h2>
          <div class="flex flex-wrap items-center gap-2.5">
            <Button type="button" variant="brand"><Plus aria-hidden="true" />Naujas įrašas</Button>
            <Button type="button" variant="default">Patvirtinti</Button>
            <Button type="button" variant="outline">Redaguoti</Button>
            <Button type="button" variant="secondary">Atidaryti</Button>
            <Button type="button" variant="ghost">Atšaukti</Button>
            <Button type="button" variant="field">Pasirink padalinį<ChevronsUpDown class="text-muted-foreground" aria-hidden="true" /></Button>
            <Button type="button" variant="success">Patvirtinta</Button>
            <Button type="button" variant="warning">Reikia peržiūros</Button>
            <Button type="button" variant="destructive"><Trash2 aria-hidden="true" />Ištrinti</Button>
            <Button type="button" variant="destructive-outline">Pašalinti visam laikui</Button>
            <Button type="button" variant="link">Peržiūrėti visus</Button>
            <span class="inline-flex rounded-md bg-ink p-2">
              <Button type="button" variant="brand-outline-on-dark">Tamsiam fonui</Button>
            </span>
          </div>
        </section>

        <section class="flex flex-col gap-2">
          <h2 class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Dydžiai</h2>
          <div class="flex flex-wrap items-center gap-2.5">
            <Button type="button" variant="outline" size="xs">Mažytis (xs)</Button>
            <Button type="button" variant="outline" size="sm">Mažas (sm)</Button>
            <Button type="button" variant="outline" size="default">Įprastas (default)</Button>
            <Button type="button" variant="outline" size="lg">Didelis (lg)</Button>
            <Button type="button" variant="outline" size="icon-xs" aria-label="Pridėti xs"><Plus aria-hidden="true" /></Button>
            <Button type="button" variant="outline" size="icon-sm" aria-label="Pridėti sm"><Plus aria-hidden="true" /></Button>
            <Button type="button" variant="outline" size="icon" aria-label="Pridėti"><Plus aria-hidden="true" /></Button>
            <Button type="button" variant="outline" size="icon-lg" aria-label="Pridėti lg"><Plus aria-hidden="true" /></Button>
          </div>
        </section>
      </div>
    `,
  }),
});

/** Fixed overview of semantic and content-authored badges in both sizes and voices. */
export const AllBadges = meta.story({
  parameters: { controls: { disable: true, include: [] } },
  render: () => ({
    components: { Badge },
    setup: () => ({ variants: BADGE_VARIANTS }),
    template: `
      <div class="flex max-w-2xl flex-col gap-5">
        <section class="flex flex-col gap-2">
          <h2 class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Įprastas dydis · sakinio registras</h2>
          <div class="flex flex-wrap gap-2">
            <Badge v-for="variant in variants" :key="variant" :variant>{{ variant }}</Badge>
          </div>
        </section>

        <section class="flex flex-col gap-2">
          <h2 class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Mažas dydis · didžiosios raidės</h2>
          <div class="flex flex-wrap gap-2">
            <Badge v-for="variant in variants" :key="variant" :variant size="tiny" voice="brand">{{ variant }}</Badge>
          </div>
        </section>
      </div>
    `,
  }),
});
