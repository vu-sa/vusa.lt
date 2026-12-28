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

    return () =>
      h('div', [
        // An open overlay hides the page from assistive tech, and axe rejects a focusable button in a hidden page.
        h(
          Button,
          {
            type: 'button',
            variant: 'outline',
            tabindex: open.value ? -1 : undefined,
            'data-testid': 'overlay-trigger',
            onClick: () => setOpen(true),
          },
          () => props.label,
        ),
        slots.default?.({ open: open.value, setOpen }),
      ]);
  },
});

/** A framed story on a Docs page runs its `play` there, and opening or focusing something would scroll the whole page. */
export const inDocsFrame = () => window.frameElement?.id.startsWith('iframe--') ?? false;

/** Opens the overlay on the canvas and in tests. Docs pages skip `play` for inline stories but run it in framed ones. */
export const openOverlay = async ({ canvasElement }: { canvasElement: HTMLElement }) => {
  if (inDocsFrame()) {
    return;
  }

  await userEvent.click(await within(canvasElement).findByTestId('overlay-trigger'));
  await waitFor(() =>
    expect(screen.queryByRole('dialog') ?? screen.queryByRole('alertdialog')).toBeVisible(),
  );
};

/** Spread into the meta of a component with an `open` model; the stories then only set `args`. */
export function overlayStory(component: Component, label: string, createProps?: () => object) {
  return {
    argTypes: { open: { table: { disable: true } } },
    render: (args: object) => ({
      setup() {
        const props = createProps?.();

        return () =>
          h(
            OverlayTrigger,
            { label },
            {
              default: ({ open, setOpen }: { open: boolean; setOpen: (value: boolean) => void }) =>
                h(component, { ...args, ...props, open, 'onUpdate:open': setOpen }),
            },
          );
      },
    }),
    play: openOverlay,
  };
}
