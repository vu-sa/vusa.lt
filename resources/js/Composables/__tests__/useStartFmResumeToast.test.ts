import { mount } from '@vue/test-utils';
import { beforeEach, expect, it, vi } from 'vite-plus/test';
import { defineComponent, nextTick, ref } from 'vue';
import { toast, type ExternalToast } from 'vue-sonner';

import type { StartFmStatus } from '../useStartFm';
import { useStartFmResumeToast } from '../useStartFmResumeToast';

vi.mock('vue-sonner', () => ({ toast: Object.assign(vi.fn(), { dismiss: vi.fn() }) }));

/** A page load: nothing survives it but the storage. */
const load = () => {
  vi.clearAllMocks();
  const radio = { status: ref<StartFmStatus>('idle'), isOpen: ref(false), open: vi.fn() };
  mount(
    defineComponent({
      setup() {
        useStartFmResumeToast(radio, { icon: { render: () => null } });
        return () => null;
      },
    }),
  );
  return radio;
};

const options = () => vi.mocked(toast).mock.lastCall![1] as ExternalToast;

beforeEach(() => sessionStorage.clear());

it('offers the radio after a reload that cut it off, until it is answered', async () => {
  const radio = load();
  expect(toast).not.toHaveBeenCalled();
  radio.status.value = 'playing';
  await nextTick();

  load();
  expect(toast).toHaveBeenCalledOnce();

  const reloaded = load();
  expect(toast).toHaveBeenCalledOnce();
  (options().action as { onClick: (event: MouseEvent) => void }).onClick(new MouseEvent('click'));
  expect(reloaded.open).toHaveBeenCalledOnce();

  reloaded.status.value = 'connecting';
  await nextTick();
  expect(toast.dismiss).toHaveBeenCalledWith('start-fm-resume');
});

it('asks again after being closed only once the radio is started again', async () => {
  load().status.value = 'playing';
  await nextTick();

  load();
  options().onDismiss?.({ id: 'start-fm-resume' } as never);
  const radio = load();
  expect(toast).not.toHaveBeenCalled();

  radio.status.value = 'playing';
  await nextTick();
  load();
  expect(toast).toHaveBeenCalledOnce();
});

it.each(['paused', 'idle'] as const)('does not offer a radio left %s', async (status) => {
  const radio = load();
  radio.status.value = 'playing';
  await nextTick();
  radio.status.value = status;
  await nextTick();

  load();
  expect(toast).not.toHaveBeenCalled();
});
