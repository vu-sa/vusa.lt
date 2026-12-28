import { expect, screen } from 'storybook/test';

import preview from '#storybook/preview';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/Components/ui/alert-dialog';
import { Button } from '@/Components/ui/button';
import { openOverlay, OverlayTrigger } from '@/mocks/overlayStory';

import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '.';

/** A dialog confirms or shows one thing; small forms use a sheet. A confirmation has no close button, only its two answers. */
const meta = preview.meta({
  title: 'Admin UI/Overlays/Dialog',
  component: DialogContent,
  subcomponents: { AlertDialogContent },
  globals: { surface: 'admin' },
});

export default meta;

export const Default = meta.story({
  render: () => ({
    components: {
      Button,
      Dialog,
      DialogContent,
      DialogDescription,
      DialogFooter,
      DialogHeader,
      DialogTitle,
      OverlayTrigger,
    },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Dalytis"><Dialog :open @update:open="setOpen">
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Posėdžio nuoroda</DialogTitle>
            <DialogDescription>Nuorodą gali atverti visi, kurie mato posėdį.</DialogDescription>
          </DialogHeader>
          <DialogFooter><Button variant="brand">Kopijuoti nuorodą</Button></DialogFooter>
        </DialogContent>
      </Dialog></OverlayTrigger>`,
  }),
  play: async (context) => {
    await openOverlay(context);
    await expect(await screen.findByRole('button', { name: 'Uždaryti' })).toBeVisible();
  },
});

export const Confirmation = meta.story({
  render: () => ({
    components: {
      AlertDialog,
      AlertDialogAction,
      AlertDialogCancel,
      AlertDialogContent,
      AlertDialogDescription,
      AlertDialogFooter,
      AlertDialogHeader,
      AlertDialogTitle,
      OverlayTrigger,
    },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Paskelbti naujieną"><AlertDialog :open @update:open="setOpen">
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Paskelbti naujieną?</AlertDialogTitle>
            <AlertDialogDescription>Ją iš karto matys visi svetainės lankytojai.</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Atšaukti</AlertDialogCancel>
            <AlertDialogAction>Paskelbti</AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog></OverlayTrigger>`,
  }),
  play: openOverlay,
});

/** What deletes, removes or takes access away: the danger colour, and an icon beside the title. */
export const DangerousConfirmation = meta.story({
  render: () => ({
    components: {
      AlertDialog,
      AlertDialogAction,
      AlertDialogCancel,
      AlertDialogContent,
      AlertDialogDescription,
      AlertDialogFooter,
      AlertDialogHeader,
      AlertDialogTitle,
      OverlayTrigger,
    },
    template: `
      <OverlayTrigger v-slot="{ open, setOpen }" label="Ištrinti posėdį"><AlertDialog :open @update:open="setOpen">
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle destructive>Ištrinti posėdį?</AlertDialogTitle>
            <AlertDialogDescription>Posėdis bus perkeltas į ištrintus, iš ten jį galėsi atkurti.</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Atšaukti</AlertDialogCancel>
            <AlertDialogAction variant="destructive">Ištrinti</AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog></OverlayTrigger>`,
  }),
  play: openOverlay,
});
