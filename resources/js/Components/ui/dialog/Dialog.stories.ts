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

import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '.';

/** A dialog confirms or shows one thing; small forms use a sheet. A confirmation has no close button, only its two answers. */
const meta = preview.meta({
  title: 'Admin/Patterns/Dialog',
  component: DialogContent,
  subcomponents: { AlertDialogContent },
  globals: { surface: 'admin' },
  // An open dialog covers the page, so each one gets its own frame on the Docs page.
  parameters: { a11y: { test: 'error' }, docs: { story: { inline: false, height: '420px' } } },
});

export default meta;

export const Default = meta.story({
  render: () => ({
    components: { Button, Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle },
    template: `
      <Dialog default-open>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Posėdžio nuoroda</DialogTitle>
            <DialogDescription>Nuorodą gali atverti visi, kurie mato posėdį.</DialogDescription>
          </DialogHeader>
          <DialogFooter><Button variant="brand">Kopijuoti nuorodą</Button></DialogFooter>
        </DialogContent>
      </Dialog>`,
  }),
  play: async () => {
    await expect(await screen.findByRole('button', { name: 'Uždaryti' })).toBeVisible();
  },
});

export const Confirmation = meta.story({
  render: () => ({
    components: { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle },
    template: `
      <AlertDialog default-open>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Ištrinti posėdį?</AlertDialogTitle>
            <AlertDialogDescription>Posėdis bus perkeltas į ištrintus, iš ten jį galėsi atkurti.</AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Atšaukti</AlertDialogCancel>
            <AlertDialogAction>Ištrinti</AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>`,
  }),
  play: async () => {
    await expect(await screen.findByRole('alertdialog')).toBeVisible();
  },
});
