import { mount } from '@vue/test-utils';
import { describe, it, expect, beforeEach, afterEach, vi } from 'vite-plus/test';

import PermalinkField from '@/Components/AdminForms/PermalinkField.vue';
import { commonStubs } from '@/tests/stubs';

describe('PermalinkField.vue', () => {
  let wrapper: ReturnType<typeof mount>;

  const createWrapper = (props = {}) => {
    return mount(PermalinkField, {
      props: {
        permalink: 'test-permalink',
        baseUrl: 'www.vusa.test',
        ...props,
      },
      global: {
        stubs: {
          ...commonStubs,
          IFluentLink24Regular: { template: '<span class="icon-link" />' },
          IFluentCopy24Regular: { template: '<span class="icon-copy" />' },
          IFluentCheckmark24Regular: { template: '<span class="icon-check" />' },
          IFluentOpen24Regular: { template: '<span class="icon-open" />' },
          IFluentInfo16Regular: { template: '<span class="icon-info" />' },
          IFluentWarning24Regular: { template: '<span class="icon-warning" />' },
        },
      },
    });
  };

  beforeEach(() => {
    vi.clearAllMocks();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  it('renders the permalink in the input', () => {
    wrapper = createWrapper();

    expect(wrapper.find('input').element.value).toBe('test-permalink');
  });

  it('disables the input when disabled prop is true', () => {
    wrapper = createWrapper({ disabled: true });

    expect(wrapper.find('input').attributes('disabled')).toBeDefined();
  });

  it('enables the input by default', () => {
    wrapper = createWrapper();

    expect(wrapper.find('input').attributes('disabled')).toBeUndefined();
  });

  it('shows the explanation only when disabled', () => {
    wrapper = createWrapper({ disabled: true, explanation: 'Cannot change' });

    expect(wrapper.text()).toContain('Cannot change');

    wrapper.unmount();
    wrapper = createWrapper({ explanation: 'Cannot change' });

    expect(wrapper.text()).not.toContain('Cannot change');
  });

  it('opens the page only while the address is the saved one', async () => {
    wrapper = createWrapper({ viewUrl: 'https://www.vusa.test/lt/test-permalink' });
    expect(wrapper.find('a[target="_blank"]').exists()).toBe(true);

    await wrapper.setProps({ changed: true });
    expect(wrapper.find('a[target="_blank"]').exists()).toBe(false);
  });

  it('asks about the old address only once it has changed', async () => {
    wrapper = createWrapper({
      keepOldUrl: true,
      keepOldUrlLabel: 'Sena nuoroda nukreips į renginį',
    });
    expect(wrapper.find('[role="alert"]').exists()).toBe(false);

    await wrapper.setProps({ changed: true });
    const checkbox = wrapper.get('[data-testid="keep-old-url"]');
    expect(checkbox.attributes('aria-checked')).toBe('true');
    expect(wrapper.get('[role="alert"]').text()).toBe('Sena nuoroda nukreips į renginį');

    await checkbox.trigger('click');
    expect(wrapper.emitted('update:keepOldUrl')).toEqual([[false]]);
  });

  it('asks nothing where old addresses always stop working', () => {
    wrapper = createWrapper({ changed: true });

    expect(wrapper.find('[role="alert"]').exists()).toBe(false);
  });

  it('emits update:permalink when the input value changes', async () => {
    wrapper = createWrapper();

    await wrapper.find('input').setValue('new-permalink');

    expect(wrapper.emitted('update:permalink')).toHaveLength(1);
    expect(wrapper.emitted('update:permalink')![0]).toEqual(['new-permalink']);
  });
});
