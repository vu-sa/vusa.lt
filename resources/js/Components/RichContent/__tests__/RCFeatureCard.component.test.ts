import { describe, expect, it } from 'vite-plus/test';
import { mount } from '@vue/test-utils';

import RCFeatureCard from '../RCFeatureCard.vue';

describe('RCFeatureCard', () => {
  it('renders the fallback cover box when there is no image (default)', () => {
    const wrapper = mount(RCFeatureCard, { props: { title: 'Kortelė' } });
    expect(wrapper.find('.aspect-\\[16\\/9\\]').exists()).toBe(true);
  });

  it('omits the cover box entirely when showCoverFallback is false and there is no image', () => {
    const wrapper = mount(RCFeatureCard, { props: { title: 'Kortelė', showCoverFallback: false } });
    expect(wrapper.find('.aspect-\\[16\\/9\\]').exists()).toBe(false);
    expect(wrapper.text()).toContain('Kortelė');
  });

  it('still renders the cover box when an image is set, even with showCoverFallback false', () => {
    const wrapper = mount(RCFeatureCard, {
      props: { title: 'Kortelė', coverImage: '/a.jpg', showCoverFallback: false },
    });
    expect(wrapper.find('img[src="/a.jpg"]').exists()).toBe(true);
  });
});

it('keeps the card title without binding an unsupported destination', () => {
  const wrapper = mount(RCFeatureCard, {
    props: { title: 'Kortelė', href: 'javascript:void(0)' },
  });

  expect(wrapper.text()).toContain('Kortelė');
  expect(wrapper.find('a').exists()).toBe(false);
});
