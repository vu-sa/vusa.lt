import preview from '#storybook/preview';
import { Button } from '@/Components/ui/button';
import { openOverlay, OverlayTrigger } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import {
  Drawer,
  DrawerContent,
  DrawerDescription,
  DrawerFooter,
  DrawerHeader,
  DrawerTitle,
} from '.';

/**
 * A panel dragged by its handle, used on phones in place of a dialog that takes several steps.
 * Use Sheet for filters, short forms and menus, and Dialog on wider screens.
 */
const meta = preview.type<{ args: { direction: 'bottom' | 'right' } }>().meta({
  title: 'Admin UI/Overlays/Drawer',
  component: Drawer,
  subcomponents: { DrawerContent, DrawerHeader, DrawerFooter },
  globals: { surface: 'admin' },
  argTypes: { direction: { control: 'inline-radio', options: ['bottom', 'right'] } },
  args: { direction: 'bottom' },
  parameters: { controls: { include: ['direction'] } },
  render: (args) => ({
    components: {
      Button,
      Drawer,
      DrawerContent,
      DrawerDescription,
      DrawerFooter,
      DrawerHeader,
      DrawerTitle,
      OverlayTrigger,
    },
    setup: () => ({ args }),
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Klausimo tipas">
        <Drawer :open :direction="args.direction" :should-scale-background="false" @update:open="setOpen">
          <DrawerContent>
            <DrawerHeader>
              <DrawerTitle>Klausimo tipas</DrawerTitle>
              <DrawerDescription>Nuo jo priklauso, ką reikės užpildyti.</DrawerDescription>
            </DrawerHeader>
            <ul class="divide-y divide-border px-4 text-sm">
              <li class="py-3">Balsuojama</li>
              <li class="py-3">Informacinis</li>
              <li class="py-3">Atidėtas</li>
            </ul>
            <DrawerFooter><Button type="button" variant="outline" @click="setOpen(false)">Uždaryti</Button></DrawerFooter>
          </DrawerContent>
        </Drawer>
      </OverlayTrigger>
    `,
  }),
  play: openOverlay,
});

export default meta;

export const FromBottom = meta.story({ ...phoneStory });

export const FromRight = meta.story({ args: { direction: 'right' } });
