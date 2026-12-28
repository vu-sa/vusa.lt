import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, it, expect, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { createBreadcrumbState } from '@/Composables/useBreadcrumbsUnified';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import ContentPage from '../ContentPage.vue';

describe('Public/ContentPage.vue', () => {
  const stubs = {
    ...commonStubs,
    RichContentParser: { props: ['content', 'resolved'], template: '<div class="rc-stub" />' },
    TableOfContents: { props: ['links'], template: '<div class="toc-stub" />' },
    FeedbackPopover: { template: '<div class="feedback-stub" />' },
  };

  function makePage(overrides: Record<string, unknown> = {}) {
    return {
      title: 'Test Page',
      show_table_of_contents: true,
      show_title: true,
      last_edited_at: '2026-01-15T10:00:00Z',
      updated_at: '2026-01-15T10:00:00Z',
      content: { parts: [] },
      ...overrides,
    };
  }

  it('renders the last-updated footer at the bottom, not in the header', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage());

    const wrapper = mount(ContentPage, {
      props: { navigationItemId: 1, page: makePage() },
      global: { stubs },
    });

    const header = wrapper.find('header');
    expect(header.text()).not.toContain('atnaujinta');
    expect(header.find('time').exists()).toBe(false);

    const footer = wrapper.find('footer');
    expect(footer.exists()).toBe(true);
    expect(footer.find('time').exists()).toBe(true);
    // Static, absolute date — never a relative "prieš X dienų" string, even though
    // the fixture date is recent.
    expect(footer.text()).toContain('2026');
  });

  /** Only the class binding is asserted: jsdom resolves no stylesheet, so the rendered size can't be measured. */
  it('gives the text a responsive reading font-size', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage());

    const wrapper = mount(ContentPage, {
      props: { navigationItemId: 1, page: makePage() },
      global: { stubs },
    });

    const canvas = wrapper.find('.rc-shell .rc-canvas');
    expect(canvas.exists()).toBe(true);
    expect(canvas.classes()).toContain('text-base');
    expect(canvas.classes()).toContain('md:text-[1.0625rem]');
  });

  it('aligns the text to the left only beside a contents list', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage());
    const content = {
      parts: [
        { id: 1, type: 'shadcn-accordion', json_content: [], options: { title: 'Klausimai' } },
      ],
    };
    const align = (showContents: boolean) =>
      mount(ContentPage, {
        props: {
          navigationItemId: 1,
          page: makePage({ content, show_table_of_contents: showContents }),
        },
        global: { stubs },
      })
        .get('.rc-canvas')
        .attributes('data-align');

    expect(align(true)).toBe('start');
    expect(align(false)).toBeUndefined();
  });

  it('uses a smaller, more open title style for long page titles', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage());

    const wrapper = mount(ContentPage, {
      props: {
        navigationItemId: 1,
        page: makePage({
          title: 'A long title that needs more room to remain readable across every viewport',
        }),
      },
      global: { stubs },
    });

    const title = wrapper.find('h1');
    expect(title.classes()).toContain('text-3xl');
    expect(title.classes()).toContain('sm:text-4xl');
    expect(title.classes()).toContain('lg:text-5xl');
  });

  it('keeps highlights first and subpages last in the content flow', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage());

    const wrapper = mount(ContentPage, {
      props: {
        navigationItemId: 1,
        page: makePage({
          highlights: ['Svarbu'],
          children: [{ title: 'Vaikas', url: '/lt/vaikas' }],
        }),
      },
      global: { stubs },
    });

    const order = Array.from(wrapper.get('.rc-canvas').element.children).map(
      (child) => child.tagName + (child.className === 'rc-stub' ? '.content' : ''),
    );
    expect(order).toEqual(['ASIDE', 'DIV.content', 'SECTION', 'FOOTER']);
  });

  it('renders no footer when the page has no last-edited/updated date', () => {
    vi.mocked(usePage).mockReturnValue(createMockPage());

    const wrapper = mount(ContentPage, {
      props: { navigationItemId: 1, page: makePage({ last_edited_at: null, updated_at: null }) },
      global: { stubs },
    });

    expect(wrapper.find('footer').exists()).toBe(false);
  });

  it.each([
    [
      999,
      [
        ['Tėvinis puslapis', '/lt/tevinis'],
        ['Vaikinis puslapis', undefined],
      ],
    ],
    [2, [['Navigacijos puslapis', '/lt/navigacija']]],
  ])(
    'uses the appropriate breadcrumb trail for navigation item %s',
    (navigationItemId, expectedTrail) => {
      vi.mocked(usePage).mockReturnValue(
        createMockPage({
          mainNavigation: [{ id: 2, name: 'Navigacijos puslapis', url: '/lt/navigacija' }],
        }),
      );

      let state!: ReturnType<typeof createBreadcrumbState>;
      const Host = defineComponent({
        setup() {
          state = createBreadcrumbState('public');
          return () =>
            h(ContentPage, {
              navigationItemId,
              page: makePage({
                title: 'Vaikinis puslapis',
                ancestors: [
                  { id: 1, title: 'Tėvinis puslapis', permalink: 'tevinis', url: '/lt/tevinis' },
                ],
              }),
            });
        },
      });

      const wrapper = mount(Host, { global: { stubs } });

      expect(state.breadcrumbs.value.slice(1).map((crumb) => [crumb.label, crumb.href])).toEqual(
        expectedTrail,
      );
      wrapper.unmount();
    },
  );
});
