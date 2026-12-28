import { router, useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

import EditHomePage from '../EditHomePage.vue';

const FormPageStub = {
  name: 'FormPage',
  props: ['locale', 'dirty', 'processing'],
  emits: ['update:locale', 'submit'],
  template: '<div><slot /><slot name="aside" /></div>',
};

const ConfirmDialogStub = {
  name: 'ConfirmDialog',
  props: ['open', 'title', 'description', 'cancelLabel', 'confirmLabel', 'destructive'],
  emits: ['update:open', 'confirm'],
  template: '<div data-testid="confirm-dialog" :data-open="String(open)" />',
};

/**
 * Regression: this page used to mount `RichContentFormElement` without `:tenant-id` at
 * all (unlike PageForm.vue/NewsForm.vue, which always passed it) — every server-resolved
 * block (link-list, event-list, news, calendar) then silently got no preview data,
 * indistinguishable from "nothing to show" without the warning
 * `useContentPartPreview.ts` now logs for exactly this case.
 */
describe('EditHomePage', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('passes the tenant id through to RichContentFormElement', () => {
    const wrapper = mount(EditHomePage, {
      props: {
        tenant: { id: 42, content: { parts: [] } } as unknown as App.Entities.Tenant,
        content: { parts: [] } as unknown as App.Entities.Content,
        locale: 'lt',
      },
      global: {
        stubs: {
          ActivityLogSheet: true,
          AdminContentPage: { template: '<div><slot name="aside-header" /><slot /></div>' },
          AdminForm: { template: '<div><slot /></div>' },
          UpsertModelLayout: { template: '<div><slot /></div>' },
          ToggleGroup: { template: '<div><slot /></div>' },
          ToggleGroupItem: { template: '<button type="button"><slot /></button>' },
          RichContentFormElement: {
            props: ['tenantId'],
            template: '<div :data-tenant-id="tenantId" />',
          },
        },
      },
    });

    expect(wrapper.get('[data-tenant-id]').attributes('data-tenant-id')).toBe('42');
    expect(wrapper.text()).toContain('LT');
    expect(wrapper.text()).toContain('EN');
    wrapper.unmount();
  });

  it('submits JSON without forceFormData and resets form defaults only on success', () => {
    const wrapper = mount(EditHomePage, {
      props: {
        tenant: {
          id: 42,
          alias: 'if',
          shortname: 'VU SA IF',
          fullname: 'VU SA IF',
        } as unknown as App.Entities.Tenant,
        content: { parts: [] } as unknown as App.Entities.Content,
        locale: 'lt',
      },
      global: {
        stubs: {
          FormPage: FormPageStub,
          ConfirmDialog: ConfirmDialogStub,
          RichContentFormElement: true,
        },
      },
    });

    const form = vi.mocked(useForm).mock.results.at(-1)?.value as {
      defaults: ReturnType<typeof vi.fn>;
      post: ReturnType<typeof vi.fn>;
    };

    wrapper.findComponent(FormPageStub).vm.$emit('submit');

    expect(form.defaults).not.toHaveBeenCalled();
    expect(form.post).toHaveBeenCalledTimes(1);

    const [url, options] = form.post.mock.calls[0] as [string, Record<string, unknown>];
    expect(url).toBe(route('tenants.updateMainPage', 42));
    expect(options.preserveScroll).toBe(true);
    expect(options.forceFormData).toBeUndefined();
    expect(typeof options.onSuccess).toBe('function');

    (options.onSuccess as () => void)();
    expect(form.defaults).toHaveBeenCalledTimes(1);

    wrapper.unmount();
  });

  it('asks before discarding dirty edits when switching locales and navigates directly when clean', async () => {
    const wrapper = mount(EditHomePage, {
      props: {
        tenant: {
          id: 42,
          alias: 'if',
          shortname: 'VU SA IF',
          fullname: 'VU SA IF',
        } as unknown as App.Entities.Tenant,
        content: { parts: [] } as unknown as App.Entities.Content,
        locale: 'lt',
      },
      global: {
        stubs: {
          FormPage: FormPageStub,
          ConfirmDialog: ConfirmDialogStub,
          RichContentFormElement: true,
        },
      },
    });

    const form = vi.mocked(useForm).mock.results.at(-1)?.value as {
      isDirty: boolean;
      defaults: ReturnType<typeof vi.fn>;
    };
    const formPage = wrapper.findComponent(FormPageStub);
    const confirmDialog = wrapper.findComponent(ConfirmDialogStub);

    formPage.vm.$emit('update:locale', 'en');
    await nextTick();

    expect(router.get).toHaveBeenCalledWith(
      route('tenants.editMainPage', 42),
      { locale: 'en' },
      { preserveScroll: true },
    );
    expect(form.defaults).not.toHaveBeenCalled();
    expect(confirmDialog.props('open')).toBe(false);

    vi.mocked(router.get).mockClear();
    form.isDirty = true;

    formPage.vm.$emit('update:locale', 'en');
    await nextTick();

    expect(router.get).not.toHaveBeenCalled();
    expect(form.defaults).not.toHaveBeenCalled();
    expect(confirmDialog.props('open')).toBe(true);

    confirmDialog.vm.$emit('update:open', false);
    await nextTick();

    expect(confirmDialog.props('open')).toBe(false);
    expect(router.get).not.toHaveBeenCalled();

    formPage.vm.$emit('update:locale', 'en');
    await nextTick();
    confirmDialog.vm.$emit('confirm');
    await nextTick();

    expect(confirmDialog.props('open')).toBe(false);
    expect(router.get).toHaveBeenCalledWith(
      route('tenants.editMainPage', 42),
      { locale: 'en' },
      { preserveScroll: true },
    );
    expect(form.defaults).not.toHaveBeenCalled();

    wrapper.unmount();
  });
});
