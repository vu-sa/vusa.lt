import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { Dialog } from '@/Components/ui/dialog';
import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { createMockForm } from '@/tests/helpers/createMockForm';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';
import { ModelEnum } from '@/Types/enums';

import ShowProfile from '../ShowProfile.vue';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

const patchCalls: Array<{ url: string; options?: Record<string, unknown> }> = [];

const executeMutationMock = vi.fn();
vi.mock('@/Composables/useApi', () => ({
  useApiMutation: vi.fn(() => ({
    execute: executeMutationMock.mockResolvedValue(undefined),
    isSuccess: { value: true },
  })),
}));

vi.mock('@/Composables/usePersonPhotos', async () => {
  const { ref } = await import('vue');
  return {
    usePersonPhotos: () => ({ photos: ref([]) }),
    refreshPersonPhotos: vi.fn(),
    photoUseLabels: () => [],
  };
});

const resetInitializationMock = vi.fn();
vi.mock('@/Composables/useTutorialProgress', () => ({
  resetInitialization: () => resetInitializationMock(),
}));

beforeEach(() => {
  stubGlobal('route', (name?: string) =>
    name === undefined ? { current: () => false } : `/mocked/${name}`,
  );
});

const stubs = {
  ...commonStubs,
  Dialog: false,
  FormPage: {
    props: [
      'title',
      'barTitle',
      'headTitle',
      'mode',
      'processing',
      'dirty',
      'errors',
      'backHref',
      'entityType',
    ],
    emits: ['submit'],
    template:
      '<form data-testid="form-page" :data-mode="mode" :data-entity="entityType" @submit.prevent="$emit(\'submit\')"><h1>{{ title }}</h1><slot /><slot name="aside" /></form>',
  },
  FormPanel: {
    props: ['title', 'flush'],
    template:
      '<div data-testid="form-panel" :data-panel="title" :data-flush="flush"><slot /></div>',
  },
  FormSection: {
    props: ['title', 'description', 'badge'],
    template: '<section :data-section="title"><slot /></section>',
  },
  FormFieldWrapper: {
    props: ['id', 'label', 'error'],
    template: '<div :data-field="id" :data-error="error"><slot /></div>',
  },
  Input: {
    props: ['modelValue', 'disabled', 'id', 'type'],
    template:
      '<input :id="id" :type="type" data-testid="input" :disabled="disabled" :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
  },
  Checkbox: false,
  MultiLocaleInput: {
    props: ['input', 'id'],
    template: '<div :id="id" data-testid="multi-locale-input" />',
  },
  ImageUpload: {
    props: ['url', 'focalPointValue'],
    template: '<div data-testid="image-upload" />',
  },
};

const createMockUser = (overrides: Record<string, unknown> = {}) => ({
  id: 'user-1',
  name: 'Vardenis Pavardenis',
  email: 'vardenis@stud.vu.lt',
  phone: '+37061234567',
  facebook_url: 'https://facebook.com/vardenis',
  profile_photo_path: '/photos/vardenis.jpg',
  profile_photo_focal_point: null,
  pronouns: { lt: 'jis/jo', en: 'he/him' },
  show_pronouns: true,
  has_password: true,
  created_at: '2025-01-01T10:00:00Z',
  updated_at: '2025-01-02T10:00:00Z',
  ...overrides,
});

const mountProfile = (userOverrides: Record<string, unknown> = {}) => {
  return mount(ShowProfile, {
    props: {
      user: createMockUser(userOverrides) as never,
      photoTerms: [],
    },
    global: { stubs },
  });
};

describe('ShowProfile.vue', () => {
  beforeEach(() => {
    patchCalls.length = 0;
    vi.clearAllMocks();
    vi.mocked(useForm).mockImplementation(((initialData: Record<string, unknown>) => {
      const form = createMockForm(initialData);
      form.patch.mockImplementation((url: string, options?: { onSuccess?: () => void }) => {
        patchCalls.push({ url, options });
        options?.onSuccess?.();
      });
      return form;
    }) as typeof useForm);

    useAccessibilityPreferences().reset();
  });

  it('posts a photo known only by its cached URL as kept, not as cleared', () => {
    mountProfile({ profile_photo_media: null });

    expect((vi.mocked(useForm).mock.calls as unknown[][])[0]?.[0]).toMatchObject({
      profile_photo_media: { id: null, url: '/photos/vardenis.jpg' },
    });
  });

  afterEach(() => {
    patchCalls.length = 0;
  });

  it('renders FormPage layout with user entity mark and title', () => {
    const wrapper = mountProfile();

    const formPage = wrapper.find('[data-testid="form-page"]');
    expect(formPage.exists()).toBe(true);
    expect(formPage.attributes('data-mode')).toBe('edit');
    expect(formPage.attributes('data-entity')).toBe(ModelEnum.USER);
    expect(wrapper.text()).toContain('Vardenis Pavardenis');
  });

  it('omits redundant section questions and public markers', () => {
    const wrapper = mountProfile();

    expect(wrapper.text()).not.toContain('Kas tu?');
    expect(wrapper.text()).not.toContain('Tavo paskyros ir tapatybės informacija sistemoje.');
    expect(wrapper.text()).not.toContain('Kaip su tavimi susisiekti?');
    expect(wrapper.text()).not.toContain('Matoma vusa.lt');
    expect(wrapper.text()).not.toContain(
      'Nuotrauka ir kontaktai rodomi viešame vusa.lt puslapyje, kai turi pareigybę.',
    );
  });

  it('renders the name as locked, pointing to an administrator', () => {
    const wrapper = mountProfile();

    const nameField = wrapper.find('[data-field="user-name"]');
    expect(nameField.find('input').attributes('disabled')).toBeDefined();
    expect(nameField.text()).toContain('kreipkis į administratorių');
  });

  it('renders email input as disabled with identity lock hint', () => {
    const wrapper = mountProfile();

    const emailField = wrapper.find('[data-field="user-email"]');
    expect(emailField.exists()).toBe(true);

    const emailInput = emailField.find('input');
    expect(emailInput.attributes('disabled')).toBeDefined();
    expect(emailField.text()).toContain('users.identity_locked_hint');
  });

  it('renders contacts inputs: phone, facebook and picture upload', () => {
    const wrapper = mountProfile();

    expect(wrapper.find('[data-field="user-phone"]').exists()).toBe(true);
    expect(wrapper.find('[data-field="user-facebook"]').exists()).toBe(true);
    expect(wrapper.find('[data-field="user-picture"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="image-upload"]').exists()).toBe(true);
  });

  it('reveals password change fields when pressing the dashed button and reopens on validation errors', async () => {
    const forms: Array<ReturnType<typeof createMockForm>> = [];
    vi.mocked(useForm).mockImplementation(((initialData: Record<string, unknown>) => {
      const form = createMockForm(initialData);
      form.patch.mockImplementation((url: string, options?: { onSuccess?: () => void }) => {
        patchCalls.push({ url, options });
        options?.onSuccess?.();
      });
      forms.push(form);
      return form;
    }) as typeof useForm);

    const wrapper = mountProfile({ has_password: true });

    expect(wrapper.find('[data-slot="password-reveal-button"]').exists()).toBe(true);
    expect(wrapper.find('[data-field="current-password"]').exists()).toBe(false);

    await wrapper.get('[data-slot="password-reveal-button"]').trigger('click');

    expect(wrapper.find('[data-field="current-password"]').exists()).toBe(true);
    expect(wrapper.find('[data-field="new-password"]').exists()).toBe(true);
    expect(wrapper.find('[data-field="password-confirmation"]').exists()).toBe(true);

    // Submitting closes the section on success; validation errors reopen it.
    await wrapper.get('[data-slot="password-submit-button"]').trigger('click');
    expect(patchCalls.some((call) => call.url === '/mocked/profile.updatePassword')).toBe(true);
    expect(wrapper.find('[data-field="current-password"]').exists()).toBe(false);

    const passwordForm = forms[1]!;
    passwordForm.errors = { current_password: 'Dabartinis slaptažodis neteisingas.' };
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-field="current-password"]').exists()).toBe(true);
  });

  it('omits password change button and section when user has no password', () => {
    const wrapper = mountProfile({ has_password: false });

    expect(wrapper.find('[data-slot="profile-password"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="password-reveal-button"]').exists()).toBe(false);
    expect(wrapper.find('[data-field="current-password"]').exists()).toBe(false);
    expect(wrapper.find('[data-field="new-password"]').exists()).toBe(false);
  });

  it('renders accessibility settings and profile link rows in the aside', () => {
    const wrapper = mountProfile();

    const panels = wrapper.findAll('[data-testid="form-panel"]');
    expect(panels.length).toBeGreaterThanOrEqual(3);

    expect(wrapper.find('[data-field="user-pronouns"]').exists()).toBe(true);

    expect(wrapper.get('[data-slot="profile-accessibility-trigger"]').text()).toContain(
      'accessibility.manage_settings',
    );

    // Flush link rows for related pages built on CollectionRowList
    const links = wrapper.findAll('[data-slot="collection-row-list"] a');
    expect(links.map((link) => link.attributes('href'))).toEqual([
      expect.stringContaining('profile.appearance'),
      expect.stringContaining('profile.notifications'),
      expect.stringContaining('profile.roles'),
    ]);
  });

  it('opens accessibility settings and applies reduced motion', async () => {
    const wrapper = mountProfile();
    await wrapper.get('[data-slot="profile-accessibility-trigger"]').trigger('click');

    expect(wrapper.findComponent(Dialog).props('open')).toBe(true);
    await wrapper.get('[data-preference="reduce-motion"]').trigger('click');

    expect(wrapper.get('[data-preference="reduce-motion"]').attributes('aria-checked')).toBe(
      'true',
    );
    expect(document.documentElement.classList.contains('reduce-motion')).toBe(true);
    wrapper.unmount();
  });

  it('submits profile form to profile.update on FormPage submit', async () => {
    const wrapper = mountProfile();

    await wrapper.find('form').trigger('submit');

    expect(patchCalls.some((call) => call.url === '/mocked/profile.update')).toBe(true);
  });

  it('triggers tutorials reset when clicking reset tutorials button', async () => {
    const wrapper = mountProfile();

    const tutorialsPanel = wrapper.find('[data-panel="Vadovų nustatymai"]');
    const button = tutorialsPanel.find('button');
    await button.trigger('click');

    expect(executeMutationMock).toHaveBeenCalled();
  });
});
