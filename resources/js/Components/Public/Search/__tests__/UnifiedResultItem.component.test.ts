import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vite-plus/test';

import UnifiedResultItem from '../UnifiedResultItem.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

it('renders the readable part of a search summary', () => {
  const wrapper = mount(UnifiedResultItem, {
    props: {
      collection: 'news',
      doc: {
        id: 1,
        title: 'Naujiena',
        short:
          '<style>p{}</style><script>void(0)</script><p>Tekstas &amp; <strong>žodžiai</strong></p><img src="/photo.png" onload="void(0)">',
      },
      icon: { template: '<span />' },
    },
  });

  expect(wrapper.text()).toContain('Tekstas & žodžiai');
  expect(wrapper.text()).not.toContain('void(0)');
  expect(wrapper.find('img, script, style, strong').exists()).toBe(false);
});

it('uses doc.public_url for cross-tenant news and page search hits', () => {
  const newsWrapper = mount(UnifiedResultItem, {
    props: {
      collection: 'news',
      doc: {
        id: 10,
        title: 'MIF naujiena',
        permalink: 'mif-naujiena',
        public_url: 'https://mif.vusa.test/lt/naujiena/mif-naujiena',
      },
      icon: { template: '<span />' },
    },
  });

  const pageWrapper = mount(UnifiedResultItem, {
    props: {
      collection: 'pages',
      doc: {
        id: 20,
        title: 'MIF puslapis',
        permalink: 'mif-puslapis',
        public_url: 'https://mif.vusa.test/lt/mif-puslapis',
      },
      icon: { template: '<span />' },
    },
  });

  expect(newsWrapper.find('a').attributes('href')).toBe(
    'https://mif.vusa.test/lt/naujiena/mif-naujiena',
  );
  expect(pageWrapper.find('a').attributes('href')).toBe('https://mif.vusa.test/lt/mif-puslapis');
});

it('labels an excerpt from a document file, but not from a page body', () => {
  const doc = {
    id: 1,
    title: 'Protokolas',
    _searchMatch: {
      field: 'body',
      segments: [
        { text: 'dėl ', matched: false },
        { text: 'stipendijų', matched: true },
      ],
    },
  };
  const render = (collection: 'documents' | 'pages') =>
    mount(UnifiedResultItem, { props: { collection, doc, icon: { template: '<span />' } } });

  expect(render('documents').text()).toContain('search.document_found_in_text');
  expect(render('documents').get('mark').text()).toBe('stipendijų');
  expect(render('pages').get('mark').text()).toBe('stipendijų');
  expect(render('pages').text()).not.toContain('search.document_found_in_text');
});
