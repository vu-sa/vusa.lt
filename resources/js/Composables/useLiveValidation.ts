import { ref } from 'vue';

interface LiveForm<TField extends string> {
  validating: boolean;
  valid(field: TField): boolean;
  invalid(field: TField): boolean;
  // Inertia's overloaded parameter type cannot be matched structurally; `check()` is the typed way in.
  validate(field: never): unknown;
  setValidationTimeout(duration: number): unknown;
}

/**
 * Field states for a form that already has `withPrecognition()`.
 * Inertia's `form.validating` covers the whole form, so the fields being checked are tracked here.
 */
export function useLiveValidation<TField extends string>(form: LiveForm<TField>) {
  form.setValidationTimeout(500);

  const checkedFields = ref<string[]>([]);

  /** A list is checked together and always: a single field is skipped while its own value is unchanged. */
  function check(fields: TField | TField[]): void {
    checkedFields.value = Array.isArray(fields) ? [...fields] : [fields];
    form.validate((Array.isArray(fields) ? { only: fields } : fields) as never);
  }

  function fieldState(field: TField) {
    return {
      validating: form.validating && checkedFields.value.includes(field),
      valid: form.valid(field),
      invalid: form.invalid(field),
    };
  }

  return { check, fieldState };
}
