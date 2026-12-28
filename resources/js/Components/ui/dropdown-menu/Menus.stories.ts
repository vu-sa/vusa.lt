import { Archive, Bell, Copy, Languages, Palette, Pencil, Trash2 } from '@lucide/vue';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { inDocsFrame } from '@/mocks/overlayStory';

import * as Menu from '.';

/** One panel, row and label for every admin menu; `ui/menu` holds the classes, and selects and searchable selects share them. */
const meta = preview.meta({
  title: 'Admin UI/Overlays/Menu rows',
  component: Menu.DropdownMenu,
  globals: { surface: 'admin', viewport: { value: 'desktop', isRotated: false } },
  parameters: {
    docs: { story: { inline: false, height: '420px' } },
    // An open menu hides the page from assistive technology while its trigger keeps focusability.
    a11y: { config: { rules: [{ id: 'aria-hidden-focus', enabled: false }] } },
  },
});

export default meta;

const { DropdownMenu, ...parts } = Menu;

export const AllRows = meta.story({
  render: () => ({
    components: {
      DropdownMenu,
      ...parts,
      Button,
      Archive,
      Bell,
      Copy,
      Languages,
      Palette,
      Pencil,
      Trash2,
    },
    setup: () => ({ follow: ref(true), sort: ref('date') }),
    template: `
      <DropdownMenu>
        <DropdownMenuTrigger as-child><Button variant="outline" voice="sentence">Veiksmai</Button></DropdownMenuTrigger>
        <DropdownMenuContent align="start" class="w-60">
          <DropdownMenuItem><Pencil />Redaguoti</DropdownMenuItem>
          <DropdownMenuItem as-child><a href="#" aria-current="page"><Bell />Pranešimai</a></DropdownMenuItem>
          <DropdownMenuItem disabled><Copy />Kopijuoti</DropdownMenuItem>
          <DropdownMenuSub>
            <DropdownMenuSubTrigger><Palette />Išvaizda</DropdownMenuSubTrigger>
            <DropdownMenuSubContent class="w-48">
              <DropdownMenuItem><Languages />Kalba</DropdownMenuItem>
            </DropdownMenuSubContent>
          </DropdownMenuSub>
          <DropdownMenuSeparator />
          <DropdownMenuCheckboxItem v-model="follow">Sekti</DropdownMenuCheckboxItem>
          <DropdownMenuSeparator />
          <DropdownMenuLabel>Rikiuoti</DropdownMenuLabel>
          <DropdownMenuRadioGroup v-model="sort">
            <DropdownMenuRadioItem value="date">Pagal datą</DropdownMenuRadioItem>
            <DropdownMenuRadioItem value="name">Pagal pavadinimą</DropdownMenuRadioItem>
          </DropdownMenuRadioGroup>
          <DropdownMenuSeparator />
          <DropdownMenuItem><Archive />Archyvuoti</DropdownMenuItem>
          <DropdownMenuItem variant="destructive"><Trash2 />Ištrinti</DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    `,
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(within(canvasElement).getByRole('button', { name: 'Veiksmai' }));
    await waitFor(() => expect(screen.getByRole('menuitem', { name: 'Redaguoti' })).toBeVisible());
    await userEvent.hover(screen.getByRole('menuitem', { name: 'Išvaizda' }));
    await waitFor(() => expect(screen.getByRole('menuitem', { name: 'Kalba' })).toBeVisible());
  },
});

/** The same menu in the dark theme, for the contrast check. */
export const AllRowsDarkCheck = meta.story({
  ...AllRows.input,
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
