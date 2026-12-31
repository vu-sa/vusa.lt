import { mount } from '@vue/test-utils';
import { trans as $t } from 'laravel-vue-i18n';
import { describe, expect, it } from 'vite-plus/test';

import InstitutionName from '../InstitutionName.vue';

describe('InstitutionName', () => {
  it('shows only the active institution name', () => {
    const wrapper = mount(InstitutionName, { props: { name: 'Senatas' } });

    expect(wrapper.text()).toBe('Senatas');
    expect(wrapper.find('svg').exists()).toBe(false);
  });

  it('omits the name and archive affordance when no name is available', () => {
    const wrapper = mount(InstitutionName, {
      props: { name: null, archived: true, href: '/mano/institutions/missing' },
    });

    expect(wrapper.find('[data-slot="institution-name"]').exists()).toBe(false);
  });

  it('puts the archive icon first and provides the label inside a picker', () => {
    const wrapper = mount(InstitutionName, {
      props: { name: 'Sena komisija', archived: true, nativeTitle: true, class: 'font-semibold' },
      attrs: { 'data-test-name': 'archive' },
    });

    const mark = wrapper.get('[data-slot="institution-inactive-mark"]');
    const name = wrapper.get('[data-slot="institution-name-text"]');
    expect(
      mark.element.compareDocumentPosition(name.element) & Node.DOCUMENT_POSITION_FOLLOWING,
    ).toBeTruthy();
    expect(name.classes()).toContain('text-muted-foreground');
    expect(wrapper.get('.sr-only').text()).toContain($t('institutions.archived_institution'));
    const visibleName = wrapper.get('[data-slot="institution-name"]');
    expect(visibleName.attributes('title')).toBe($t('institutions.archived_institution'));
    expect(visibleName.classes()).toContain('font-semibold');
    expect(visibleName.attributes('data-test-name')).toBe('archive');
  });

  it('gives linked institution names a soft underline on the name text only', () => {
    const linked = mount(InstitutionName, {
      props: { name: 'Senatas', href: '/mano/institutions/1' },
    });
    const plain = mount(InstitutionName, { props: { name: 'Senatas' } });

    expect(linked.get('[data-slot="institution-name"]').classes()).toContain('group');
    expect(linked.get('[data-slot="institution-name-text"]').classes()).toContain('u-link');
    expect(plain.get('[data-slot="institution-name-text"]').classes()).not.toContain('u-link');
  });
});
