import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import { commonStubs } from '@/tests/stubs';

import ArchivedInstitutionBadge from '../ArchivedInstitutionBadge.vue';

describe('ArchivedInstitutionBadge', () => {
  it.each([false, 0])('labels an archived institution (%s)', (active) => {
    const wrapper = mount(ArchivedInstitutionBadge, { props: { active }, global: { stubs: commonStubs } });
    expect(wrapper.text()).toContain('common.archive.status');
    expect(wrapper.find('[data-status-role="neutral"]').exists()).toBe(true);
  });

  it.each([true, 1, undefined])('does not label live or unspecified institutions (%s)', (active) => {
    const wrapper = mount(ArchivedInstitutionBadge, { props: { active }, global: { stubs: commonStubs } });
    expect(wrapper.text()).toBe('');
  });
});
