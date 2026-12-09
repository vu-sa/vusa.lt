import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';

import OverviewChapterNav from '../OverviewChapterNav.vue';

const chapters = [
  { id: 'aprepties', label: 'Aprėptis' },
  { id: 'posedziai', label: 'Posėdžiai' },
];

function addChapterTargets(): void {
  for (const chapter of chapters) {
    const element = document.createElement('div');
    element.id = chapter.id;
    document.body.appendChild(element);
  }
}

afterEach(() => {
  document.body.innerHTML = '';
  vi.restoreAllMocks();
});

describe('OverviewChapterNav', () => {
  it('marks the first chapter until the reader scrolls and moves the mark to a chosen chapter', async () => {
    addChapterTargets();
    const replaceState = vi.spyOn(history, 'replaceState');
    const wrapper = mount(OverviewChapterNav, { props: { chapters, label: 'Skyriai' }, attachTo: document.body });

    expect(wrapper.get('[data-chapter-link="aprepties"]').attributes('aria-current')).toBe('location');

    await wrapper.get('[data-chapter-link="posedziai"]').trigger('click');

    expect(replaceState).toHaveBeenCalledWith(history.state, '', '#posedziai');
    expect(wrapper.get('[data-chapter-link="posedziai"]').attributes('aria-current')).toBe('location');
    expect(wrapper.get('[data-chapter-link="aprepties"]').attributes('aria-current')).toBeUndefined();
    wrapper.unmount();
  });

  it('offers the same chapters in the phone select', () => {
    const wrapper = mount(OverviewChapterNav, { props: { chapters, label: 'Skyriai' } });

    expect(wrapper.findAll('select option').map(option => option.text())).toEqual(['Aprėptis', 'Posėdžiai']);
  });

  it('tells the end slot the band is not stuck before any scroll', () => {
    const wrapper = mount(OverviewChapterNav, {
      props: { chapters, label: 'Skyriai' },
      slots: { end: '<template #end="{ stuck }"><span data-testid="stuck">{{ stuck }}</span></template>' },
    });

    expect(wrapper.get('[data-testid="stuck"]').text()).toBe('false');
  });
});
