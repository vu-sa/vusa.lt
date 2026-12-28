import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import UserSearchField from '@/Components/Pickers/UserSearchField.vue';

const data = ref<unknown[] | null>(null);
const response = ref<{ success: true; data: unknown[]; meta: { former_count: number } } | null>(
  null,
);
const execute = vi.fn();
const urls: string[] = [];

vi.mock('@/Composables/useApi', () => ({
  useApi: (url: { value: string }) => {
    urls.push(String(url.value));

    return {
      data,
      response,
      isFetching: ref(false),
      execute: () => {
        urls.push(url.value);
        execute();
      },
    };
  },
}));

const hits = [
  { id: 'u1', name: 'Jonas Jonaitis', email: 'jonas@stud.vu.lt', tenants: ['MIF'] },
  { id: 'u2', name: 'Ona Onaitė', email: 'ona@stud.vu.lt', tenants: [] },
];

const mountField = (props: Record<string, unknown> = {}) =>
  mount(UserSearchField, {
    props: { modelValue: null, label: 'Narys', purpose: 'duty-member', ...props },
    global: { stubs: { UserAvatar: { template: '<span class="avatar" />' } } },
  });

describe('UserSearchField.vue', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    data.value = null;
    response.value = null;
    execute.mockClear();
    urls.length = 0;
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('does not search for fewer than two characters', async () => {
    const wrapper = mountField();

    await wrapper.find('input').setValue('j');
    await vi.advanceTimersByTimeAsync(400);

    expect(execute).not.toHaveBeenCalled();
    expect(wrapper.find('[role="listbox"]').exists()).toBe(false);
  });

  it('searches for duty members', async () => {
    const wrapper = mountField();

    await wrapper.find('input').setValue('jon');
    await vi.advanceTimersByTimeAsync(400);

    expect(execute).toHaveBeenCalledTimes(1);
    const url = urls.at(-1) ?? '';
    expect(url).toContain('search=jon');
    expect(url).toContain('purpose=duty-member');
  });

  it('selects the arrowed-to result with Enter and never submits the surrounding form', async () => {
    const onSubmit = vi.fn();
    const wrapper = mount(
      {
        components: { UserSearchField },
        setup: () => ({ onSubmit }),
        template:
          '<form @submit.prevent="onSubmit"><UserSearchField :model-value="null" label="Narys" purpose="duty-member" @update:model-value="$emit(\'picked\', $event)" /></form>',
      },
      { global: { stubs: { UserAvatar: true } }, attachTo: document.body },
    );

    await wrapper.find('input').setValue('jo');
    await vi.advanceTimersByTimeAsync(400);
    data.value = hits;
    await wrapper.vm.$nextTick();

    const input = wrapper.find('input');
    await input.trigger('keydown', { key: 'ArrowDown' });
    await input.trigger('keydown', { key: 'Enter' });

    expect(onSubmit).not.toHaveBeenCalled();
    expect(wrapper.emitted('picked')?.[0]).toEqual([hits[0]]);
    wrapper.unmount();
  });

  it('does not submit the form when Enter is pressed with nothing highlighted', async () => {
    const onSubmit = vi.fn();
    const wrapper = mount(
      {
        components: { UserSearchField },
        setup: () => ({ onSubmit }),
        template:
          '<form @submit.prevent="onSubmit"><UserSearchField :model-value="null" label="Narys" purpose="duty-member" /></form>',
      },
      { global: { stubs: { UserAvatar: true } }, attachTo: document.body },
    );

    await wrapper.find('input').trigger('keydown', { key: 'Enter' });

    expect(onSubmit).not.toHaveBeenCalled();
    wrapper.unmount();
  });

  it('offers a member who already holds the duty but does not let them be picked', async () => {
    const wrapper = mountField({ takenIds: ['u1'] });

    await wrapper.find('input').setValue('jo');
    await vi.advanceTimersByTimeAsync(400);
    data.value = hits;
    await wrapper.vm.$nextTick();

    const options = wrapper.findAll('[role="option"]');
    expect(options[0]!.attributes('aria-disabled')).toBe('true');
    expect(options[0]!.text()).toContain('Jau eina šias pareigas');

    await options[0]!.trigger('click');
    expect(wrapper.emitted('update:modelValue')).toBeUndefined();

    await options[1]!.trigger('click');
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([hits[1]]);
  });

  it('shows the chosen member with a way to change them', async () => {
    const wrapper = mountField({ modelValue: hits[0] });

    expect(wrapper.find('[data-testid="member-search-selected"]').text()).toContain(
      'Jonas Jonaitis',
    );

    await wrapper.find('[data-testid="member-search-selected"] button').trigger('click');
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([null]);
  });

  it('renders the validation error under the field', () => {
    const wrapper = mountField({ error: 'Šis narys jau eina šias pareigas.' });

    expect(wrapper.text()).toContain('Šis narys jau eina šias pareigas.');
  });

  it('dates a former member in the results', async () => {
    data.value = [{ id: 'u3', name: 'Petras Petraitis', is_former: true, last_term_year: 2020 }];
    const wrapper = mountField();

    await wrapper.find('input').setValue('pet');
    await vi.advanceTimersByTimeAsync(400);

    expect(wrapper.find('[role="listbox"]').text()).toContain('Buvęs narys · 2020');
  });

  it('offers former members above creating a new one, and searches for them once asked', async () => {
    data.value = [];
    response.value = { success: true, data: [], meta: { former_count: 3 } };
    const wrapper = mountField({ allowCreate: true });

    await wrapper.find('input').setValue('pet');
    await vi.advanceTimersByTimeAsync(400);

    expect(urls.at(-1)).not.toContain('include_former');
    const options = wrapper.findAll('[role="option"]');
    expect(options[0]!.text()).toBe('users.former.show');
    expect(options[1]!.attributes('data-testid')).toBe('member-search-create-option');

    await options[0]!.trigger('click');

    expect(urls.at(-1)).toContain('include_former=1');
    expect(wrapper.findAll('[role="option"]')).toHaveLength(1);
  });

  it('creates a person who is not in the system yet, without an email', async () => {
    data.value = [];
    const wrapper = mountField({ allowCreate: true });

    await wrapper.find('input').setValue('Petras Petraitis');
    await vi.advanceTimersByTimeAsync(400);
    await wrapper.find('[data-testid="member-search-create-option"]').trigger('click');

    const nameInput = wrapper.find('[data-testid="member-search-create"] input');
    expect((nameInput.element as HTMLInputElement).value).toBe('Petras Petraitis');

    await wrapper
      .findAll('[data-testid="member-search-create"] button')
      .find((b) => b.text().includes('Naudoti šį narį'))!
      .trigger('click');

    expect(wrapper.emitted('update:modelValue')!.at(-1)![0]).toEqual({
      id: '',
      name: 'Petras Petraitis',
      email: undefined,
      isNew: true,
    });
  });

  it('does not offer creating anyone without the right to', async () => {
    data.value = [];
    const wrapper = mountField();

    await wrapper.find('input').setValue('Petras');
    await vi.advanceTimersByTimeAsync(400);

    expect(wrapper.find('[data-testid="member-search-create-option"]').exists()).toBe(false);
  });
});
