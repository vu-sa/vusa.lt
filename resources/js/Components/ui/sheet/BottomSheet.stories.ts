import { Pencil, Trash2 } from '@lucide/vue';
import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { ref } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame, openOverlay } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import SheetForm from '@/Components/Patterns/SheetForm.vue';
import RecordActionMenu from '@/Components/Patterns/RecordActionMenu.vue';
import { Button } from '@/Components/ui/button';

import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '.';

/** Bottom sheets share one handle. Pull it down to close; the content scrolls without moving the sheet. */
const meta = preview.meta({
  title: 'Admin/Patterns/Bottom sheet',
  component: SheetContent,
  subcomponents: { SheetForm, RecordActionMenu },
  globals: { surface: 'admin', ...phoneStory.globals },
  parameters: { ...phoneStory.parameters, a11y: { test: 'error' } },
});

export default meta;

const expectHandle = async () => {
  const dialog = await screen.findByRole('dialog');
  await waitFor(() => expect(dialog).toBeVisible());
  await expect(document.querySelector('[data-slot="sheet-handle"]')).toBeInTheDocument();
};

export const Filters = meta.story({
  render: () => ({
    components: { Button, Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle },
    setup() {
      const open = ref(false);

      return { open };
    },
    template: `
      <Button variant="outline" data-testid="overlay-trigger" @click="open = true">Filtrai</Button>
      <Sheet v-model:open="open">
        <SheetContent side="bottom" class="max-h-[85dvh] overflow-y-auto">
          <SheetHeader><SheetTitle>Filtrai</SheetTitle><SheetDescription>Pasirink, ką rodyti.</SheetDescription></SheetHeader>
          <ul class="px-4 pb-6"><li v-for="n in 30" :key="n" class="border-b border-border py-3">Padalinys {{ n }}</li></ul>
        </SheetContent>
      </Sheet>
    `,
  }),
  play: async (context) => {
    if (inDocsFrame()) {
      return;
    }

    await openOverlay(context);
    await expectHandle();
  },
});

export const Form = meta.story({
  render: () => ({
    components: { Button, SheetForm },
    setup() {
      const open = ref(false);

      return { open };
    },
    template: `
      <Button variant="outline" data-testid="overlay-trigger" @click="open = true">Nauja žyma</Button>
      <SheetForm v-model:open="open" title="Nauja žyma" description="Pakeitimai neišsaugoti, todėl uždarant paklausiama." dirty>
        <div class="px-6 py-4">Formos laukai</div>
      </SheetForm>
    `,
  }),
  play: async (context) => {
    if (inDocsFrame()) {
      return;
    }

    await openOverlay(context);
    await expectHandle();
  },
});

export const DirtyDiscard = Form.extend({
  play: async (context) => {
    if (inDocsFrame()) {
      return;
    }

    await Form.play(context);
    const sheet = within(await screen.findByRole('dialog', { name: 'Nauja žyma' }));
    await userEvent.click(sheet.getByRole('button', { name: 'Atšaukti' }));
    const prompt = await screen.findByRole('alertdialog', { name: 'Uždaryti neišsaugojus?' });
    await waitFor(() => expect(prompt).toBeVisible());
  },
});

export const Menu = meta.story({
  render: () => ({
    components: { RecordActionMenu },
    setup() {
      const actions = [
        { key: 'edit', label: 'Redaguoti', icon: Pencil },
        { key: 'delete', label: 'Ištrinti', icon: Trash2, destructive: true },
      ];

      return { actions };
    },
    template: '<RecordActionMenu :actions label="Daugiau veiksmų" />',
  }),
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) {
      return;
    }

    await userEvent.click(within(canvasElement).getByTestId('record-overflow-sheet-trigger'));
    await expectHandle();
  },
});
