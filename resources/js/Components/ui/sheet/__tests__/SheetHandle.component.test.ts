import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vite-plus/test';
import { defineComponent, h, nextTick, ref } from 'vue';

import { Drawer, DrawerContent, DrawerTitle } from '@/Components/ui/drawer';

import { Sheet, SheetContent, SheetTitle } from '..';

const open = ref(true);

const mountSheet = (side: 'bottom' | 'right', accept = true) => {
  open.value = true;

  return mount(
    defineComponent({
      setup: () => () =>
        h(
          Sheet,
          {
            open: open.value,
            'onUpdate:open': (value: boolean) => {
              open.value = accept ? value : true;
            },
          },
          () => h(SheetContent, { side }, () => h(SheetTitle, () => 'Filtrai')),
        ),
    }),
    { attachTo: document.body },
  );
};

const grip = () => document.querySelector<HTMLElement>('[data-slot="sheet-handle"]')!;
const sheet = () => document.querySelector<HTMLElement>('[role="dialog"]')!;

async function pull(
  distance: number,
  duration = 1000,
  { rest = 0, liftedBy = 1 } = {},
): Promise<void> {
  Object.defineProperty(sheet(), 'offsetHeight', { value: 600, configurable: true });
  const fire = (type: string, clientY: number, timeStamp: number, pointerId = 1) => {
    const event = new MouseEvent(type, { bubbles: true, clientY, button: 0 });
    Object.defineProperties(event, {
      isPrimary: { value: true },
      pointerId: { value: pointerId },
      timeStamp: { value: timeStamp },
    });
    grip().dispatchEvent(event);
  };

  fire('pointerdown', 100, 0);
  fire('pointermove', 100 + distance, duration);
  fire('pointerup', 100 + distance, duration + rest, liftedBy);
  await nextTick();
  await nextTick();
}

let wrapper: ReturnType<typeof mount>;

describe('SheetHandle', () => {
  afterEach(() => {
    wrapper.unmount();
    document.body.innerHTML = '';
  });

  it('closes the sheet when pulled far enough', async () => {
    wrapper = mountSheet('bottom');
    await nextTick();
    await pull(150);
    expect(open.value).toBe(false);
  });

  it('closes on a short, quick flick', async () => {
    wrapper = mountSheet('bottom');
    await nextTick();
    await pull(40, 40);
    expect(open.value).toBe(false);
  });

  it('stretches with resistance when pulled up, then springs back', async () => {
    wrapper = mountSheet('bottom');
    await nextTick();
    const fire = (type: string, clientY: number) => {
      const event = new MouseEvent(type, { bubbles: true, clientY, button: 0 });
      Object.defineProperties(event, { isPrimary: { value: true }, pointerId: { value: 1 } });
      grip().dispatchEvent(event);
    };

    fire('pointerdown', 400);
    fire('pointermove', 100);
    const lifted = -Number(/-?[\d.]+/.exec(sheet().style.transform)?.[0]);
    expect(lifted).toBeGreaterThan(20);
    expect(lifted).toBeLessThan(72);
    expect(sheet().style.boxShadow).not.toBe('');

    fire('pointerup', 100);
    await nextTick();
    expect(open.value).toBe(true);
    expect(sheet().style.transform).toBe('');
    expect(sheet().style.boxShadow).toBe('');
  });

  it('does not count a pull that paused as a flick', async () => {
    wrapper = mountSheet('bottom');
    await nextTick();
    await pull(40, 40, { rest: 500 });
    expect(open.value).toBe(true);
  });

  it('ignores a second finger', async () => {
    wrapper = mountSheet('bottom');
    await nextTick();
    await pull(150, 1000, { liftedBy: 2 });
    expect(open.value).toBe(true);
    expect(sheet().style.transform).toBe('translateY(150px)');
  });

  it('springs back after a short pull', async () => {
    wrapper = mountSheet('bottom');
    await nextTick();
    await pull(40);
    expect(open.value).toBe(true);
    expect(sheet().style.transform).toBe('');
  });

  it('springs back when the owner refuses to close', async () => {
    wrapper = mountSheet('bottom', false);
    await nextTick();
    await pull(150);
    expect(open.value).toBe(true);
    expect(sheet().style.transform).toBe('');
  });

  it('is left out of side sheets', async () => {
    wrapper = mountSheet('right');
    await nextTick();
    expect(grip()).toBeNull();
  });

  it('closes a drawer too', async () => {
    open.value = true;
    wrapper = mount(
      defineComponent({
        setup: () => () =>
          h(
            Drawer,
            {
              open: open.value,
              'onUpdate:open': (value: boolean) => {
                open.value = value;
              },
            },
            () => h(DrawerContent, () => h(DrawerTitle, () => 'Veiksmai')),
          ),
      }),
      { attachTo: document.body },
    );
    await nextTick();
    await pull(150);
    expect(open.value).toBe(false);
  });
});
