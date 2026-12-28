import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vite-plus/test';

import DutyLineageTimeline from '@/Components/Duties/DutyLineageTimeline.vue';
import { ConfirmDialog } from '@/Components/Patterns';

import InstitutionSuccessionTimeline from '../InstitutionSuccessionTimeline.vue';

let wrapper: ReturnType<typeof mount>;

const linkedInstitution = {
  id: 'institution-8',
  link_id: 1,
  name: 'Chemijos SPK',
  is_active: false,
};
const linkedDuty = {
  id: 'duty-8',
  link_id: 2,
  name: 'Chemijos atstovas',
  is_active: false,
  institution_name: null,
};

const timelines = [
  [
    'institution',
    'succession-unlink',
    linkedInstitution,
    () =>
      mount(InstitutionSuccessionTimeline, {
        props: {
          events: [{ kind: 'took_over', date: '2024-11-05', institutions: [linkedInstitution] }],
          canManage: true,
        },
        global: { stubs: { ConfirmDialog: true } },
      }),
  ],
  [
    'duty',
    'lineage-unlink',
    linkedDuty,
    () =>
      mount(DutyLineageTimeline, {
        props: {
          events: [{ kind: 'took_over', date: '2024-11-05', duties: [linkedDuty] }],
          canManage: true,
        },
        global: { stubs: { ConfirmDialog: true } },
      }),
  ],
] as const;

describe.each(timelines)('unlinking a previous %s', (_name, button, linked, mountTimeline) => {
  afterEach(() => wrapper.unmount());

  it('asks first and unlinks only once confirmed', async () => {
    wrapper = mountTimeline() as unknown as typeof wrapper;
    const dialog = wrapper.getComponent(ConfirmDialog);

    await wrapper.get(`[data-testid="${button}"]`).trigger('click');
    expect(dialog.props('open')).toBe(true);
    expect(wrapper.emitted('unlink')).toBeUndefined();

    dialog.vm.$emit('confirm');
    await wrapper.vm.$nextTick();
    expect(wrapper.emitted('unlink')).toEqual([[linked]]);
    expect(dialog.props('open')).toBe(false);
  });

  it('keeps the link when cancelled', async () => {
    wrapper = mountTimeline() as unknown as typeof wrapper;
    const dialog = wrapper.getComponent(ConfirmDialog);

    await wrapper.get(`[data-testid="${button}"]`).trigger('click');
    dialog.vm.$emit('update:open', false);
    await wrapper.vm.$nextTick();

    expect(dialog.props('open')).toBe(false);
    expect(wrapper.emitted('unlink')).toBeUndefined();
  });
});
