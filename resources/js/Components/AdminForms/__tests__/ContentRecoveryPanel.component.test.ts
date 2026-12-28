import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import { commonStubs } from '@/tests/stubs';

import ContentRecoveryPanel from '../ContentRecoveryPanel.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

function mountPanel(state: Record<string, unknown> = {}) {
  const editor = {
    status: ref('idle'),
    saving: ref(false),
    saveError: ref(''),
    recordConflict: ref(false),
    restored: ref(null),
    copies: ref([]),
    savedRecord: ref({ id: 1, title: 'Išsaugota', content: { parts: [] } }),
    restore: vi.fn(),
    discard: vi.fn(),
    loadCurrent: vi.fn(),
    ...Object.fromEntries(Object.entries(state).map(([key, value]) => [key, ref(value)])),
  };
  const ConfirmDialog = {
    name: 'ConfirmDialog',
    props: ['open'],
    emits: ['confirm'],
    template: '<div />',
  };
  const wrapper = mount(ContentRecoveryPanel, {
    props: { editor: editor as never },
    global: { stubs: { ...commonStubs, ConfirmDialog } },
  });

  return {
    wrapper,
    editor,
    notice: () => wrapper.find('[data-testid="content-recovery"]'),
    dialog: () => wrapper.getComponent(ConfirmDialog),
  };
}

const mine = {
  source: 'local',
  updated_at: '2026-12-24T12:16:00Z',
  snapshot: { id: 1, title: 'Mano', content: { parts: [] } },
};

describe('ContentRecoveryPanel', () => {
  it('says nothing while all is well', () => {
    expect(mountPanel({ status: 'synced' }).notice().exists()).toBe(false);
  });

  it('names what the restored changes touch and discards them only after confirming', async () => {
    const { wrapper, editor, notice, dialog } = mountPanel({
      restored: {
        updated_at: mine.updated_at,
        fields: ['title', 'content', 'show_title', 'layout'],
      },
    });

    expect(notice().text()).toContain('Pavadinimas, turinys, rodymo nustatymai');
    await wrapper.get('[data-testid="content-recovery-discard"]').trigger('click');
    expect(editor.discard).not.toHaveBeenCalled();
    expect(dialog().props('open')).toBe(true);
    dialog().vm.$emit('confirm');
    expect(editor.discard).toHaveBeenCalledOnce();
  });

  it('offers the saved version beside a copy, and leaving the copy needs confirming', async () => {
    const { editor, notice, dialog } = mountPanel({
      copies: [mine, { source: 'saved', updated_at: '', snapshot: {} }],
    });
    const [keepMine, keepSaved] = notice().findAll('li button');

    await keepMine!.trigger('click');
    expect(editor.restore).toHaveBeenCalledExactlyOnceWith(0);
    await keepSaved!.trigger('click');
    expect(editor.restore).toHaveBeenCalledOnce();
    expect(dialog().props('open')).toBe(true);
  });

  it('puts a failed save first, with a way to compare versions', async () => {
    const { editor, notice } = mountPanel({
      saveError: 'Kažkas išsaugojo naujesnę versiją.',
      recordConflict: true,
      restored: { updated_at: '', fields: [] },
    });

    expect(notice().attributes('role')).toBe('alert');
    await notice().get('button').trigger('click');
    expect(editor.loadCurrent).toHaveBeenCalledOnce();
  });

  it('leaves rejected fields to the list the page already shows', async () => {
    const { wrapper, notice } = mountPanel({ saveError: 'Patikrink pažymėtus laukus.' });

    await wrapper.setProps({ fieldErrorsListed: true });

    expect(notice().exists()).toBe(false);
  });
});
