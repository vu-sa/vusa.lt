import { describe, expect, it } from 'vite-plus/test';

import { useLiveValidation } from '@/Composables/useLiveValidation';
import { createMockForm } from '@/tests/helpers/createMockForm';

describe('useLiveValidation', () => {
  it('shows the spinner only on the field being checked', () => {
    const form = createMockForm({ title: '', permalink: '' });
    const { check, fieldState } = useLiveValidation<string>(form as never);

    check('title');
    form.validating = true;

    expect(form.validate).toHaveBeenCalledWith('title');
    expect(fieldState('title').validating).toBe(true);
    expect(fieldState('permalink').validating).toBe(false);
  });

  it('checks fields that depend on each other in one request', () => {
    const form = createMockForm({ start_date: '', end_date: '' });
    const { check } = useLiveValidation<string>(form as never);

    check(['start_date', 'end_date']);

    expect(form.validate).toHaveBeenCalledExactlyOnceWith({ only: ['start_date', 'end_date'] });
  });
});
