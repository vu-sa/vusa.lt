import { defineComponent, nextTick, ref } from 'vue';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { toast, type ExternalToast } from 'vue-sonner';

import { usePersistentToast, type PersistentToastContent } from '../usePersistentToast';
import { publicStagingToast, useStagingToast } from '../useStagingToast';

vi.mock('vue-sonner', () => ({ toast: Object.assign(vi.fn(), { dismiss: vi.fn() }) }));

const STAGING = { isStaging: true, filesReadOnly: true, sharepointReadOnly: true };

const mountWith = (setup: () => void) => mount(defineComponent({
  setup() {
    setup();
    return () => null;
  },
}));

const lastOptions = () => vi.mocked(toast).mock.lastCall![1] as ExternalToast;
const closeByHand = () => lastOptions().onDismiss?.({ id: 'staging-status' } as never);

beforeEach(() => {
  vi.clearAllMocks();
  localStorage.clear();
  vi.useFakeTimers();
  vi.setSystemTime(new Date('2026-12-27T10:00:00Z'));
});

afterEach(() => {
  vi.useRealTimers();
  localStorage.clear();
});

describe('useStagingToast', () => {
  it('waits to be closed and lists the shared resources', () => {
    mountWith(() => useStagingToast(() => publicStagingToast(STAGING)));

    expect(vi.mocked(toast).mock.lastCall![0]).toBe('STAGING ENVIRONMENT');
    expect(lastOptions()).toMatchObject({
      duration: Infinity,
      closeButton: true,
      description: 'Changes won\'t be saved — data is refreshed tomorrow · File storage is shared with production (read-only) · SharePoint is shared with production (read-only)',
    });
  });

  it('stays closed for the day and returns the next', () => {
    const show = () => mountWith(() => useStagingToast(() => publicStagingToast(STAGING)));
    show();
    closeByHand();

    show();
    expect(toast).toHaveBeenCalledTimes(1);

    vi.setSystemTime(new Date('2026-12-28T10:00:00Z'));
    show();
    expect(toast).toHaveBeenCalledTimes(2);
  });

  it('neither repeats nor closes when a visit replaces the page props', async () => {
    const staging = ref({ ...STAGING });
    mountWith(() => useStagingToast(() => publicStagingToast(staging.value)));

    staging.value = { ...STAGING };
    await nextTick();

    expect(toast).toHaveBeenCalledTimes(1);
    expect(toast.dismiss).not.toHaveBeenCalled();
  });

  it('shows nothing outside staging', () => {
    mountWith(() => useStagingToast(() => publicStagingToast({ ...STAGING, isStaging: false })));

    expect(toast).not.toHaveBeenCalled();
  });
});

describe('usePersistentToast', () => {
  it('does not remember a close it made itself', async () => {
    const content = ref<PersistentToastContent | null>({ title: 'Apsimesti nariu' });
    mountWith(() => usePersistentToast({ id: 'impersonate', content: () => content.value }));

    content.value = null;
    await nextTick();
    expect(toast.dismiss).toHaveBeenCalledWith('impersonate');
    closeByHand();

    content.value = { title: 'Apsimesti nariu' };
    await nextTick();
    expect(toast).toHaveBeenCalledTimes(2);
  });

  it('stays closed between pages but returns after a reload', async () => {
    const title = ref('Apsimesti nariu');
    const load = () => mountWith(() => usePersistentToast({ id: 'impersonate', content: () => ({ title: title.value }) }));
    load();
    closeByHand();

    title.value = 'Impersonate a member';
    await nextTick();
    expect(toast).toHaveBeenCalledTimes(1);

    load();
    expect(toast).toHaveBeenCalledTimes(2);
  });

  it('keeps the toast open when its button is pressed', () => {
    const onClick = vi.fn();
    mountWith(() => usePersistentToast({ id: 'impersonate', content: () => ({ title: 'A', action: { label: 'B', onClick } }) }));

    const event = new MouseEvent('click', { cancelable: true });
    (lastOptions().action as { onClick: (event: MouseEvent) => void }).onClick(event);

    expect(onClick).toHaveBeenCalledOnce();
    expect(event.defaultPrevented).toBe(true);
  });
});
