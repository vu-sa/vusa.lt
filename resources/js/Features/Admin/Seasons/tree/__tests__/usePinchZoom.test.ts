import { describe, expect, it } from 'vite-plus/test';
import { ref } from 'vue';

import { clampView, usePinchZoom, zoomAbout } from '../usePinchZoom';

const frame = { width: 400, height: 600 };

describe('zoomAbout', () => {
  it('keeps the point under the fingers in place', () => {
    const view = zoomAbout({ scale: 1, x: 0, y: 0 }, 2, { x: 100, y: 200 }, frame);

    expect(view).toEqual({ scale: 2, x: -100, y: -200 });
    expect(100 * view.scale + view.x).toBe(100);
  });

  it('never zooms out past the whole tree or in past three times', () => {
    expect(zoomAbout({ scale: 1, x: 0, y: 0 }, 0.4, { x: 0, y: 0 }, frame).scale).toBe(1);
    expect(zoomAbout({ scale: 2, x: 0, y: 0 }, 9, { x: 0, y: 0 }, frame).scale).toBe(3);
  });
});

describe('clampView', () => {
  it('keeps the tree from being panned off the frame', () => {
    expect(clampView({ scale: 2, x: 50, y: -2000 }, frame)).toEqual({ scale: 2, x: 0, y: -600 });
  });
});

describe('usePinchZoom panning', () => {
  const element = {
    getBoundingClientRect: () => ({ left: 0, top: 0, width: 400, height: 600 }),
  } as unknown as HTMLElement;
  const touch = (pointerId: number, clientX: number, clientY: number) =>
    ({ pointerId, pointerType: 'touch', button: 0, buttons: 1, clientX, clientY }) as PointerEvent;

  const zoomedIn = (canPan = () => true) => {
    const zoom = usePinchZoom(ref(element), canPan);
    zoom.zoomIn();
    zoom.zoomIn();
    return zoom;
  };

  it('drags the zoomed tree with one finger and swallows the tap that ends the drag', () => {
    const zoom = zoomedIn();
    const before = { ...zoom.view };

    zoom.handlers.pointerdown(touch(1, 200, 300));
    zoom.handlers.pointermove(touch(1, 230, 280));

    expect(zoom.view.x).toBe(before.x + 30);
    expect(zoom.view.y).toBe(before.y - 20);
    expect(zoom.gesturing.value).toBe(true);
  });

  it('leaves a press that barely moves as a tap', () => {
    const zoom = zoomedIn();
    const before = { ...zoom.view };

    zoom.handlers.pointerdown(touch(1, 200, 300));
    zoom.handlers.pointermove(touch(1, 203, 302));

    expect(zoom.view).toEqual(before);
    expect(zoom.gesturing.value).toBe(false);
  });

  it('does not pan while an ornament is carried, or before zooming in', () => {
    const carrying = zoomedIn(() => false);
    const before = { ...carrying.view };
    carrying.handlers.pointerdown(touch(1, 200, 300));
    carrying.handlers.pointermove(touch(1, 260, 300));
    expect(carrying.view).toEqual(before);

    const whole = usePinchZoom(ref(element));
    whole.handlers.pointerdown(touch(1, 200, 300));
    whole.handlers.pointermove(touch(1, 260, 300));
    expect(whole.view).toEqual({ scale: 1, x: 0, y: 0 });
  });
});
