import { CalendarDays, Copy, Info, MoreHorizontal, Pencil, Trash2 } from '@lucide/vue';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { HoverCard, HoverCardContent, HoverCardTrigger } from '@/Components/ui/hover-card';
import {
  Popover,
  PopoverContent,
  PopoverFooterAction,
  PopoverTrigger,
} from '@/Components/ui/popover';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { inDocsFrame } from '@/mocks/overlayStory';

import {
  DropdownMenu,
  DropdownMenuCheckboxItem,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '.';

/**
 * Low-level floating overlays for action menus, rich popovers and brief tooltips in Mano VU SA.
 * Use RecordActionMenu for record overflow actions, FacetPopover for collection filters and Dialog for confirmations.
 */
const meta = preview.meta({
  title: 'Admin UI/Overlays/Menus and popovers',
  component: DropdownMenuContent,
  subcomponents: { PopoverContent, PopoverFooterAction, HoverCardContent, TooltipContent },
  globals: { surface: 'admin' },
  parameters: { controls: { disable: true } },
});

export default meta;

export const Dropdown = meta.story({
  // An open modal dropdown marks the background aria-hidden while the trigger retains focusability.
  parameters: { a11y: { config: { rules: [{ id: 'aria-hidden-focus', enabled: false }] } } },
  render: () => ({
    components: {
      Button,
      Copy,
      DropdownMenu,
      DropdownMenuCheckboxItem,
      DropdownMenuContent,
      DropdownMenuItem,
      DropdownMenuLabel,
      DropdownMenuSeparator,
      DropdownMenuTrigger,
      MoreHorizontal,
      Pencil,
      Trash2,
    },
    setup() {
      const follow = ref(true);

      return { follow };
    },
    template: `
      <div class="bg-background p-8">
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button type="button" variant="outline" voice="sentence">
              <MoreHorizontal class="size-4" aria-hidden="true" />
              Veiksmai
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="start" class="w-52">
            <DropdownMenuLabel>Posėdžio veiksmai</DropdownMenuLabel>
            <DropdownMenuItem><Pencil class="size-4" aria-hidden="true" />Redaguoti</DropdownMenuItem>
            <DropdownMenuItem><Copy class="size-4" aria-hidden="true" />Kopijuoti nuorodą</DropdownMenuItem>
            <DropdownMenuCheckboxItem v-model="follow">Sekti instituciją</DropdownMenuCheckboxItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem class="text-destructive"><Trash2 class="size-4" aria-hidden="true" />Ištrinti</DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(within(canvasElement).getByRole('button', { name: 'Veiksmai' }));
    await waitFor(() => expect(screen.getByRole('menuitem', { name: 'Redaguoti' })).toBeVisible());
  },
});

export const PopoverPanel = meta.story({
  render: () => ({
    components: {
      Button,
      CalendarDays,
      Popover,
      PopoverContent,
      PopoverFooterAction,
      PopoverTrigger,
    },
    template: `
      <div class="bg-background p-8">
        <Popover>
          <PopoverTrigger as-child>
            <Button type="button" variant="outline" voice="sentence">
              <CalendarDays class="size-4" aria-hidden="true" />
              Posėdžio santrauka
            </Button>
          </PopoverTrigger>
          <PopoverContent align="start" class="overflow-hidden p-0">
            <div class="space-y-1.5 p-4 text-sm">
              <p class="font-semibold text-foreground">MIF tarybos posėdis</p>
              <p class="text-muted-foreground">Darbotvarkėje 3 klausimai, 2 balsavimai sutapo su studentų pozicija.</p>
            </div>
            <div class="grid grid-cols-2 divide-x divide-border border-t border-border">
              <PopoverFooterAction tone="muted" voice="sentence">Uždaryti</PopoverFooterAction>
              <PopoverFooterAction tone="brand" voice="sentence">Atidaryti</PopoverFooterAction>
            </div>
          </PopoverContent>
        </Popover>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(
      within(canvasElement).getByRole('button', { name: 'Posėdžio santrauka' }),
    );
    await waitFor(() => expect(screen.getByText('MIF tarybos posėdis')).toBeVisible());
  },
});

/** Extra detail about a link. Touch has no hover, so the link itself must lead to everything the card says. */
export const HoverCardDetails = meta.story({
  render: () => ({
    components: { Button, HoverCard, HoverCardContent, HoverCardTrigger },
    template: `
      <div class="bg-background p-8">
        <HoverCard :open-delay="0">
          <HoverCardTrigger as-child>
            <Button as="a" href="#" variant="link">Ieva Petrauskaitė</Button>
          </HoverCardTrigger>
          <HoverCardContent align="start">
            <p class="text-sm font-semibold text-foreground">Ieva Petrauskaitė</p>
            <p class="text-sm text-muted-foreground">MIF tarybos narys (-ė)</p>
          </HoverCardContent>
        </HoverCard>
      </div>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.hover(within(canvasElement).getByRole('link', { name: 'Ieva Petrauskaitė' }));
    await waitFor(() => expect(screen.getByText('MIF tarybos narys (-ė)')).toBeVisible());
  },
});

export const TooltipHint = meta.story({
  render: () => ({
    components: { Button, Info, Tooltip, TooltipContent, TooltipProvider, TooltipTrigger },
    template: `
      <div class="bg-background p-10">
        <TooltipProvider :delay-duration="0">
          <Tooltip>
            <TooltipTrigger as-child>
              <Button type="button" variant="outline" size="icon" aria-label="Paaiškinimas">
                <Info class="size-4" aria-hidden="true" />
              </Button>
            </TooltipTrigger>
            <TooltipContent>
              Rodyti tik paskutinių 30 dienų įrašus
            </TooltipContent>
          </Tooltip>
        </TooltipProvider>
      </div>
    `,
  }),
  play: async () => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.tab();
    await waitFor(() =>
      expect(screen.getAllByText('Rodyti tik paskutinių 30 dienų įrašus')[0]).toBeVisible(),
    );
  },
});
