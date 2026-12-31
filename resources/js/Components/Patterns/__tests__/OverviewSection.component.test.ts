import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import OverviewSection from '@/Components/Patterns/OverviewSection.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const headerOf = (props: Record<string, unknown>) =>
  mount(OverviewSection, {
    props: { title: 'Mano rezervacijos', variant: 'home', ...props },
    slots: { default: '<ul class="border-y" />' },
  }).get('header');

describe('OverviewSection', () => {
  it('rules the heading off from its content by default', () => {
    expect(headerOf({}).classes()).toContain('border-b');
  });

  it('drops the rule when the content draws its own, so no line doubles', () => {
    expect(headerOf({ contentRuled: true }).classes()).not.toContain('border-b');
  });

  it('shows a count beside the title, including zero', () => {
    expect(headerOf({ count: 0 }).get('[data-slot="overview-section-count"]').text()).toBe('0');
    expect(headerOf({}).find('[data-slot="overview-section-count"]').exists()).toBe(false);
  });

  it('gives default overview counts the translucent tag surface so they backdrop-blur', () => {
    const count = headerOf({ variant: 'default', count: 3 }).get(
      '[data-slot="overview-section-count"]',
    );
    expect(count.classes()).toContain('u-tag');
    expect(count.classes()).not.toContain('bg-foreground/[0.07]');
  });
});
