import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import { providePageHeading } from '@/Composables/usePageHeading';
import type { Hero } from '@/Types/contentParts';

import HeroElement from '../HeroElement.vue';

function makeElement(
  overrides: Partial<Hero['options']> = {},
  jsonOverrides: Partial<Hero['json_content']> = {},
): Hero {
  return {
    json_content: {
      title: 'Prisijunk',
      description: 'Aprašymas',
      imageSrc: '/img.jpg',
      imageAlt: 'Alt',
      buttons: [{ text: 'Registruotis', link: '#' }],
      ...jsonOverrides,
    },
    options: { textLeft: true, ...overrides },
  };
}

const stubs = {
  ImageWithDecorations: { template: '<div class="image-with-decorations" />' },
  SmartLink: { template: '<a><slot /></a>' },
};

describe('HeroElement', () => {
  it('defaults to the split variant when options.variant is unset', () => {
    const wrapper = mount(HeroElement, { props: { element: makeElement() }, global: { stubs } });
    expect(wrapper.find('.image-with-decorations').exists()).toBe(true);
    expect(wrapper.find('[role="heading"][aria-level="1"]').exists()).toBe(true);
  });

  it('steps down to level 2 when the page already has its h1', () => {
    const Page = defineComponent({
      setup() {
        providePageHeading();

        return () => h(HeroElement, { element: makeElement() });
      },
    });
    const wrapper = mount(Page, { global: { stubs } });

    expect(wrapper.find('[role="heading"][aria-level="1"]').exists()).toBe(false);
    expect(wrapper.find('[role="heading"][aria-level="2"]').exists()).toBe(true);
  });

  it('centered variant renders no image', () => {
    const wrapper = mount(HeroElement, {
      props: { element: makeElement({ variant: 'centered' }) },
      global: { stubs },
    });
    expect(wrapper.find('.image-with-decorations').exists()).toBe(false);
    expect(wrapper.find('[role="heading"][aria-level="1"]').exists()).toBe(true);
  });

  it('keeps a TipTap paragraph inside the static heading container', () => {
    const wrapper = mount(HeroElement, {
      props: { element: makeElement({}, { title: '<p>Prisijunk</p>' }) },
      global: { stubs },
    });

    expect(wrapper.get('[role="heading"]').find('p').text()).toBe('Prisijunk');
  });

  it('banner variant renders only the first button', () => {
    const wrapper = mount(HeroElement, {
      props: {
        element: makeElement(
          { variant: 'banner' },
          {
            buttons: [
              { text: 'A', link: '#a' },
              { text: 'B', link: '#b' },
            ],
          },
        ),
      },
      global: { stubs },
    });
    expect(wrapper.text()).toContain('A');
    expect(wrapper.text()).not.toContain('B');
  });

  it('panel variant shows the eyebrow and a plain thumbnail image (no decorations)', () => {
    const wrapper = mount(HeroElement, {
      props: {
        element: makeElement({ variant: 'panel' }, { eyebrow: 'VU SA organizuoja' }),
      },
      global: { stubs },
    });
    expect(wrapper.text()).toContain('VU SA organizuoja');
    expect(wrapper.find('.image-with-decorations').exists()).toBe(false);
    expect(wrapper.find('img').exists()).toBe(true);
  });

  it('applies the anchor id from anchorId for ToC scroll targets', () => {
    const wrapper = mount(HeroElement, {
      props: { element: makeElement(), anchorId: 42 },
      global: { stubs },
    });
    expect(wrapper.find('#rc-42').exists()).toBe(true);
  });

  it('renders no editing affordances — that machinery lives entirely in HeroEditableElement.vue', () => {
    const wrapper = mount(HeroElement, { props: { element: makeElement() }, global: { stubs } });
    expect(wrapper.find('[data-rc-interactive]').exists()).toBe(false);
    expect(wrapper.find('[contenteditable]').exists()).toBe(false);
  });
});
