import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vitest';
import { nextTick } from 'vue';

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

describe('SearchSplitView keyboard selection', () => {
  it('toggles a highlighted hit from the page but leaves focused controls alone', async () => {
    const wrapper = mount(SearchSplitView, {
      attachTo: document.body,
      props: { hits: [hit], selectedHit: hit, selectable: true },
      global: { stubs: { SearchResultList: true, SearchDetailPane: true } },
    });
    await nextTick();

    document.body.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
    expect(wrapper.emitted('toggleSelect')).toHaveLength(1);

    const confirm = document.createElement('button');
    document.body.appendChild(confirm);
    confirm.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
    expect(wrapper.emitted('toggleSelect')).toHaveLength(1);

    wrapper.unmount();
  });
});

describe('SearchSplitView with room for one pane', () => {
  const mountWithRows = () => mount(SearchSplitView, {
    attachTo: document.body,
    props: { hits: [hit], selectedHit: hit, selectable: true },
    global: { stubs: { SearchDetailPane: true } },
  });
  const listIsHidden = (wrapper: ReturnType<typeof mountWithRows>) =>
    wrapper.find('[data-hit-id]').element.closest('.hidden') !== null;

  it('moves focus to the back button and returns it to the row that was opened', async () => {
    const wrapper = mountWithRows();
    const row = wrapper.find('[data-hit-id="resources-1"]');

    await row.trigger('click');
    await nextTick();
    const back = wrapper.find('[data-testid="search-split-back"]');
    expect(listIsHidden(wrapper)).toBe(true);
    expect(document.activeElement).toBe(back.element);

    await back.trigger('click');
    await nextTick();
    expect(listIsHidden(wrapper)).toBe(false);
    expect(document.activeElement).toBe(row.element);
    wrapper.unmount();
  });

  it.each([
    ['a new search starts', { isLoading: true }],
    ['the selection is cleared', { selectedHit: null }],
  ])('returns to the list when %s', async (_, props) => {
    const wrapper = mountWithRows();
    await wrapper.find('[data-hit-id="resources-1"]').trigger('click');
    expect(listIsHidden(wrapper)).toBe(true);

    await wrapper.setProps(props);
    expect(listIsHidden(wrapper)).toBe(false);
    wrapper.unmount();
  });
});
