import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import { defineComponent, h, ref, type Component } from 'vue';

import { Button } from '@/Components/ui/button';

/** A button that opens the dialog or sheet in its slot, given as `{ open, setOpen }`. */
export const OverlayTrigger = defineComponent({
  props: { label: { type: String, required: true } },
  setup(props, { slots }) {
    const open = ref(false);
    const setOpen = (value: boolean) => {
      open.value = value;
    };

    return () => h('div', [
      // An open overlay hides the page from assistive tech, and axe rejects a focusable button in a hidden page.
      h(Button, { 'type': 'button', 'variant': 'outline', 'tabindex': open.value ? -1 : undefined, 'data-testid': 'overlay-trigger', 'onClick': () => setOpen(true) }, () => props.label),
      slots.default?.({ open: open.value, setOpen }),
    ]);
  },
});

/** Docs pages never run `play`, so an overlay stays closed there and opens by itself on the canvas and in tests. */
export const openOverlay = async ({ canvasElement }: { canvasElement: HTMLElement }) => {
  await userEvent.click(await within(canvasElement).findByTestId('overlay-trigger'));
  await waitFor(() => expect(screen.queryByRole('dialog') ?? screen.queryByRole('alertdialog')).toBeVisible());
};

/** Spread into the meta of a component with an `open` model; the stories then only set `args`. */
export function overlayStory(component: Component, label: string) {
  return {
    argTypes: { open: { table: { disable: true } } },
    render: (args: object) => ({
      setup: () => () => h(OverlayTrigger, { label }, {
        default: ({ open, setOpen }: { open: boolean; setOpen: (value: boolean) => void }) =>
          h(component, { ...args, open, 'onUpdate:open': setOpen }),
      }),
    }),
    play: openOverlay,
  };
}
