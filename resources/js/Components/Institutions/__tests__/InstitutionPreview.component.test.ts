import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import { commonStubs } from '@/tests/stubs';

import InstitutionPreview from '../InstitutionPreview.vue';

const related = Array.from({ length: 12 }, (_, i) => ({
  id: `i${i}`,
  name: `Taryba ${i}`,
  kind_label: 'Pavaldi',
}));

vi.mock('@/Composables/usePreviewApi', () => ({
  usePreviewApi: () => ({
    data: ref({
      types: [{ id: 't1', title: 'Taryba' }],
      last_meetings: [
        { id: 'm1', title: 'Posėdis', start_time: null, outcome: null, deleted: true },
      ],
      duties: [
        {
          id: 'd1',
          name: 'Atstovas',
          deleted_at: '2026-01-05T10:00:00+02:00',
          holders: [{ id: 'u1', name: 'Ona', deleted: true }],
        },
      ],
      representatives: [],
      related_institutions: related,
    }),
    isLoading: ref(false),
  }),
}));

describe('InstitutionPreview', () => {
  it('lists only the first relations and leads to the record for the rest', () => {
    const wrapper = mount(InstitutionPreview, {
      props: { institution: { id: 'inst', name_lt: 'VU SA MIF', type_titles: ['Senas tipas'] } },
      global: { stubs: commonStubs },
    });

    expect(wrapper.findAll('[data-slot="preview-chip-list"] > li:not([data-slot]) a')).toHaveLength(
      6,
    );
    expect(wrapper.find('[data-slot="preview-chip-more"]').text()).toBe('+6');
    expect(wrapper.text()).toContain('Taryba');
    expect(wrapper.text()).not.toContain('Senas tipas');
  });

  it('shows the duties of an institution in the trash and links nowhere', () => {
    const wrapper = mount(InstitutionPreview, {
      props: { institution: { id: 'inst', name_lt: 'VU SA MIF' }, trashed: true },
      slots: { actions: '<span />' },
      global: { stubs: commonStubs },
    });

    expect(wrapper.get('[data-slot="trash-preview-duties"]').text()).toContain('Atstovas');
    expect(wrapper.text()).toContain('Ona');
    expect(wrapper.find('a').exists()).toBe(false);
  });
});
