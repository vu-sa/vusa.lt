import { flushPromises, mount } from '@vue/test-utils';
import { describe, it, expect, afterEach, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';

const { stubGlobal, restoreGlobals } = scopedGlobals();

describe('Onboarding/SpotlightPopover.vue', () => {
  let wrapper: ReturnType<typeof mount> | null = null;

  afterEach(() => {
    // The panel is portaled to the body, outside the wrapper — unmount so it cannot leak.
    wrapper?.unmount();
    wrapper = null;
    vi.useRealTimers();
  });

  function mountPopover(props: Record<string, unknown> = {}) {
    wrapper = mount(SpotlightPopover, {
      props: {
        title: 'New feature',
        description: 'Try it out',
        ...props,
      },
      slots: { default: '<button>Trigger</button>' },
      attachTo: document.body,
    });

    return wrapper;
  }

  const panel = () =>
    document.body.querySelector('[data-slot="popover-content"]') as HTMLElement | null;

  async function enterWithTouch() {
    const event = new Event('pointerenter');
    Object.assign(event, { pointerType: 'touch' });
    wrapper!.find('[data-slot="spotlight-popover"]').element.dispatchEvent(event);
    await nextTick();
  }

  it('frames the trigger with a notch until dismissed', async () => {
    mountPopover();
    expect(wrapper!.find('[data-slot="spotlight-frame"]').exists()).toBe(true);
    expect(wrapper!.find('[data-slot="spotlight-notch"]').exists()).toBe(true);

    await wrapper!.setProps({ isDismissed: true });
    expect(wrapper!.find('[data-slot="spotlight-frame"]').exists()).toBe(false);
    expect(wrapper!.find('[data-slot="spotlight-notch"]').exists()).toBe(false);
  });

  it('ignores touch pointerenter so a tap on the trigger keeps its own action', async () => {
    vi.useFakeTimers();
    mountPopover();

    await enterWithTouch();
    await vi.advanceTimersByTimeAsync(200);
    expect(panel()).toBeNull();
  });

  it('emits dismiss only from the panel button when closing by button or Escape', async () => {
    mountPopover();

    await wrapper!.find('[data-slot="spotlight-notch"]').trigger('click');
    await vi.waitFor(() => expect(panel()).not.toBeNull());

    panel()!.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    await flushPromises();
    expect(wrapper!.emitted('dismiss')).toBeUndefined();

    await wrapper!.find('[data-slot="spotlight-notch"]').trigger('click');
    await nextTick();
    panel()!.querySelector('button')!.click();
    await nextTick();

    expect(wrapper!.emitted('dismiss')).toHaveLength(1);
  });

  describe('on a device without hover', () => {
    let observerCallback: ((entries: Partial<IntersectionObserverEntry>[]) => void) | null = null;

    function stubTouchDevice() {
      stubGlobal('matchMedia', (query: string) => ({
        matches: false,
        media: query,
        addEventListener: () => {},
        removeEventListener: () => {},
      }));
      stubGlobal(
        'IntersectionObserver',
        class {
          constructor(callback: typeof observerCallback) {
            observerCallback = callback;
          }

          observe() {}
          disconnect() {}
        },
      );
    }

    async function scroll(isIntersecting: boolean) {
      observerCallback!([{ isIntersecting, intersectionRatio: isIntersecting ? 1 : 0 }]);
      await nextTick();
    }

    afterEach(() => {
      restoreGlobals();
      observerCallback = null;
    });

    it('auto-opens once per visit and does not dismiss when scrolled past', async () => {
      vi.useFakeTimers();
      stubTouchDevice();
      mountPopover();
      await nextTick();

      await scroll(true);
      await vi.advanceTimersByTimeAsync(700);
      expect(panel()).not.toBeNull();

      await scroll(false);
      await flushPromises();
      expect(wrapper!.emitted('dismiss')).toBeUndefined();

      await scroll(true);
      await vi.advanceTimersByTimeAsync(700);
      expect(panel()).toBeNull();
    });

    it('stays closed when one batch reports the trigger entering and leaving view', async () => {
      vi.useFakeTimers();
      stubTouchDevice();
      mountPopover();
      await nextTick();

      observerCallback!([
        { isIntersecting: true, intersectionRatio: 1 },
        { isIntersecting: false, intersectionRatio: 0 },
      ]);
      await vi.advanceTimersByTimeAsync(700);
      expect(panel()).toBeNull();
    });

    it('stays closed once dismissed', async () => {
      vi.useFakeTimers();
      stubTouchDevice();
      mountPopover({ isDismissed: true });
      await nextTick();

      await scroll(true);
      await vi.advanceTimersByTimeAsync(700);

      expect(panel()).toBeNull();
    });
  });
});
