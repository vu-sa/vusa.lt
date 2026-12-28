import { useForm } from '@inertiajs/vue3';
import { mocked } from 'storybook/test';

/** `beforeEach` for a story where the server refuses every autosave. */
export const refuseSaves = () => {
  const create = mocked(useForm).getMockImplementation()!;
  mocked(useForm).mockImplementation(((...args: Parameters<typeof create>) => {
    const form = create(...args) as unknown as Record<string, unknown>;
    form.patch = (_url: string, options: { onFinish: () => void }) => options.onFinish();
    return form;
  }) as unknown as typeof create);

  return () => void mocked(useForm).mockImplementation(create);
};
