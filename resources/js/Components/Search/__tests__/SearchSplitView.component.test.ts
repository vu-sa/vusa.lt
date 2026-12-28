import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';

import PreviewLink from '@/Components/Patterns/PreviewLink.vue';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';

import SearchSplitView from '../SearchSplitView.vue';

const hit = {
  id: 'resources-1',
  recordId: '1',
  collection: 'resources',
  title: 'Kamera',
  raw: {},
} as NormalizedSearchHit;

afterEach(() => {
  document.body.innerHTML = '';
});

const secondHit = { ...hit, id: 'resources-2', recordId: '2', title: 'Trikojis' };

function mountWithRows() {
  return mount(SearchSplitView, {
    attachTo: document.body,
    props: { hits: [hit, secondHit], selectedHit: hit, selectable: true },
    slots: {
      toolbar: '<input aria-label="Filtras">',
      detail: () =>
        h(PreviewLink, { action: true, href: '/mano/resources/1' }, () => 'Atidaryti išteklių'),
    },
  });
}

function arrowDown(target: EventTarget): boolean {
  const event = new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true, cancelable: true });
  target.dispatchEvent(event);
  return event.defaultPrevented;
}

describe('SearchSplitView keyboard selection', () => {
  it('handles arrows from result rows and ignores inputs and events outside the picker', async () => {
    const wrapper = mountWithRows();

    expect(arrowDown(document.body)).toBe(false);
    expect(arrowDown(wrapper.get('input').element)).toBe(false);
    expect(wrapper.emitted('update:selectedHit')).toBeUndefined();

    const row = wrapper.get('[data-hit-id="resources-1"]');
    await row.trigger('click');
    expect(arrowDown(row.element)).toBe(true);
    expect(wrapper.emitted('update:selectedHit')?.at(-1)).toEqual([secondHit]);
    expect(wrapper.emitted('toggleSelect')).toEqual([[hit]]);
    wrapper.unmount();
  });
});

describe('SearchSplitView with room for one pane', () => {
  const listIsHidden = (wrapper: ReturnType<typeof mountWithRows>) =>
    wrapper.find('[data-hit-id]').element.closest('.hidden') !== null;

  it('keeps the list open on selection and opens details through the separate button', async () => {
    const wrapper = mountWithRows();
    await wrapper.get('[data-hit-id="resources-1"]').trigger('click');
    expect(listIsHidden(wrapper)).toBe(false);
    expect(wrapper.emitted('toggleSelect')).toEqual([[hit]]);

    await wrapper.get('[data-preview-hit="resources-1"]').trigger('click');
    expect(listIsHidden(wrapper)).toBe(true);
    expect(wrapper.emitted('toggleSelect')).toEqual([[hit]]);
    expect(wrapper.get('a').attributes()).toMatchObject({
      href: '/mano/resources/1',
      target: '_blank',
      rel: 'noopener noreferrer',
    });

    await wrapper.get('[data-testid="search-split-back"]').trigger('click');
    expect(listIsHidden(wrapper)).toBe(false);
    wrapper.unmount();
  });

  it.each([
    ['a new search starts', { isLoading: true }],
    ['the selection is cleared', { selectedHit: null }],
  ])('returns to the list when %s', async (_, props) => {
    const wrapper = mountWithRows();
    await wrapper.get('[data-preview-hit="resources-1"]').trigger('click');
    expect(listIsHidden(wrapper)).toBe(true);

    await wrapper.setProps(props);
    expect(listIsHidden(wrapper)).toBe(false);
    wrapper.unmount();
  });
});
