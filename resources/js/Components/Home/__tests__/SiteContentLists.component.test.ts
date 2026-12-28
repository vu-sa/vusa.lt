import { Link } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import type { ImageData } from '@/Types/media';

import SiteContentLists from '../SiteContentLists.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const event = (origin: string) => ({
  id: 1,
  title: 'Renginys',
  date: '2026-09-25T10:00:00Z',
  end_date: null,
  is_all_day: false,
  public_url: `${origin}/lt/renginys`,
});
const image: ImageData = {
  id: 1,
  url: '/photo.jpg',
  thumb: '/thumb.jpg',
  srcset: null,
  width: 1600,
  height: 900,
  focal_point: null,
  alt: null,
  author: null,
};
const news = (origin: string) => ({
  id: 2,
  title: 'Naujiena',
  lang: 'lt',
  permalink: 'naujiena',
  image: null as ImageData | null,
  publish_time: '2026-09-23T10:00:00Z',
  public_url: `${origin}/lt/naujiena`,
});

describe('SiteContentLists', () => {
  it.each([window.location.origin, 'https://mif.vusa.test'])(
    'separates events and news with native public links on %s',
    (origin) => {
      const wrapper = mount(SiteContentLists, {
        props: { events: [event(origin)], news: [news(origin)] },
      });

      expect(wrapper.findAll('[data-slot="site-content"]')).toHaveLength(1);
      expect(wrapper.findAll('h2').map((heading) => heading.text())).toEqual([
        'Renginiai',
        'Naujienos',
      ]);
      const rows = wrapper.findAll(
        '[data-slot="site-content-event"], [data-slot="site-content-news"]',
      );
      expect(rows.map((row) => row.attributes('data-slot'))).toEqual([
        'site-content-event',
        'site-content-news',
      ]);
      expect(rows.map((row) => row.attributes('href'))).toEqual([
        `${origin}/lt/renginys`,
        `${origin}/lt/naujiena`,
      ]);
      expect(rows.map((row) => row.text())).toEqual([
        expect.stringContaining('Renginys'),
        expect.stringContaining('Naujiena'),
      ]);
      expect(wrapper.findComponent(Link).exists()).toBe(false);
    },
  );

  it('leads with the newest article only while its photo loads', async () => {
    const articles = [1, 2].map((id) => ({ ...news(window.location.origin), id, image }));
    const wrapper = mount(SiteContentLists, { props: { events: [], news: articles } });

    expect(wrapper.findAll('[data-lead]')).toHaveLength(1);
    expect(wrapper.findAll('img').map((img) => img.attributes('src'))).toEqual(['/photo.jpg']);

    await wrapper.get('img').trigger('error');
    expect(wrapper.find('[data-lead]').exists()).toBe(false);
    expect(wrapper.findAll('a')).toHaveLength(2);
  });

  it('shows an ordinary row when the newest article has no photo', () => {
    const wrapper = mount(SiteContentLists, {
      props: {
        events: [],
        news: [news(window.location.origin), { ...news(window.location.origin), id: 3, image }],
      },
    });

    expect(wrapper.find('[data-lead]').exists()).toBe(false);
    expect(wrapper.find('img').exists()).toBe(false);
  });

  it.each([
    ['the start time', {}, '13:00'],
    ['a time range', { end_date: '2026-09-25T12:00:00Z' }, '13:00–15:00'],
    ['all day', { is_all_day: true }, 'Visą dieną'],
  ])('says when a one-day event happens: %s', (_, overrides, expected) => {
    const wrapper = mount(SiteContentLists, {
      props: { events: [{ ...event(window.location.origin), ...overrides }], news: [] },
    });

    expect(wrapper.get('[data-slot="site-content-event-when"]').text()).toBe(expected);
  });

  it('gives the full date range for an event over several days', () => {
    const wrapper = mount(SiteContentLists, {
      props: {
        events: [{ ...event(window.location.origin), end_date: '2026-09-27T12:00:00Z' }],
        news: [],
      },
    });

    expect(wrapper.get('[data-slot="site-content-event-when"]').text()).toMatch(/25.27/);
  });

  it('omits empty groups and keeps all three articles accessible', () => {
    const articles = [1, 2, 3].map((id) => ({ ...news(window.location.origin), id }));
    const wrapper = mount(SiteContentLists, { props: { events: [], news: articles } });

    expect(wrapper.findAll('h2').map((heading) => heading.text())).toEqual(['Naujienos']);
    expect(wrapper.findAll('a')).toHaveLength(3);
  });

  it('renders nothing when there are neither events nor news', () => {
    expect(
      mount(SiteContentLists, { props: { events: [], news: [] } })
        .find('[data-slot="site-content"]')
        .exists(),
    ).toBe(false);
  });
});
