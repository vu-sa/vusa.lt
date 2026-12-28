import { vi } from 'vite-plus/test';
import { reactive } from 'vue';

/**
 * Factory for creating reactive mock Inertia form objects.
 *
 * Use this in component tests that mount a component
 * expecting an InertiaForm instance. The returned object is fully
 * reactive, so mutations like `form.processing = true` trigger Vue
 * reactivity updates inside the mounted component.
 */
export interface MockForm extends Record<string, unknown> {
  processing: boolean;
  wasSuccessful: boolean;
  recentlySuccessful: boolean;
  isDirty: boolean;
  hasErrors: boolean;
  progress: null;
  errors: Record<string, string>;
  data: () => Record<string, unknown>;
  get: ReturnType<typeof vi.fn>;
  post: ReturnType<typeof vi.fn>;
  patch: ReturnType<typeof vi.fn>;
  put: ReturnType<typeof vi.fn>;
  delete: ReturnType<typeof vi.fn>;
  submit: ReturnType<typeof vi.fn>;
  cancel: ReturnType<typeof vi.fn>;
  transform: ReturnType<typeof vi.fn>;
  reset: ReturnType<typeof vi.fn>;
  clearErrors: ReturnType<typeof vi.fn>;
  setError: ReturnType<typeof vi.fn>;
  defaults: ReturnType<typeof vi.fn>;
  validating: boolean;
  valid: ReturnType<typeof vi.fn>;
  invalid: ReturnType<typeof vi.fn>;
  withPrecognition: ReturnType<typeof vi.fn>;
  validate: ReturnType<typeof vi.fn>;
  setValidationTimeout: ReturnType<typeof vi.fn>;
}

export function createMockForm(initialData: Record<string, unknown> = {}): MockForm {
  const form = reactive({
    ...initialData,
    processing: false,
    wasSuccessful: false,
    recentlySuccessful: false,
    isDirty: false,
    hasErrors: false,
    progress: null,
    errors: {},
    data() {
      return { ...this };
    },
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
    put: vi.fn(),
    delete: vi.fn(),
    submit: vi.fn(),
    cancel: vi.fn(),
    transform: vi.fn(),
    reset: vi.fn(),
    clearErrors: vi.fn(),
    setError: vi.fn(),
    defaults: vi.fn(),
    validating: false,
    valid: vi.fn(() => false),
    invalid: vi.fn(() => false),
    withPrecognition: vi.fn(),
    validate: vi.fn(),
    setValidationTimeout: vi.fn(),
  });

  form.transform.mockReturnValue(form);
  form.withPrecognition.mockReturnValue(form);
  form.validate.mockReturnValue(form);
  form.setValidationTimeout.mockReturnValue(form);

  return form as MockForm;
}
