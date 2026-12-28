import { flushPromises, mount, type VueWrapper } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import type { ComponentPublicInstance } from 'vue';

import LinkField from '@/Components/AdminForms/LinkField.vue';

const target = {
  kind: 'record',
  type: 'pages',
  title: 'Stipendijos',
  host: null,
  state: 'published',
};

const describeUrl = vi.fn(async (_url: string): Promise<{ ok: boolean; data: unknown }> => ({
  ok: true,
  data: target,
}));
const resolveUrl = vi.fn(async (_body: unknown): Promise<{ ok: boolean; data: unknown }> => ({
  ok: true,
  data: { url: '/lt/parama' },
}));

vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn((url: string, { body }: { body: { url: string } }) =>
    url.includes('describeUrl') ? describeUrl(body.url) : resolveUrl(body),
  ),
}));

const stubs = {
  MultiCollectionSelectDialog: {
    props: ['localHits'],
    emits: ['confirm'],
    template:
      '<div data-testid="picker"><slot name="trigger" /><button type="button" data-testid="confirm-hit" @click="$emit(\'confirm\', [{ collection: \'pages\', recordId: \'42\', title: \'Parama\' }])" /></div>',
  },
};

function mountField(modelValue: string) {
  const wrapper = mount(LinkField, {
    props: {
      modelValue,
      topicOptions: [{ id: 5, name: 'Renginiai', alias: 'renginiai' }],
      'onUpdate:modelValue': (value: string | null) =>
        wrapper.setProps({ modelValue: value ?? '' }),
    },
    global: { stubs },
  });

  return wrapper;
}

describe('LinkField.vue', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.clearAllMocks();
  });
  afterEach(() => vi.useRealTimers());

  it('names what a saved address opens, and keeps the pickers behind "change"', async () => {
    const wrapper = mountField('/lt/stipendijos');
    await flushPromises();

    expect(wrapper.get('[data-testid="link-target"]').text()).toContain('Stipendijos');
    expect(wrapper.find('[data-testid="link-pickers"]').exists()).toBe(false);

    await wrapper.get('[data-testid="link-change"]').trigger('click');
    expect(wrapper.find('[data-testid="link-pickers"]').exists()).toBe(true);
    wrapper.unmount();
  });

  it('offers the pickers for a blank address without asking the server', async () => {
    const wrapper = mountField('');
    await flushPromises();

    expect(wrapper.find('[data-testid="link-pickers"]').exists()).toBe(true);
    expect(describeUrl).not.toHaveBeenCalled();
    wrapper.unmount();
  });

  it('fills the address from a picked record and from a topic', async () => {
    const wrapper = mountField('');
    await wrapper.get('[data-testid="confirm-hit"]').trigger('click');
    await flushPromises();
    expect(resolveUrl).toHaveBeenLastCalledWith({ collection: 'pages', id: '42' });
    expect(wrapper.get('input').element.value).toBe('/lt/parama');

    await wrapper.setProps({ modelValue: '' });
    const picker = wrapper.getComponent('[data-testid="picker"]') as VueWrapper<
      ComponentPublicInstance<{ localHits: unknown[] }>
    >;
    picker.vm.$emit('confirm', picker.props('localHits'));
    await flushPromises();
    expect(resolveUrl).toHaveBeenLastCalledWith({ collection: 'topics', id: '5' });
    wrapper.unmount();
  });

  it('never shows the answer about an older address', async () => {
    let answerFirst: (value: { ok: boolean; data: unknown }) => void = () => {};
    describeUrl.mockImplementationOnce(
      () =>
        new Promise((resolve) => {
          answerFirst = resolve;
        }),
    );
    describeUrl.mockResolvedValueOnce({ ok: true, data: { ...target, title: 'Naujas' } });

    const wrapper = mountField('/lt/senas');
    await wrapper.get('input').setValue('/lt/naujas');
    await vi.advanceTimersByTimeAsync(500);
    await flushPromises();
    answerFirst({ ok: true, data: { ...target, title: 'Senas' } });
    await flushPromises();

    expect(wrapper.get('[data-testid="link-target"]').text()).toContain('Naujas');
    wrapper.unmount();
  });

  it('reports the title of a newly linked record, not of the one it opened with', async () => {
    const wrapper = mountField('/lt/stipendijos');
    await flushPromises();
    expect(wrapper.emitted('linked')).toBeUndefined();

    await wrapper.get('input').setValue('/lt/parama');
    await vi.advanceTimersByTimeAsync(500);
    await flushPromises();
    expect(wrapper.emitted('linked')).toEqual([['Stipendijos']]);
    wrapper.unmount();
  });

  it('keeps typed text when a record picked earlier answers late', async () => {
    let answerPick: (value: { ok: boolean; data: unknown }) => void = () => {};
    resolveUrl.mockImplementationOnce(
      () =>
        new Promise((resolve) => {
          answerPick = resolve;
        }),
    );

    const wrapper = mountField('');
    await wrapper.get('[data-testid="confirm-hit"]').trigger('click');
    await wrapper.get('input').setValue('https://vu.lt');
    answerPick({ ok: true, data: { url: '/lt/parama' } });
    await flushPromises();

    expect(wrapper.get('input').element.value).toBe('https://vu.lt');
    wrapper.unmount();
  });

  it('warns about a record visitors cannot open, and still offers the pickers when the lookup fails', async () => {
    describeUrl.mockResolvedValueOnce({
      ok: true,
      data: { ...target, title: null, state: 'unpublished' },
    });
    const hidden = mountField('/lt/juodrastis');
    await flushPromises();
    expect(hidden.get('[data-testid="link-target"]').text()).toContain(
      'navigation.form.link_unpublished',
    );
    hidden.unmount();

    describeUrl.mockResolvedValueOnce({ ok: false, data: null });
    const failed = mountField('/lt/klaida');
    await flushPromises();
    expect(failed.find('[data-testid="link-pickers"]').exists()).toBe(true);
    failed.unmount();
  });
});
