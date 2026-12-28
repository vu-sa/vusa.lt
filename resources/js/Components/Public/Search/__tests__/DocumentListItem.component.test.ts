import { mount } from '@vue/test-utils';
import { afterEach, describe, test, expect, vi } from 'vite-plus/test';

vi.mock('vue-sonner', () => ({
  toast: {
    success: vi.fn(),
    error: vi.fn(),
    info: vi.fn(),
  },
}));
vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import type { DocumentDisplayItem } from '@/Composables/useDocumentDisplay';
import { documentWithMatch, type SearchMatchDocument } from '@/Search/core/matches';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs, stubIcon } from '@/tests/stubs';

import DocumentListItem from '../DocumentListItem.vue';

const { stubProperty, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

// Icons are stubbed per the project's "real components by default" policy —
// @iconify/vue's <Icon> fetches icon data at runtime, which is unnecessary
// noise here since we assert on href/badge/warning presence, not icon markup.
const stubs = { ...commonStubs, Icon: stubIcon('icon') };

const baseDocument: DocumentDisplayItem = {
  id: 1,
  title: 'VU SA Veiklos ataskaita 2022-2023 m. m',
  anonymous_url: 'https://sharepoint.example.com/document/123',
  share_url: 'https://vusa.lt/d/abc123',
};

describe('DocumentListItem', () => {
  test('highlights the matching title in place without a duplicate excerpt', () => {
    const title = 'VU SA Įstatai (nuo 2025 m.)';
    const matches = documentWithMatch({
      document: { title },
      highlights: [
        { field: 'title', snippet: 'VU SA ⟦Įstat⟧ai (nuo 2025 m.)' },
        { field: 'summary', snippet: 'VU SA ⟦Įstat⟧ai (nuo 2025 m.)' },
      ],
    }) as SearchMatchDocument;
    const wrapper = mount(DocumentListItem, {
      props: { document: { ...baseDocument, ...matches, title } },
      global: { stubs },
    });
    for (const heading of wrapper.findAll('h3')) {
      expect(heading.text()).toBe(title);
      expect(heading.get('mark').text()).toBe('Įstat');
    }
    expect(wrapper.find('[data-field="summary"]').exists()).toBe(false);
  });

  test('highlights a matched type in the meta line and a body match in the summary slot', () => {
    const matches = documentWithMatch({
      document: {
        title: baseDocument.title,
        content_type: 'Įstatai',
        summary: 'Organizacijos taisyklės',
      },
      highlights: [
        { field: 'content_type', snippet: '⟦Įstat⟧ai' },
        { field: 'body', snippet: 'pagal ⟦įstat⟧us' },
      ],
    }) as SearchMatchDocument;
    const wrapper = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          ...matches,
          content_type: 'Įstatai',
          summary: 'Organizacijos taisyklės',
        },
      },
      global: { stubs },
    });
    expect(wrapper.get('[data-field="content_type"] mark').text()).toBe('Įstat');
    expect(wrapper.get('[data-field="body"]').text()).toBe('pagal įstatus');
    expect(wrapper.text()).not.toContain('Organizacijos taisyklės');
    // Nothing sits in the title itself.
    expect(wrapper.find('h3 [data-slot="search-match"]').exists()).toBe(false);
  });

  test('shows where a file text match was found, even without a summary', () => {
    const matches = documentWithMatch({
      document: { title: baseDocument.title },
      highlights: [{ field: 'body', snippet: 'dėl ⟦stipendijų⟧ skyrimo' }],
    }) as SearchMatchDocument;
    const wrapper = mount(DocumentListItem, {
      props: { document: { ...baseDocument, ...matches } },
      global: { stubs },
    });

    expect(wrapper.get('[data-field="body"]').text()).toBe('dėl stipendijų skyrimo');
    expect(wrapper.text()).toContain('search.document_found_in_text');
  });

  test('quotes the file when only another form of the word matched', () => {
    const matches = documentWithMatch({
      document: { title: baseDocument.title },
      highlights: [{ field: 'search_text_lt', snippet: 'skirti ⟦stipendijas⟧ studentams' }],
    }) as SearchMatchDocument;
    const row = (document: Partial<DocumentDisplayItem>) =>
      mount(DocumentListItem, {
        props: { document: { ...baseDocument, ...matches, ...document } },
        global: { stubs },
      });

    expect(row({}).get('[data-field="body"] mark').text()).toBe('stipendijas');
    expect(row({ summary: 'Dėl stipendijas gavusių' }).text()).not.toContain(
      'search.document_found_in_text',
    );
  });

  test('does not claim a summary match came from the file text', () => {
    const matches = documentWithMatch({
      document: { title: baseDocument.title, summary: 'Stipendijų tvarka' },
      highlights: [{ field: 'summary', snippet: '⟦Stipendijų⟧ tvarka' }],
    }) as SearchMatchDocument;
    const wrapper = mount(DocumentListItem, {
      props: { document: { ...baseDocument, ...matches, summary: 'Stipendijų tvarka' } },
      global: { stubs },
    });

    expect(wrapper.get('[data-field="summary"]').text()).toBe('Stipendijų tvarka');
    expect(wrapper.text()).not.toContain('search.document_found_in_text');
  });

  test('highlights a matched year in the date', () => {
    const matches = documentWithMatch({
      document: { title: baseDocument.title, document_year: '2024' },
      highlights: [{ field: 'document_year', snippet: '⟦2024⟧' }],
    }) as SearchMatchDocument;
    const wrapper = mount(DocumentListItem, {
      props: { document: { ...baseDocument, ...matches, document_date: '2024-05-12' } },
      global: { stubs },
    });
    expect(wrapper.get('[data-field="document_year"]').text()).toBe('2024-05-12');
    expect(wrapper.get('[data-field="document_year"] mark').text()).toBe('2024');
  });

  test('links to link_url for a resolved shortcut document', () => {
    const wrapper = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          name: 'ataskaita2023.vusa.lt.url',
          link_url: 'https://ataskaita2023.vusa.lt',
        },
      },
      global: { stubs },
    });

    expect(wrapper.find('a').attributes('href')).toBe('https://ataskaita2023.vusa.lt');
  });

  test('links to share_url for a normal document', () => {
    const wrapper = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          name: 'protokolas.pdf',
        },
      },
      global: { stubs },
    });

    expect(wrapper.find('a').attributes('href')).toBe('https://vusa.lt/d/abc123');
  });

  test('hides the download button for a shortcut document', () => {
    const wrapper = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          name: 'ataskaita2023.vusa.lt.url',
          link_url: 'https://ataskaita2023.vusa.lt',
        },
      },
      global: { stubs },
    });

    expect(wrapper.get('[data-slot="document-actions"]').text()).not.toContain('download');
  });

  test('shows the download button for a normal document', () => {
    const wrapper = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          name: 'protokolas.pdf',
        },
      },
      global: { stubs },
    });

    expect(wrapper.get('[data-slot="document-actions"] a').attributes('href')).toBe(
      'https://vusa.lt/d/abc123?download=1',
    );
  });

  test('links to the meeting event only when the document belongs to an announced meeting', () => {
    const linked = mount(DocumentListItem, {
      props: { document: { ...baseDocument, calendar_event_id: 42 } },
      global: { stubs },
    });
    const plain = mount(DocumentListItem, { props: { document: baseDocument }, global: { stubs } });

    expect(linked.get('a[href="/mocked-route/calendar.event?calendar=42"]').text()).toBe(
      'Peržiūrėti posėdį',
    );
    expect(plain.text()).not.toContain('Peržiūrėti posėdį');
  });

  test('keeps the actions outside the document link', () => {
    const wrapper = mount(DocumentListItem, {
      props: { document: { ...baseDocument, calendar_event_id: 42 } },
      global: { stubs },
    });

    expect(wrapper.findAll('a button, a a')).toHaveLength(0);
  });

  test('names the language and validity only when they are unusual', () => {
    const text = (document: Partial<DocumentDisplayItem>) =>
      mount(DocumentListItem, {
        props: { document: { ...baseDocument, ...document } },
        global: { stubs },
      })
        .get('[data-slot="document-meta"]')
        .text();

    expect(text({ language: 'Lietuvių', is_in_effect: true })).not.toMatch(/LT|Galioja/);
    expect(text({ language: 'Anglų', is_in_effect: false })).toMatch(/EN.*Negalioja/);
  });

  test('renders the link badge only for shortcut documents', () => {
    const shortcut = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          name: 'ataskaita2023.vusa.lt.url',
          link_url: 'https://ataskaita2023.vusa.lt',
        },
      },
      global: { stubs },
    });
    expect(shortcut.text()).toContain('search.document_link_badge');

    const normal = mount(DocumentListItem, {
      props: { document: { ...baseDocument, name: 'protokolas.pdf' } },
      global: { stubs },
    });
    expect(normal.text()).not.toContain('search.document_link_badge');
  });

  test('renders the unresolved-shortcut warning only when link_url is missing', () => {
    const unresolved = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          name: 'ataskaita2023.vusa.lt.url',
          link_url: null,
        },
      },
      global: { stubs },
    });
    expect(unresolved.text()).toContain('search.document_link_unresolved');

    const resolved = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          name: 'ataskaita2023.vusa.lt.url',
          link_url: 'https://ataskaita2023.vusa.lt',
        },
      },
      global: { stubs },
    });
    expect(resolved.text()).not.toContain('search.document_link_unresolved');

    const normal = mount(DocumentListItem, {
      props: { document: { ...baseDocument, name: 'protokolas.pdf' } },
      global: { stubs },
    });
    expect(normal.text()).not.toContain('search.document_link_unresolved');
  });

  test('copying the link writes link_url to the clipboard when resolved', async () => {
    const writeText = vi.fn().mockResolvedValue(undefined);
    stubProperty(navigator, 'clipboard', { writeText });

    const wrapper = mount(DocumentListItem, {
      props: {
        document: {
          ...baseDocument,
          name: 'ataskaita2023.vusa.lt.url',
          link_url: 'https://ataskaita2023.vusa.lt',
        },
      },
      global: { stubs },
    });

    await wrapper.get('button[aria-label="common.copy_link"]').trigger('click');

    expect(writeText).toHaveBeenCalledWith('https://ataskaita2023.vusa.lt');
  });
});
