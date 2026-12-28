import { expect, userEvent, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { TooltipProvider } from '@/Components/ui/tooltip';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';

import NavigationBuilder from './NavigationBuilder.vue';
import type { AdminNavigationLink, AdminNavigationRoot } from './types';

/** Inline SVG so the story renders the full-height background card without network fetches. */
const heroImage = `data:image/svg+xml;utf8,${encodeURIComponent(
  '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#b91c1c"/><stop offset="1" stop-color="#7f1d1d"/></linearGradient></defs><rect width="800" height="600" fill="url(#g)"/></svg>',
)}`;

function link(
  id: number,
  name: string,
  overrides: Partial<AdminNavigationLink> = {},
): AdminNavigationLink {
  return {
    id,
    name,
    url: `/lt/${name.toLowerCase().replace(/\s+/g, '-')}`,
    parent_id: 1,
    lang: 'lt',
    order: id,
    is_active: true,
    extra_attributes: {},
    ...overrides,
  };
}

const studentamsRoot: AdminNavigationRoot = {
  ...link(1, 'Studentams'),
  parent_id: 0,
  extra_attributes: { cols: 3 },
  cols: 3,
  links: [
    [
      link(10, 'Tapk savanoriu', {
        extra_attributes: { type: 'card', image: heroImage, column: 1 },
      }),
    ],
    [
      link(20, 'Studijų kokybė', {
        extra_attributes: { column: 2, description: 'Kaip pranešti apie problemą' },
      }),
      link(21, 'Socialinės stipendijos', { extra_attributes: { column: 2 } }),
      link(22, 'Akademinė informacija', {
        extra_attributes: { column: 2, small_text: 'Nauja', badge_variant: 'rose' },
      }),
      link(23, 'Tarptautinės studijos', { extra_attributes: { column: 2, featured: true } }),
    ],
    [],
  ],
};

const apieRoot: AdminNavigationRoot = {
  ...link(2, 'Apie VU SA'),
  parent_id: 0,
  extra_attributes: { cols: 3 },
  cols: 3,
  links: [
    [
      link(30, 'Struktūra', { parent_id: 2, extra_attributes: { type: 'heading', column: 1 } }),
      link(31, 'Padaliniai', { parent_id: 2, extra_attributes: { column: 1 } }),
      link(32, 'Kontaktai', { parent_id: 2, extra_attributes: { column: 1 } }),
    ],
    [],
    [],
  ],
};

/** Interactive visual mega-menu navigation editor for public site roots and columns. */
const meta = preview.meta({
  title: 'Admin/Navigation/Navigation builder',
  component: NavigationBuilder,
  globals: { surface: 'admin' },
  decorators: [
    () => ({
      components: { TooltipProvider },
      template: '<TooltipProvider><story /></TooltipProvider>',
    }),
  ],
  argTypes: {
    roots: { control: false },
  },
  args: {
    roots: [studentamsRoot, apieRoot],
    lang: 'lt',
  },
});

export default meta;

export const EditMode = meta.story();

/** Phone width: columns, root header, and full-height card must stay inside the admin content area. */
export const EditModePhone = meta.story({
  ...phoneStory,
});

export const WithInactiveRoot = meta.story({
  args: {
    roots: [{ ...studentamsRoot, is_active: false }],
  },
});

export const DragLinks = meta.story({
  tags: ['variant'],
  globals: { viewport: { value: 'desktop', isRotated: false } },
  args: {
    roots: [
      {
        ...studentamsRoot,
        links: [
          [link(10, 'Dokumentai'), link(11, 'Studijos')],
          [link(20, 'Karjera', { extra_attributes: { column: 2 } })],
          [],
        ],
      },
    ],
  },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const pointer = userEvent.setup();
    const [first, second, empty] = canvasElement.querySelectorAll<HTMLElement>('[data-column]');
    const card = (id: number) =>
      canvasElement.querySelector<HTMLElement>(`.nav-link-card[data-link-id="${id}"]`)!;
    const ids = (column: HTMLElement) =>
      Array.from(
        column.querySelectorAll<HTMLElement>(':scope > .nav-link-card'),
        (item) => item.dataset.linkId,
      );

    async function drag(
      id: number,
      destination: HTMLElement,
      target: HTMLElement,
      afterCard = false,
    ) {
      const item = card(id);
      const handle = item.querySelector<HTMLElement>('.nav-link-handle')!;
      const start = handle.getBoundingClientRect();
      const end = target.getBoundingClientRect();
      const clientX = start.left + start.width / 2;
      const clientY = start.top + start.height / 2;

      // Sortable's touch path hit-tests the real page while the pointer is held.
      await pointer.pointer({ keys: '[TouchA>]', target: handle, coords: { clientX, clientY } });
      try {
        await pointer.pointer({
          pointerName: 'TouchA',
          target: handle,
          coords: { clientX, clientY: clientY + 8 },
        });
        await waitFor(() =>
          expect(canvasElement.querySelector('.sortable-fallback')).toBeInTheDocument(),
        );
        await pointer.pointer({
          pointerName: 'TouchA',
          target,
          coords: {
            clientX: end.left + end.width / 2,
            clientY: afterCard ? end.bottom - 3 : end.top + end.height / 2,
          },
        });
        await waitFor(() => {
          expect(item.parentElement).toBe(destination);
          if (afterCard) expect(item.previousElementSibling).toBe(target);
        });
      } finally {
        await pointer.pointer('[/TouchA]');
      }
      await waitFor(() => {
        expect(canvasElement.querySelector('.sortable-fallback')).toBeNull();
        expect(
          destination
            .getAnimations({ subtree: true })
            .filter(
              (animation) =>
                animation instanceof CSSTransition && animation.transitionProperty === 'transform',
            ),
        ).toHaveLength(0);
      });
    }

    await drag(10, first!, card(11), true);
    await waitFor(() => expect(ids(first!)).toEqual(['11', '10']));

    await drag(11, second!, card(20), true);
    await waitFor(() => {
      expect(ids(first!)).toEqual(['10']);
      expect(ids(second!)).toEqual(['20', '11']);
    });

    await drag(11, empty!, empty!);
    await waitFor(() => {
      expect(ids(second!)).toEqual(['20']);
      expect(ids(empty!)).toEqual(['11']);
    });
  },
});
