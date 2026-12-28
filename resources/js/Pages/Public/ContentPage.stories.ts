import { expect, waitFor } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import {
  contentPageResolvedParts,
  defaultContentPage,
  longTitleContentPage,
  sectionWidthsContentPage,
  wideContentPage,
} from '@/mocks/publicContentFixtures';
import { publicPageProps } from '@/mocks/publicPageProps';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ContentPage from './ContentPage.vue';

type State =
  | 'default'
  | 'noContentsList'
  | 'longTitle'
  | 'sectionWidths'
  | 'sectionWidthsNoContentsList';

const SUPPORT_NAV_ITEM_ID = 22;

const contentPageNavigation = publicPageProps().mainNavigation.map((item) =>
  item.name === 'Studijos ir mokslas'
    ? {
        ...item,
        id: 20,
        parent_id: 0,
        links: item.links.map((column) =>
          column.map((link) =>
            link.url === '/lt/finansine-parama'
              ? { ...link, id: SUPPORT_NAV_ITEM_ID, parent_id: 20 }
              : link,
          ),
        ),
      }
    : item,
);

const pageConfig = publicPage({
  component: 'Public/ContentPage',
  pageProps: { mainNavigation: contentPageNavigation },
});

const pages: Record<State, unknown> = {
  default: defaultContentPage,
  noContentsList: wideContentPage,
  longTitle: longTitleContentPage,
  sectionWidths: sectionWidthsContentPage,
  sectionWidthsNoContentsList: { ...sectionWidthsContentPage, show_table_of_contents: false },
};

/** Published content page with masthead, table of contents rail, child links and update footer. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...pageConfig,
  title: 'Public/Pages/Content page',
  component: ContentPage as Component,
  globals: { surface: 'public' },
  argTypes: {
    state: { control: 'inline-radio', options: Object.keys(pages) },
  },
  args: { state: 'default' },
  parameters: {
    ...pageConfig.parameters,
    controls: { include: ['state'] },
  },
  render: renderPage<{ state: State }>(ContentPage, {
    props: ({ state }) => ({
      navigationItemId: state === 'default' ? SUPPORT_NAV_ITEM_ID : null,
      page: pages[state],
      resolvedParts: state === 'noContentsList' ? {} : contentPageResolvedParts,
    }),
  }),
});

export default meta;

export const WithContentsList = meta.story();

export const WithoutContentsList = meta.story({
  args: { state: 'noContentsList' },
});

export const LongTitle = meta.story({
  args: { state: 'longTitle' },
});

/** Where a section's content starts, inside whatever side padding it has. */
function contentLeft(canvas: HTMLElement, id: number): number {
  const inner = canvas.querySelector<HTMLElement>(`#rc-${id} > div`)!;
  return Math.round(
    inner.getBoundingClientRect().left + Number.parseFloat(getComputedStyle(inner).paddingLeft),
  );
}

const textLeft = (canvas: HTMLElement) =>
  Math.round(
    canvas.querySelector('.rc-canvas > .rc-prose, .rc-canvas .rc-prose')!.getBoundingClientRect()
      .left,
  );

async function sectionsReady(canvas: HTMLElement) {
  await waitFor(
    () => expect(canvas.querySelectorAll('.rc-canvas [id^="rc-40"] > div')).toHaveLength(5),
    { timeout: 5000 },
  );
}

async function onlyFullWidthHasLines(canvas: HTMLElement) {
  for (const id of [402, 403, 405]) {
    const section = canvas.querySelector<HTMLElement>(`#rc-${id}`)!;
    await expect(getComputedStyle(section).borderLeftWidth).toBe('0px');
    await expect(getComputedStyle(section).borderTopWidth).toBe('0px');
  }
  await expect(getComputedStyle(canvas.querySelector('#rc-404')!).borderTopWidth).toBe('1px');
}

/** Beside the contents list everything starts at the text's left edge, whatever its width. */
export const SectionWidths = meta.story({
  tags: ['variant'],
  args: { state: 'sectionWidths' },
  play: async ({ canvasElement }) => {
    await sectionsReady(canvasElement);
    for (const id of [401, 402, 403, 404, 405])
      await expect(contentLeft(canvasElement, id)).toBe(textLeft(canvasElement));
    await onlyFullWidthHasLines(canvasElement);
  },
});

/** Without it the widths are centered, and an accordion still lines up with the text. */
export const SectionWidthsWithoutContentsList = meta.story({
  tags: ['variant'],
  args: { state: 'sectionWidthsNoContentsList' },
  play: async ({ canvasElement }) => {
    await sectionsReady(canvasElement);
    await expect(contentLeft(canvasElement, 401)).toBe(textLeft(canvasElement));
    await expect(contentLeft(canvasElement, 403)).toBeLessThanOrEqual(
      contentLeft(canvasElement, 402),
    );
    await onlyFullWidthHasLines(canvasElement);
  },
});

export const Phone = meta.story({ ...phoneStory });
