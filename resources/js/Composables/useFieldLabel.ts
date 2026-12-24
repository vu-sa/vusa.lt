import { inject, provide, type ComputedRef, type InjectionKey } from 'vue';

const FIELD_LABEL_ID: InjectionKey<ComputedRef<string>> = Symbol('field-label-id');

export const provideFieldLabel = (labelId: ComputedRef<string>) => provide(FIELD_LABEL_ID, labelId);

/** Id of the surrounding `FormFieldWrapper` or `Field`'s label, for controls its `for` cannot name (rich editors, uploads, inputs without an id). */
export const useFieldLabel = () => inject(FIELD_LABEL_ID, undefined);
