import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import ShowKnowledgeBase from '@/Pages/Admin/Knowledge/ShowKnowledgeBase.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { KnowledgeItemKind } from '@/Types/enums';
import type { WikiIndexEntry } from '@/Types/learning';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
beforeEach(() => {
  vi.clearAllMocks();
  vi.mocked(usePage).mockReturnValue({ ...createMockPage(), url: '/mano/knowledge' });
});

const entry = (
  id: string,
  title: string,
  overrides: Partial<WikiIndexEntry> = {},
): WikiIndexEntry => ({
  id,
  kind: KnowledgeItemKind.Term,
  title,
  abbreviation: '',
  summary: '',
  summaryHtml: '',
  url: `/mano/knowledge/items/${id}`,
  thumbnailUrl: null,
  sectionId: null,
  order: 0,
  updatedAt: null,
  ...overrides,
});
// The server sends sections in order.
const sections = [
  { id: 'first', title: 'Pirmas', description: 'Mokymų medžiaga', order: 1 },
  { id: 'second', title: 'Antras', description: '', order: 2 },
  { id: 'empty', title: 'Tuščias', description: '', order: 3 },
];
const index = [
  entry('akreditacija', 'Akreditacija', {
    sectionId: 'first',
    order: 1,
    summary: 'Leidimas vykdyti studijas.',
    updatedAt: '2026-11-01T00:00:00Z',
  }),
  entry('skvc', 'Studijų kokybės vertinimo centras', {
    abbreviation: 'SKVC',
    sectionId: 'first',
    updatedAt: '2026-11-10T00:00:00Z',
  }),
  entry('slides', 'Mokymų skaidrės', {
    sectionId: 'first',
    order: 2,
    kind: KnowledgeItemKind.Material,
  }),
  entry('senatas', 'Senatas', { sectionId: 'second' }),
  entry('zodis', 'Žodynas'),
];
function render(props: { reading?: { done: number; total: number }; doneIds?: string[] } = {}) {
  return mount(ShowKnowledgeBase, {
    props: { reading: { done: 2, total: 5 }, index, sections, ...props },
    global: { stubs: commonStubs },
  });
}

describe('Wiki home', () => {
  it('links to the reading list only when something is assigned', () => {
    const wrapper = render();
    const link = wrapper.get('[data-slot="wiki-reading"]');
    expect(link.attributes('href')).toBe(`${route('learningPath.show')}#reading`);
    expect(link.text()).toContain('2/5');
    wrapper.unmount();

    const unassigned = render({ reading: { done: 0, total: 0 } });
    expect(unassigned.find('[data-slot="wiki-reading"]').exists()).toBe(false);
    unassigned.unmount();
  });

  it('shows sections as portals, recent changes and letters', () => {
    const wrapper = render();
    const portals = wrapper
      .get('[data-slot="wiki-sections"]')
      .findAll('h3')
      .map((heading) => heading.text());
    expect(portals).toEqual(['Pirmas', 'Antras', 'learning.wiki.unsorted']);
    expect(
      wrapper
        .get('#section-first')
        .findAll('[data-slot="wiki-page-list"] li')
        .map((row) => row.get('a').attributes('href')),
    ).toEqual([
      '/mano/knowledge/items/skvc',
      '/mano/knowledge/items/akreditacija',
      '/mano/knowledge/items/slides',
    ]);
    expect(wrapper.text()).not.toContain('Tuščias');
    expect(
      wrapper.get('[data-slot="wiki-aside"]').findAll('[data-slot="wiki-page-list"] li')[0]!.text(),
    ).toContain('SKVC');
    expect(
      wrapper
        .get('[data-slot="wiki-aside"]')
        .findAll('nav li')
        .map((letter) => letter.text()),
    ).toEqual(['A', 'S', 'Ž']);
    wrapper.unmount();
  });

  it('searches titles, abbreviations and summaries without diacritics and replaces the home blocks', async () => {
    const wrapper = render();
    await wrapper.get('[data-slot="wiki-search"] input').setValue('skvc');
    expect(wrapper.find('[data-slot="wiki-sections"]').exists()).toBe(false);
    expect(wrapper.get('[data-slot="wiki-results"]').text()).toContain(
      'Studijų kokybės vertinimo centras',
    );
    await wrapper.get('[data-slot="wiki-search"] input').setValue('zodynas');
    expect(wrapper.get('[data-slot="wiki-results"]').findAll('li')).toHaveLength(1);
    await wrapper.get('[data-slot="wiki-search"] input').setValue('vykdyti');
    expect(wrapper.get('[data-slot="wiki-results"]').text()).toContain('Akreditacija');
    wrapper.unmount();
  });

  it('ticks learned articles in lists', () => {
    const wrapper = render({ doneIds: ['skvc'] });
    expect(
      wrapper.get('[data-slot="wiki-aside"]').findAll('[data-slot="wiki-page-learned"]'),
    ).toHaveLength(1);
    wrapper.unmount();
  });
});
