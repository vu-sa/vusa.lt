import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed } from 'vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
const apiRequest = vi.hoisted(() => vi.fn());
vi.mock('@/Composables/apiRequest', () => ({ apiRequest }));

import { createMockPage } from '@/tests/helpers/createMockPage';

import { CONTENT_TENANT_ID, type FormBlockAccess } from '../formBlockAccess';
import FormBlockFields from '../FormBlockFields.vue';

const row = (id: string, can = { update: true, embed: true }) => ({
  id,
  name: { lt: `Forma ${id}`, en: '' },
  tenant: { shortname: 'VU SA' },
  registrations_count: 3,
  can,
});

async function render(access: FormBlockAccess, formId: string | null = null, items = [row('a')]) {
  vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' }, formBlock: access }));
  apiRequest.mockResolvedValue({ ok: true, data: { items } });
  const wrapper = mount(FormBlockFields, {
    props: { formId },
    global: {
      provide: { [CONTENT_TENANT_ID as symbol]: computed(() => 7) },
      stubs: {
        SingleSelect: {
          name: 'SingleSelect',
          props: ['options', 'modelValue'],
          template: '<div data-testid="picker" />',
        },
      },
    },
  });
  await flushPromises();

  return wrapper;
}

describe('FormBlockFields', () => {
  beforeEach(() => {
    apiRequest.mockReset();
    vi.stubGlobal('route', (name: string) => name);
  });

  it('offers only the ways the person has rights to', async () => {
    const both = await render({ canPick: true, canCreate: true });
    expect(both.find('[data-testid="form-block-mode-pick"]').exists()).toBe(true);

    const reader = await render({ canPick: true, canCreate: false });
    expect(reader.find('[data-testid="form-block-mode-create"]').exists()).toBe(false);
    expect(reader.find('[data-testid="picker"]').exists()).toBe(true);
  });

  it('hides creating when the page belongs to a tenant they may not create forms for', async () => {
    const wrapper = await render({ canPick: true, canCreate: true, createTenantIds: [8] });

    expect(wrapper.find('[data-testid="form-block-mode-create"]').exists()).toBe(false);
  });

  it('neither asks for forms nor links to one without form access', async () => {
    const wrapper = await render({ canPick: false, canCreate: false }, 'a');

    expect(apiRequest).not.toHaveBeenCalled();
    expect(wrapper.find('[data-testid="form-block-no-access"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="form-block-answers"]').exists()).toBe(false);
  });

  it('leaves out forms that cannot be embedded', async () => {
    const wrapper = await render({ canPick: true, canCreate: false }, null, [
      row('a'),
      row('b', { update: true, embed: false }),
    ]);

    expect(wrapper.getComponent({ name: 'SingleSelect' }).props('options')).toHaveLength(1);
  });

  it('offers the title once a form is chosen', async () => {
    expect(
      (await render({ canPick: true, canCreate: false }))
        .find('[data-testid="form-block-show-title"]')
        .exists(),
    ).toBe(false);

    const wrapper = await render({ canPick: true, canCreate: false }, 'a');
    await wrapper.get('[data-testid="form-block-show-title"]').trigger('click');
    expect(wrapper.emitted('update:showTitle')).toEqual([[true]]);
  });

  it('creates a one-question form for the page tenant and selects it', async () => {
    const wrapper = await render({ canPick: true, canCreate: true });
    await wrapper.get('input[type="text"], input:not([type])').setValue('Kas patiko?');
    apiRequest.mockResolvedValueOnce({ ok: true, data: row('new') });
    await wrapper.get('[data-testid="form-block-create"]').trigger('click');
    await flushPromises();

    expect(apiRequest).toHaveBeenLastCalledWith(
      'api.v1.admin.forms.store',
      expect.objectContaining({
        method: 'POST',
        body: expect.objectContaining({
          tenant_id: 7,
          is_anonymous: true,
          form_fields: [expect.objectContaining({ subtype: 'textarea', is_required: true })],
        }),
      }),
    );
    expect(wrapper.emitted('update:formId')).toEqual([['new']]);
  });
});
