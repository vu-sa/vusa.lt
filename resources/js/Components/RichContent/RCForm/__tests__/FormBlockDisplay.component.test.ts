import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import FormBlockDisplay from '../FormBlockDisplay.vue';

const RegistrationForm = {
  name: 'RegistrationForm',
  props: { form: Object, submitUrl: String, embedded: Boolean },
  emits: ['sent'],
  template: '<form />',
};
const field = { id: 1, label: 'Kas patiko?', type: 'string', is_required: true };

function resolved(status: 'open' | 'closed' | 'unavailable', overrides = {}) {
  return {
    type: 'form' as const,
    status,
    form: {
      open: {
        id: 'f1',
        name: 'Atsiliepimai',
        description: null,
        is_closed: false,
        closed_message: null,
        form_fields: [field],
        ...overrides,
      },
      closed: { name: 'Atsiliepimai', closed_message: null, ...overrides },
      unavailable: null,
    }[status],
  };
}

const render = (props: Record<string, unknown>) =>
  mount(FormBlockDisplay, {
    props: { element: { json_content: {}, options: { formId: 'f1' } }, ...props },
    global: { stubs: { RegistrationForm } },
  });

describe('FormBlockDisplay', () => {
  const route = vi.fn(() => '/registration/f1');
  beforeEach(() => vi.stubGlobal('route', route));

  it('posts to a relative address in the page language, so faculty subdomains stay on their own origin', () => {
    const wrapper = render({ resolved: resolved('open') });

    expect(route).toHaveBeenCalledWith('registrations.store', { form: 'f1', lang: 'lt' }, false);
    expect(wrapper.getComponent(RegistrationForm).props()).toMatchObject({
      submitUrl: '/registration/f1',
      embedded: true,
    });
  });

  it('replaces the form with a confirmation once sent', async () => {
    const wrapper = render({ resolved: resolved('open') });
    wrapper.getComponent(RegistrationForm).vm.$emit('sent');
    await wrapper.vm.$nextTick();

    expect(wrapper.findComponent(RegistrationForm).exists()).toBe(false);
    expect(wrapper.get('[role="status"]').text()).toBe('rich-content.form_sent');
  });

  it('shows the closing message instead of the form', () => {
    const wrapper = render({ resolved: resolved('closed', { closed_message: 'Iki kitų metų' }) });

    expect(wrapper.text()).toContain('Iki kitų metų');
    expect(wrapper.findComponent(RegistrationForm).exists()).toBe(false);
  });

  it('shows the form title only when the block asks for it, before and after sending', async () => {
    const plain = render({ resolved: resolved('open') });
    plain.getComponent(RegistrationForm).vm.$emit('sent');
    await plain.vm.$nextTick();
    expect(plain.find('h2, h3').exists()).toBe(false);

    const titled = render({
      resolved: resolved('open'),
      element: { json_content: {}, options: { formId: 'f1', showTitle: true } },
    });
    expect(titled.get('h2').text()).toBe('Atsiliepimai');
  });

  it('tells only the editor about an unavailable form', () => {
    expect(render({ resolved: resolved('unavailable') }).text()).toBe('');
    expect(render({ resolved: resolved('unavailable'), editable: true }).text()).toBe(
      'rich-content.form_unavailable',
    );
  });
});
