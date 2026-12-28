import { usePage, useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, it, expect, beforeEach, afterEach, vi } from 'vite-plus/test';

import NavigationForm from '@/Features/Admin/NavigationBuilder/NavigationForm.vue';
import { createMockForm, type MockForm } from '@/tests/helpers/createMockForm';
import { createMockPage } from '@/tests/helpers/createMockPage';

type NavigationMockForm = MockForm & {
  name: string;
  url: string;
  parent_id: number;
  extra_attributes: Record<string, unknown>;
};
let form: NavigationMockForm;

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn(async () => ({ ok: false, data: null })),
}));

const stubs = {
  FormPage: {
    props: ['barTitle'],
    emits: ['submit'],
    template:
      '<form @submit.prevent="$emit(\'submit\')"><header>{{ barTitle }} <slot name="title-status" /></header><slot /><slot name="aside" /></form>',
  },
  TiptapImageButton: {
    emits: ['submit'],
    template:
      '<button type="button" data-testid="from-files" @click="$emit(\'submit\', \'/uploads/b.jpg\')" />',
  },
  ImageUpload: {
    props: ['url', 'focalPointValue'],
    template:
      '<div data-testid="upload">{{ url }} {{ focalPointValue }}<slot name="actions" /></div>',
  },
  MultiCollectionSelectDialog: { template: '<div><slot name="trigger" /></div>' },
  Icon: { template: '<i />' },
  MediaImage: { template: '<img>' },
};

const item = (overrides: Record<string, unknown> = {}) => ({
  id: 11,
  name: 'Stipendijos',
  url: '/lt/stipendijos',
  parent_id: 1,
  lang: 'lt',
  order: 1,
  is_active: true,
  extra_attributes: {},
  ...overrides,
});

const menuItems = [
  item({ id: 1, name: 'Studentams', parent_id: 0 }),
  item({ id: 2, name: 'Apie mus', parent_id: 0 }),
  item({ id: 12, name: 'Paskolos', order: 2 }),
  item({ id: 13, name: 'Kitame stulpelyje', order: 3, extra_attributes: { column: 2 } }),
  item({ id: 21, name: 'Struktūra', parent_id: 2 }),
];

function createWrapper(overrides: Record<string, unknown> = {}) {
  return mount(NavigationForm, {
    props: {
      navigation: item(overrides) as never,
      parentElements: menuItems.slice(0, 2) as never,
      menuItems: menuItems as never,
    },
    global: { stubs },
  });
}

describe('NavigationForm.vue', () => {
  let wrapper: ReturnType<typeof createWrapper>;

  const pickType = (type: string) =>
    wrapper
      .findAll('button')
      .find((button) => button.text().startsWith(`navigation.form.type_${type}`))!
      .trigger('click');
  const preview = () => wrapper.get('[data-testid="navigation-item-preview"]').text();

  beforeEach(() => {
    vi.mocked(usePage).mockReturnValue(createMockPage());
    vi.mocked(useForm).mockImplementation((keyOrData?: unknown, data?: unknown) => {
      form = createMockForm(
        (typeof keyOrData === 'string' ? data : keyOrData) as Record<string, unknown>,
      ) as NavigationMockForm;
      return form as unknown as ReturnType<typeof useForm>;
    });
  });

  afterEach(() => {
    wrapper.unmount();
    vi.mocked(useForm).mockReset();
  });

  it('switches from a divider back to a link without losing what was filled in', async () => {
    wrapper = createWrapper({ extra_attributes: { icon: 'book-20-regular' } });

    await pickType('divider');
    expect(form.extra_attributes.type).toBe('divider');
    expect(wrapper.find('#name').exists()).toBe(false);
    expect(wrapper.find('#url').exists()).toBe(false);

    await pickType('link');
    expect((wrapper.get('#name').element as HTMLInputElement).value).toBe('Stipendijos');
    expect((wrapper.get('#url').element as HTMLInputElement).value).toBe('/lt/stipendijos');
    expect(form.extra_attributes.icon).toBe('book-20-regular');
  });

  it('never sends the hidden address of a divider', async () => {
    wrapper = createWrapper({ url: 'x'.repeat(600), extra_attributes: { type: 'divider' } });
    await wrapper.trigger('submit');
    expect(form.url).toBe('#');
  });

  it('saves a blank address of a heading as leading nowhere, but not of a link', async () => {
    wrapper = createWrapper({ url: '', extra_attributes: { type: 'link' } });
    await wrapper.trigger('submit');
    expect(form.url).toBe('');

    await pickType('heading');
    await wrapper.trigger('submit');
    expect(form.url).toBe('#');
  });

  it('offers only the badge colours the menu can draw, once there is a badge', async () => {
    wrapper = createWrapper();
    expect(wrapper.find('[data-testid="badge-rose"]').exists()).toBe(false);

    await wrapper.get('#small_text').setValue('Nauja');
    const colours = wrapper
      .findAll('[data-testid^="badge-"]')
      .map((button) => button.attributes('data-testid'));
    expect(colours).toEqual([
      'badge-rose',
      'badge-emerald',
      'badge-amber',
      'badge-sky',
      'badge-zinc',
    ]);

    await wrapper.get('[data-testid="badge-sky"]').trigger('click');
    expect(form.extra_attributes.badge_variant).toBe('sky');
  });

  it('offers and previews only what the type can show', async () => {
    const extra = {
      type: 'card',
      image: '/a.jpg',
      image_focal: '20% 80%',
      description: 'Paaiškinimas',
      cta: 'Registruokis',
      featured: true,
    };
    wrapper = createWrapper({ extra_attributes: extra });

    expect(wrapper.get('[data-testid="upload"]').text()).toContain('/a.jpg 20% 80%');
    expect(wrapper.text()).not.toContain('navigation.form.featured');
    expect(preview()).toContain('Registruokis');

    await pickType('link');
    expect(wrapper.find('[data-testid="upload"]').exists()).toBe(false);
    expect(wrapper.text()).toContain('navigation.form.featured');
    expect(preview()).not.toContain('Registruokis');
    expect(preview()).toContain('Paaiškinimas');

    await pickType('heading');
    expect(wrapper.find('#description').exists()).toBe(false);
    expect(preview()).not.toContain('Paaiškinimas');

    await pickType('card');
    expect(preview()).toContain('Registruokis');
  });

  it('styles a card on its own photo, which can also come from the file manager', async () => {
    wrapper = createWrapper({ extra_attributes: { type: 'card' } });
    expect(wrapper.find('[data-testid="image-blur"]').exists()).toBe(false);

    await wrapper.get('[data-testid="from-files"]').trigger('click');
    await wrapper.get('[data-testid="image_gradient-full"]').trigger('click');
    await wrapper
      .get('[data-testid="image-blur"] [role="slider"]')
      .trigger('keydown', { key: 'End' });
    expect(form.extra_attributes).toMatchObject({
      image: '/uploads/b.jpg',
      image_gradient: 'full',
      image_blur: 8,
    });
  });

  it('previews the item among the links of its column, following name, column and parent', async () => {
    wrapper = createWrapper();
    expect(preview()).toContain('Paskolos');
    expect(preview()).not.toContain('Kitame stulpelyje');

    await wrapper.get('#name').setValue('Parama');
    expect(preview()).toContain('Parama');

    await wrapper.get('[data-testid="navigation-column-2"]').trigger('click');
    expect(preview()).toContain('Kitame stulpelyje');
    expect(preview()).not.toContain('Paskolos');

    form.extra_attributes.column = 1;
    await wrapper.get('#parent_id').setValue(2);
    expect(preview()).toContain('Struktūra');
  });

  it('gives a footer column no type, image or parent, and an optional address', () => {
    wrapper = createWrapper({ parent_id: 0, extra_attributes: { location: 'footer' } });

    expect(form.extra_attributes.type).toBe('heading');
    expect(wrapper.find('[data-testid="upload"]').exists()).toBe(false);
    expect(wrapper.find('#parent_id').exists()).toBe(false);
    expect(wrapper.text()).toContain('navigation.form.footer_category_url_hint');
  });

  it('forces a footer link to the plain type and keeps its parent', () => {
    wrapper = createWrapper({ extra_attributes: { location: 'footer' } });

    expect(form.extra_attributes.type).toBe('link');
    expect(wrapper.find('#parent_id').exists()).toBe(true);
    expect(wrapper.find('[data-testid="navigation-column-2"]').exists()).toBe(false);
  });

  it('shows the saved status and name in the bar until a save changes them', async () => {
    wrapper = createWrapper();
    const bar = () => wrapper.get('header').text();
    const saved = bar();

    form.is_active = false;
    form.name = 'Paramos';
    await wrapper.vm.$nextTick();
    expect(bar()).toBe(saved);

    await wrapper.setProps({ navigation: item({ is_active: false, name: 'Paramos' }) as never });
    expect(bar()).toContain('Paramos');
    expect(bar()).not.toBe(saved.replace('Stipendijos', 'Paramos'));
  });

  it('moves only the edited item from the preview, until its column changes', async () => {
    wrapper = createWrapper();
    const at = () => wrapper.get('[data-testid="navigation-position"]').text();
    const arrow = (label: string) => wrapper.get(`button[aria-label="${label}"]`);
    const saved = at();

    await arrow('Nuleisti žemyn').trigger('click');
    expect(form.after_id).toBeGreaterThan(0);
    expect(at()).not.toBe(saved);

    await arrow('Kelti aukštyn').trigger('click');
    expect(form.after_id).toBeNull();
    expect(at()).toBe(saved);

    await arrow('Nuleisti žemyn').trigger('click');
    await wrapper.get('[data-testid="navigation-column-2"]').trigger('click');
    expect(form.after_id).toBeNull();
  });
});
